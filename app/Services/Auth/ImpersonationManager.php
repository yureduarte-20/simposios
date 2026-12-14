<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ImpersonationManager
{
    public const SESSION_IMPERSONATOR_ID = 'impersonator_id';

    public const SESSION_RETURN_URL = 'impersonation_return_url';

    public function isImpersonating(?Request $request = null): bool
    {
        $session = $request?->session() ?? session();

        return $session->has(self::SESSION_IMPERSONATOR_ID);
    }

    public function impersonatorId(?Request $request = null): ?int
    {
        $session = $request?->session() ?? session();
        $id = $session->get(self::SESSION_IMPERSONATOR_ID);

        return is_numeric($id) ? (int) $id : null;
    }

    public function impersonator(?Request $request = null): ?User
    {
        $impersonatorId = $this->impersonatorId($request);
        if ($impersonatorId === null) {
            return null;
        }

        return User::query()
            ->role('admin')
            ->where('is_active', true)
            ->find($impersonatorId);
    }

    public function canImpersonate(User $impersonator, User $target): bool
    {
        return $impersonator->is_active
            && $impersonator->hasRole('admin')
            && $target->id !== $impersonator->id
            && $target->hasRole('evaluator')
            && ! $target->hasRole('admin');
    }

    public function start(Request $request, User $impersonator, User $target, ?string $returnUrl = null): void
    {
        if ($this->isImpersonating($request) || ! $this->canImpersonate($impersonator, $target)) {
            abort(403);
        }

        if (! $target->is_active) {
            throw ValidationException::withMessages([
                'impersonate' => 'Não é possível acessar como um avaliador desativado.',
            ]);
        }

        $safeReturnUrl = $this->sanitizeReturnUrl($returnUrl);

        $request->session()->put([
            self::SESSION_IMPERSONATOR_ID => $impersonator->id,
            self::SESSION_RETURN_URL => $safeReturnUrl,
        ]);

        Auth::login($target, false);
        $request->session()->regenerate();
    }

    public function stop(Request $request): ?string
    {
        if (! $this->isImpersonating($request)) {
            abort(403);
        }

        $impersonatorId = $request->session()->pull(self::SESSION_IMPERSONATOR_ID);
        $returnUrl = $request->session()->pull(self::SESSION_RETURN_URL);

        $admin = is_numeric($impersonatorId)
            ? User::query()->role('admin')->where('is_active', true)->find((int) $impersonatorId)
            : null;

        if ($admin === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return null;
        }

        Auth::login($admin, false);
        $request->session()->regenerate();

        return $this->sanitizeReturnUrl(is_string($returnUrl) ? $returnUrl : null);
    }

    public function sanitizeReturnUrl(?string $url): string
    {
        $fallback = route('admin.evaluators.index');
        $trimmed = trim((string) $url);
        if ($trimmed === '') {
            return $fallback;
        }

        $parts = parse_url($trimmed);
        if ($parts === false) {
            return $fallback;
        }

        if (isset($parts['scheme']) && ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return $fallback;
        }

        if (isset($parts['host'])) {
            $allowedHosts = array_filter([
                strtolower((string) request()->getHost()),
                strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            ]);

            if (! in_array(strtolower($parts['host']), $allowedHosts, true)) {
                return $fallback;
            }
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || str_starts_with($path, '//') || ! str_starts_with($path, '/admin')) {
            return $fallback;
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
