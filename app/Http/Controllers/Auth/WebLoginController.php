<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;

class WebLoginController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function __invoke(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->authService->loginWeb($credentials, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->landingRouteName()));
    }
}
