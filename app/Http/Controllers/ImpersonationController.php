<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\ImpersonationManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ImpersonationController extends Controller
{
    public function start(Request $request, int $evaluator, ImpersonationManager $impersonation): RedirectResponse
    {
        $target = User::query()->findOrFail($evaluator);

        try {
            $impersonation->start(
                $request,
                $request->user(),
                $target,
                $request->string('return_url')->toString() ?: url()->previous(),
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->back()
                ->with('error', $exception->errors()['impersonate'][0] ?? 'Não foi possível acessar como este avaliador.');
        }

        return redirect()
            ->route('evaluator.works.index')
            ->with('success', "Você está acessando como {$target->name}.");
    }

    public function leave(Request $request, ImpersonationManager $impersonation): RedirectResponse
    {
        $returnUrl = $impersonation->stop($request);

        if ($returnUrl === null) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Não foi possível restaurar a sessão do administrador. Faça login novamente.']);
        }

        return redirect()
            ->to($returnUrl)
            ->with('success', 'Você voltou para sua conta de administrador.');
    }
}
