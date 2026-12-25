<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

/**
 * Xác thực tài khoản: đăng nhập và đăng xuất bằng Session Laravel.
 */
class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ], [
            'required' => ':attribute không được để trống.',
            'email' => ':attribute không đúng định dạng.',
            'max' => ':attribute không được vượt quá :max ký tự.',
        ], [
            'email' => 'Địa chỉ email',
            'password' => 'Mật khẩu',
        ]);

        $credentials = [
            'email' => $data['email'],
            'password' => $data['password'],
        ];
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['login_error' => 'Email hoặc mật khẩu không chính xác.']);
        }

        Session::regenerate();

        return redirect()->intended(route('workspaces.index'));
    }

    public function logout(): RedirectResponse
    {
        Auth::logout();
        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('home');
    }
}
