<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý tài khoản quản trị (Admin / Support).
 * Chỉ dành riêng cho Quản trị viên cấp cao (role = admin).
 */
class AdminManageController extends Controller
{
    /**
     * Danh sách tài khoản quản trị.
     */
    public function index(Request $request): View
    {
        $admins = Admin::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%' . $request->string('q') . '%';
                $query->where('name', 'like', $q)->orWhere('email', 'like', $q);
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->string('role'));
            })
            ->orderBy('role')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.admins.index', compact('admins'));
    }

    /**
     * Form tạo tài khoản quản trị mới.
     */
    public function create(): View
    {
        return view('admin.admins.form', [
            'admin' => new Admin(),
            'isEdit' => false,
        ]);
    }

    /**
     * Lưu tài khoản quản trị mới.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'string', 'email', 'max:191', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:6', 'max:32'],
            'role'     => ['required', 'in:admin,support'],
        ], [
            'name.required'     => 'Vui lòng nhập họ tên.',
            'email.required'    => 'Vui lòng nhập email đăng nhập.',
            'email.email'       => 'Email không đúng định dạng.',
            'email.unique'      => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min'      => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'      => 'Mật khẩu tối đa 32 ký tự.',
            'role.required'     => 'Vui lòng chọn vai trò.',
            'role.in'           => 'Vai trò không hợp lệ.',
        ]);

        $admin = Admin::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => $validated['role'],
        ]);

        $roleLabel = $admin->isSupport() ? 'Hỗ trợ viên (Support)' : 'Quản trị viên (Admin)';

        return redirect()->route('admin.admins.index')
            ->with('status', "Đã tạo tài khoản {$roleLabel}: {$admin->email}.");
    }

    /**
     * Form sửa tài khoản quản trị.
     */
    public function edit(Admin $admin): View
    {
        return view('admin.admins.form', [
            'admin' => $admin,
            'isEdit' => true,
        ]);
    }

    /**
     * Cập nhật thông tin tài khoản quản trị.
     */
    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'string', 'email', 'max:191', Rule::unique('admins', 'email')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:6', 'max:32'],
            'role'     => ['required', 'in:admin,support'],
        ], [
            'name.required'  => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập email đăng nhập.',
            'email.email'    => 'Email không đúng định dạng.',
            'email.unique'   => 'Email này đã được sử dụng.',
            'password.min'   => 'Mật khẩu tối thiểu 6 ký tự.',
            'password.max'   => 'Mật khẩu tối đa 32 ký tự.',
            'role.required'  => 'Vui lòng chọn vai trò.',
            'role.in'        => 'Vai trò không hợp lệ.',
        ]);

        // Không cho phép tự hạ quyền admin của chính mình nếu chỉ có 1 mình
        if ($admin->id === $request->user('admin')->id && $validated['role'] !== 'admin') {
            return back()->with('error', 'Bạn không thể tự hạ quyền của chính tài khoản đang đăng nhập.');
        }

        $admin->name  = $validated['name'];
        $admin->email = $validated['email'];
        $admin->role  = $validated['role'];

        if (! empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return redirect()->route('admin.admins.index')
            ->with('status', "Đã cập nhật tài khoản quản trị: {$admin->email}.");
    }

    /**
     * Xoá tài khoản quản trị (chặn tự xoá chính mình).
     */
    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        if ($admin->id === $request->user('admin')->id) {
            return back()->with('error', 'Bạn không thể tự xoá tài khoản của chính mình.');
        }

        $email = $admin->email;
        $admin->delete();

        return redirect()->route('admin.admins.index')
            ->with('status', "Đã xoá tài khoản quản trị {$email}.");
    }
}
