<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Redireciona o usuário conforme seu status de autenticação e papel.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->hasRole('evaluator')) {
            return redirect()->route('evaluator.works.index');
        }

        return redirect()->route('login');
    }
}
