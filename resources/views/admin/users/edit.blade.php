@extends('layouts.app')

@section('title', 'Kelola User & Hak Akses - ' . $user->name)
@section('header', 'Kelola Profil & Matriks Hak Akses User')

@section('content')
    @php
        $adminRoleId = $roles->firstWhere('name', 'admin')?->id;
    @endphp

    <div class="max-w-4xl space-y-5" x-data="{
             selectedRoleId: '{{ old('role_id', $currentRoleId) }}',
             adminRoleId: '{{ $adminRoleId }}',
             setAllEdit(state) {
                 document.querySelectorAll('.perm-edit').forEach(el => el.checked = state);
                 if (state) {
                     document.querySelectorAll('.perm-view').forEach(el => el.checked = true);
                 }
             }
         }">

        <div>
            <a href="{{ route('admin.users.index') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 shadow-xs transition">
                <x-icon name="back" class="w-4 h-4" />
                <span>Kembali ke Daftar User</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Card Profil User -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                    <h3 class="font-bold text-slate-800 text-sm">Informasi Akun User</h3>
                </div>
                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email Login</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Departemen</label>
                        <input type="text" name="department" value="{{ old('department', $user->department) }}"
                            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">No. Telepon / Ext</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Role</label>
                        <select name="role_id" x-model="selectedRoleId" required
                            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->label }} ({{ $role->name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Reset Password (Opsional)</label>
                        <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak ingin ganti"
                            class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="md:col-span-2 pt-1">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))
                                class="w-4 h-4 rounded text-blue-600 border-slate-300">
                            <span>Akun Aktif (Diizinkan login ke sistem)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Card Matriks Hak Akses semua Seksi -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div
                    class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Matriks Hak Akses Input (Section Naskah & GCM)</h3>
                        <p class="text-xs text-slate-500">Atur bagian form order mana yang bisa dilihat dan diedit oleh user
                            ini</p>
                    </div>
                    <div x-show="selectedRoleId != adminRoleId" class="flex gap-2">
                        <button type="button" @click="setAllEdit(true)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold cursor-pointer">
                            <x-icon name="check" class="w-3.5 h-3.5" />
                            Centang Semua Edit
                        </button>
                        <button type="button" @click="setAllEdit(false)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                            <x-icon name="lock" class="w-3.5 h-3.5" />
                            Read-Only Semua
                        </button>
                    </div>
                </div>

                <div x-show="selectedRoleId == adminRoleId" class="p-5 bg-purple-50 text-sm text-purple-800">
                    User ini menggunakan role <strong>Admin</strong>, sehingga otomatis memiliki izin penuh (View & Edit)
                    pada seluruh section form (Naskah & GCM).
                </div>

                <div x-show="selectedRoleId != adminRoleId" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">No</th>
                                <th class="px-5 py-3">Nama Section & Cakupan Field</th>
                                <th class="px-5 py-3 text-center">Boleh Lihat (View)</th>
                                <th class="px-5 py-3 text-center">Boleh Input / Edit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sections as $sec)
                                @php
                                    $perm = $permMap[$sec->section_code] ?? null;
                                    $canView = old("permissions.{$sec->section_code}.can_view", $perm ? $perm->can_view : true);
                                    $canEdit = old("permissions.{$sec->section_code}.can_edit", $perm ? $perm->can_edit : false);
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-slate-500 font-medium">{{ $sec->sort_order }}</td>
                                    <td class="px-5 py-3">
                                        <div class="font-semibold text-slate-800">{{ $sec->section_name }}</div>
                                        <div class="font-semibold text-slate-800 flex items-center gap-2">
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $sec->module === 'NASKAH' ? 'bg-sky-100 text-sky-700' : 'bg-indigo-100 text-indigo-700' }}">
                                                {{ $sec->module }}
                                            </span>
                                            <span>{{ $sec->section_name }}</span>
                                        </div>
                                        <div class="text-xs text-slate-500">{{ $sec->description }}</div>
                                        <div class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $sec->section_code }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        <input type="checkbox" name="permissions[{{ $sec->section_code }}][can_view]" value="1"
                                            @checked($canView)
                                            class="perm-view w-4 h-4 rounded text-slate-700 border-slate-300 cursor-pointer">
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        <input type="checkbox" name="permissions[{{ $sec->section_code }}][can_edit]" value="1"
                                            @checked($canEdit)
                                            class="perm-edit w-4 h-4 rounded text-blue-600 border-slate-300 cursor-pointer">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center gap-1 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                    <x-icon name="close" class="w-4 h-4" />
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-1 px-6 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    <x-icon name="check" class="w-4 h-4" />
                    Simpan Pengaturan
                </button>
            </div>
        </form>

    </div>
@endsection