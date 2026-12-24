<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Quản lý tài khoản: đăng ký mới, cập nhật hồ sơ (họ tên) và đổi mật khẩu.
 */
class AccountController extends Controller
{

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'email' => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ], [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute phải là chuỗi văn bản.',
            'max' => ':attribute không được vượt quá :max ký tự.',
            'email' => ':attribute phải là địa chỉ email hợp lệ.',
            'email.unique' => 'Địa chỉ email này đã được sử dụng.',
            'password.min' => 'Mật khẩu phải có ít nhất :min ký tự.',
        ], [
            'name' => 'Họ và tên',
            'email' => 'Địa chỉ email',
            'password' => 'Mật khẩu',
        ]);

        try {
            // Tài khoản đăng ký mới luôn có role = 'member' (không nhận role từ form)
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'member',
            ]);

            Auth::login($user);
            Session::regenerate();

            return redirect()->intended(route('workspaces.index'))
                ->with('success', 'Đăng ký thành công. Chào mừng bạn đến với Planin!');
        } catch (QueryException $e) {
            Log::error('Database error during registration', ['exception' => $e]);

            return back()
                ->withInput($request->except('password'))
                ->with('error', 'Không thể tạo tài khoản. Vui lòng thử lại.');
        }
    }

    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute phải là chuỗi văn bản.',
            'name.max' => ':attribute không được vượt quá :max ký tự.',
        ], [
            'name' => 'Họ và tên',
        ]);

        $user = $request->user();
        $user->name = $data['name'];
        $user->save();

        return redirect()->route('account.edit')->with('success', 'Đã cập nhật hồ sơ.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ], [
            'required' => ':attribute không được để trống.',
            'current_password.current_password' => 'Mật khẩu hiện tại không đúng.',
            'password.min' => 'Mật khẩu mới phải có ít nhất :min ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ], [
            'current_password' => 'Mật khẩu hiện tại',
            'password' => 'Mật khẩu mới',
        ]);

        $user = $request->user();
        $user->password = $data['password'];
        $user->save();

        Session::regenerate();

        return redirect()->route('account.edit')->with('success', 'Đã đổi mật khẩu.');
    }
}
