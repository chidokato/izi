<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $departmentId = $request->input('department_id');
        $permission = $request->input('permission');
        $status = $request->input('status');

        $users = User::query()
            ->with(['employee', 'employee.department'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhereHas('employee', function ($q2) use ($search) {
                          $q2->where('employee_code', 'like', "%{$search}%")
                             ->orWhere('name', 'like', "%{$search}%");
                      });
                });
            })
            ->when($departmentId !== null && $departmentId !== '', function ($query) use ($departmentId) {
                $query->whereHas('employee', function ($q) use ($departmentId) {
                    $q->where('department_id', $departmentId);
                });
            })
            ->when($permission !== null && $permission !== '', function ($query) use ($permission) {
                $query->where('permission', (int) $permission);
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('is_active', (int) $status === 1);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table_html' => view('backend.users._table', compact('users'))->render(),
            ]);
        }

        $departments = Department::orderBy('name')->pluck('name', 'id');

        return view('backend.users.index', compact(
            'users',
            'search',
            'departments',
            'departmentId',
            'permission',
            'status'
        ));
    }

    public function create(): View
    {
        $employees = Employee::all();
        return view('backend.users.create', compact('employees'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'secondary_phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_phone' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_avatar' => ['nullable'],
            'permission' => ['required', 'integer', 'in:1,2,3'],
            'employee_id' => ['nullable', 'exists:employees,id', 'unique:users,employee_id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'employee_id.unique' => 'Nhân viên này đã được liên kết với một tài khoản khác.',
        ]);

        $avatarPath = null;

        if ($request->hasFile('avatar_file')) {
            $avatarPath = $this->storeAvatar($request->file('avatar_file'));
        }

        User::create([
            'name' => $validated['name'],
            'job_title' => $validated['job_title'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'secondary_phone' => $validated['secondary_phone'] ?? null,
            'whatsapp_phone' => $validated['whatsapp_phone'] ?? null,
            'avatar' => $avatarPath,
            'permission' => $validated['permission'],
            'employee_id' => $validated['employee_id'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('backend.users.index')
            ->with('success', 'Them user thanh cong.');
    }

    public function edit(User $user): View
    {
        $employees = Employee::all();
        return view('backend.users.edit', compact('user', 'employees'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'secondary_phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_phone' => ['nullable', 'string', 'max:50'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'avatar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_avatar' => ['nullable'],
            'permission' => ['required', 'integer', 'in:1,2,3'],
            'employee_id' => [
                'nullable',
                'exists:employees,id',
                Rule::unique('users', 'employee_id')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'employee_id.unique' => 'Nhân viên này đã được liên kết với một tài khoản khác.',
        ]);

        $avatarPath = $user->avatar;

        if ($request->boolean('remove_avatar') && $avatarPath) {
            $this->deleteAvatarIfExists($avatarPath);
            $avatarPath = null;
        }

        if ($request->hasFile('avatar_file')) {
            $this->deleteAvatarIfExists($avatarPath);
            $avatarPath = $this->storeAvatar($request->file('avatar_file'));
        }

        $data = [
            'name' => $validated['name'],
            'job_title' => $validated['job_title'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'secondary_phone' => $validated['secondary_phone'] ?? null,
            'whatsapp_phone' => $validated['whatsapp_phone'] ?? null,
            'avatar' => $avatarPath,
            'permission' => $validated['permission'],
            'employee_id' => $validated['employee_id'] ?? null,
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()
            ->route('backend.users.index')
            ->with('success', 'Cap nhat user thanh cong.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return redirect()
                ->route('backend.users.index')
                ->with('error', 'Không thể xóa tài khoản đang đăng nhập.');
        }

        $avatar = $user->avatar;

        try {
            $user->delete();
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000' || ($e->errorInfo[1] ?? null) === 1451) {
                return redirect()
                    ->route('backend.users.index')
                    ->with('error', 'Không thể xóa tài khoản này vì đã phát sinh dữ liệu liên quan (chấm công, duyệt phiếu, nhật ký...). Vui lòng khóa tài khoản thay vì xóa.');
            }

            throw $e;
        }

        $this->deleteAvatarIfExists($avatar);

        return redirect()
            ->route('backend.users.index')
            ->with('success', 'Xóa tài khoản thành công.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return redirect()
                ->back()
                ->with('error', 'Không thể thay đổi trạng thái tài khoản đang đăng nhập.');
        }

        $user->update(['is_active' => !$user->is_active]);

        return redirect()
            ->back()
            ->with('success', 'Đã cập nhật trạng thái hoạt động.');
    }

    protected function storeAvatar($file): string
    {
        $directory = public_path('uploads/users');

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $filename = 'avatar-' . Str::random(20) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($directory, $filename);

        return 'uploads/users/' . $filename;
    }

    protected function deleteAvatarIfExists(?string $path): void
    {
        if (! $path || ! Str::startsWith($path, 'uploads/users/')) {
            return;
        }

        $fullPath = public_path($path);

        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
