<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSection;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSectionPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['roles', 'sectionPermissions']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();
        $roles = Role::orderBy('id')->get();
        $sections = FormSection::orderBy('sort_order')->get();

        return view('admin.users.index', compact('users', 'roles', 'sections'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:6'],
            'department' => ['nullable', 'string', 'max:50'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'role_id'    => ['required', 'exists:roles,id'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $sections = FormSection::orderBy('sort_order')->get();
        $role = Role::findOrFail($validated['role_id']);

        DB::transaction(function () use ($request, $validated, $sections, $role) {
            $user = User::create([
                'name'       => $validated['name'],
                'email'      => $validated['email'],
                'password'   => Hash::make($validated['password']),
                'department' => $validated['department'] ?? null,
                'phone'      => $validated['phone'] ?? null,
                'is_active'  => $request->boolean('is_active', true),
            ]);

            $user->roles()->sync([$role->id]);

            $this->syncPermissions($user, $role, $sections, $request->input('permissions', []));
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'User baru dan hak akses section berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $user->load(['roles', 'sectionPermissions']);
        $roles = Role::orderBy('id')->get();
        $sections = FormSection::orderBy('sort_order')->get();
        $permMap = $user->sectionPermissions->keyBy('section_code');
        $currentRoleId = $user->roles->first()?->id;

        return view('admin.users.edit', compact('user', 'roles', 'sections', 'permMap', 'currentRoleId'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'   => ['nullable', 'string', 'min:6'],
            'department' => ['nullable', 'string', 'max:50'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'role_id'    => ['required', 'exists:roles,id'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $role = Role::findOrFail($validated['role_id']);
        $isActive = $request->boolean('is_active');

        // Cegah admin menonaktifkan atau mencabut role admin dirinya sendiri
        if ($request->user()->id === $user->id) {
            if (!$isActive) {
                return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            if ($role->name !== 'admin') {
                return back()->with('error', 'Anda tidak dapat menurunkan role Admin milik Anda sendiri.');
            }
        }

        $sections = FormSection::orderBy('sort_order')->get();

        DB::transaction(function () use ($request, $user, $validated, $role, $isActive, $sections) {
            $updateData = [
                'name'       => $validated['name'],
                'email'      => $validated['email'],
                'department' => $validated['department'] ?? null,
                'phone'      => $validated['phone'] ?? null,
                'is_active'  => $isActive,
            ];

            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $user->update($updateData);
            $user->roles()->sync([$role->id]);

            $this->syncPermissions($user, $role, $sections, $request->input('permissions', []));
        });

        return redirect()->route('admin.users.edit', $user)
            ->with('success', 'Profil user dan matriks hak akses 7 seksi berhasil diperbarui.');
    }

    private function syncPermissions(User $user, Role $role, $sections, array $permInput): void
    {
        foreach ($sections as $sec) {
            $code = $sec->section_code;

            if ($role->name === 'admin') {
                $canView = true;
                $canEdit = true;
            } else {
                $canEdit = !empty($permInput[$code]['can_edit']);
                // Jika user diizinkan edit suatu section, otomatis harus boleh melihatnya
                $canView = $canEdit ? true : !empty($permInput[$code]['can_view']);
            }

            UserSectionPermission::updateOrCreate(
                [
                    'user_id'      => $user->id,
                    'section_code' => $code,
                ],
                [
                    'can_view' => $canView,
                    'can_edit' => $canEdit,
                ]
            );
        }
    }
}