@extends('layouts.app')

@section('title', 'Manajemen User & Hak Akses - GCM Tracking')
@section('header', 'Manajemen User & Hak Akses Input')

@section('content')
    @php
        $adminRoleId = $roles->firstWhere('name', 'admin')?->id;
        $userRoleId = $roles->firstWhere('name', 'user')?->id;
    @endphp

    <div class="space-y-5" x-data="{
             selectedRoleId: '{{ old('role_id', $userRoleId) }}',
             adminRoleId: '{{ $adminRoleId }}'
         }" x-init="@if ($errors->any()) $nextTick(() => $refs.createUserDialog.showModal()) @endif">

        <!-- Toolbar Atas -->
        <div
            class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex-1 flex gap-2 max-w-md">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari nama, email, atau departemen..."
                    class="w-full px-3.5 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-lg cursor-pointer">
                    <x-icon name="search" class="w-4 h-4" />
                    Cari
                </button>
                @if (request()->filled('search'))
                    <a href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm rounded-lg">
                        <x-icon name="reset" class="w-3.5 h-3.5" />
                        Reset
                    </a>
                @endif
            </form>

            <button type="button" @click="$refs.createUserDialog.showModal()"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
                <x-icon name="user-plus" class="w-4 h-4" />
                Tambah User Baru
            </button>
        </div>

        <!-- Tabel Daftar User -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-500 text-slate-100 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Nama & Email</th>
                            <th class="px-4 py-3">Departemen</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Hak Akses Input (Section Edit)</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $u)
                            @php
                                $isUserAdmin = $u->roles->contains('name', 'admin');
                                $editableCodes = $u->sectionPermissions->where('can_edit', true)->pluck('section_code');
                            @endphp
                            <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-blue-50/50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">{{ $u->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $u->department ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($isUserAdmin)
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
                                            Admin
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                            User
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($isUserAdmin)
                                        <span class="text-xs font-medium text-purple-700">Akses Penuh (Semua Section)</span>
                                    @elseif ($editableCodes->isEmpty())
                                        <span class="text-xs text-slate-400 italic">Read-Only (Tidak ada izin edit)</span>
                                    @else
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($editableCodes as $code)
                                                <span
                                                    class="px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-700 text-[11px] font-semibold">
                                                    {{ $code }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($u->is_active)
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Aktif</span>
                                    @else
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.edit', $u) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                        <x-icon name="shield" class="w-3.5 h-3.5" />
                                        Kelola
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400">
                                    Data user tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="px-5 py-3 border-t border-slate-200 bg-slate-50">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Popup Tambah User Baru -->
        <dialog x-ref="createUserDialog" @click="if ($event.target === $el) $el.close()"
            class="m-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-transparent p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs">
            <div class="bg-white rounded-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Tambah User Baru</h3>
                        <p class="text-xs text-slate-500">Buat akun karyawan dan tentukan izin akses section form</p>
                    </div>
                    <button type="button" @click="$refs.createUserDialog.close()"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
                        ✕
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.users.store') }}" class="p-6 space-y-5 overflow-y-auto">
                    @csrf

                    @if ($errors->any())
                        <div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span
                                    class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login <span
                                    class="text-red-500">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" required
                                placeholder="nama@dnp.local"
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password <span
                                    class="text-red-500">*</span></label>
                            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Departemen</label>
                            <input type="text" name="department" value="{{ old('department') }}"
                                placeholder="Contoh: Prepress, MDG, Cylinder, Sales Admin"
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Role <span
                                    class="text-red-500">*</span></label>
                            <select name="role_id" x-model="selectedRoleId" required
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->label }} ({{ $role->name }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" checked
                                    class="w-4 h-4 rounded text-blue-600 border-slate-300">
                                <span>Akun Aktif (Bisa Login)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Pengaturan Matriks Semua Seksi -->
                    <div class="border-t border-slate-200 pt-4">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                            Matriks Hak Akses Input (Naskah & GCM)
                        </h4>

                        <div x-show="selectedRoleId == adminRoleId"
                            class="p-3 rounded-lg bg-purple-50 border border-purple-200 text-xs text-purple-800">
                            Role <strong>Admin</strong> otomatis memiliki hak akses penuh (lihat & edit) pada seluruh
                            section naskah & GCM.
                        </div>

                        <div x-show="selectedRoleId != adminRoleId"
                            class="border border-slate-200 rounded-xl overflow-hidden">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200">
                                    <tr>
                                        <th class="px-4 py-2.5">Section Form</th>
                                        <th class="px-4 py-2.5 text-center w-24">View</th>
                                        <th class="px-4 py-2.5 text-center w-24">Edit / Input</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($sections as $sec)
                                        <tr>
                                            <td class="px-4 py-2.5">
                                                <div class="font-semibold text-slate-800">{{ $sec->section_name }}</div>
                                                <div class="font-semibold text-slate-800 flex items-center gap-1.5">
                                                    <span
                                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $sec->module === 'NASKAH' ? 'bg-sky-100 text-sky-700' : 'bg-indigo-100 text-indigo-700' }}">
                                                        {{ $sec->module }}
                                                    </span>
                                                    <span>{{ $sec->section_name }}</span>
                                                </div>
                                                <div class="text-[11px] text-slate-400">{{ $sec->description }}</div>
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                <input type="checkbox" name="permissions[{{ $sec->section_code }}][can_view]"
                                                    value="1" @checked(old("permissions.{$sec->section_code}.can_view", true))
                                                    class="w-4 h-4 rounded text-slate-700 border-slate-300">
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                <input type="checkbox" name="permissions[{{ $sec->section_code }}][can_edit]"
                                                    value="1" @checked(old("permissions.{$sec->section_code}.can_edit", false))
                                                    class="w-4 h-4 rounded text-blue-600 border-slate-300">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                        <button type="button" @click="$refs.createUserDialog.close()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium cursor-pointer">
                            <x-icon name="close" class="w-4 h-4" />
                            Batal
                        </button>
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                            <x-icon name="check" class="w-4 h-4" />
                            Simpan User
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

    </div>
@endsection