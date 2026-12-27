<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Ramsey\Collection\Map\AssociativeArrayMap;

class AdminAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt([...$credentials, 'role' => 'admin'], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.attendance.list'));
        }

        return back()
            ->withErrors(['email' => 'ログイン情報が登録されていません。'])
            ->onlyInput('email');Aaa
    }
}
