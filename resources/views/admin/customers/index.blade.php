@extends('layouts.app')

@section('title', 'Master Data Customer - GCM Tracking')
@section('header', 'Master Data Customer')

@section('content')
<div class="space-y-5"
     x-data="{
         editItem: {
             id: '{{ old('edit_id') }}',
             name: @js(old('name', '')),
             code: @js(old('code', '')),
             pic_name: @js(old('pic_name', '')),
             pic_phone: @js(old('pic_phone', '')),
             address: @js(old('address', '')),
         },
         openCreate() {
             this.$refs.createDialog.showModal();
         },
         openEdit(item) {
             this.editItem = {
                 id: item.id,
                 name: item.name ?? '',
                 code: item.code ?? '',
                 pic_name: item.pic_name ?? '',
                 pic_phone: item.pic_phone ?? '',
                 address: item.address ?? '',
             };
             this.$refs.editDialog.showModal();
         }
     }"
     x-init="
         @if ($errors->any())
             $nextTick(() => {
                 if (@js(old('_form_mode')) === 'edit') {
                     $refs.editDialog.showModal();
                 } else {
                     $refs.createDialog.showModal();
                 }
             });
         @endif
     ">

    <!-- Toolbar Atas -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex-1 flex gap-2 max-w-md">
            <input type="text" name="search" value="{{ request('search') }}"
                placeholder="Cari nama customer, kode, atau PIC..."
                class="w-full px-3.5 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-lg cursor-pointer">
                <x-icon name="search" class="w-4 h-4" />
                <span>Cari</span>
            </button>
            @if (request()->filled('search'))
                <a href="{{ route('admin.customers.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm rounded-lg">
                    <x-icon name="reset" class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </a>
            @endif
        </form>

        <button type="button" @click="openCreate()"
            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Tambah Customer</span>
        </button>
    </div>

    <!-- Tabel Customer -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Customer</th>
                        <th class="px-4 py-3">PIC & Kontak</th>
                        <th class="px-4 py-3">Alamat</th>
                        <th class="px-4 py-3 text-center">Total Order</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $cust)
                        <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-blue-50/50 transition-colors">
                            <td class="px-4 py-3 text-slate-500 font-mono text-xs">{{ $cust->code ?? '-' }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $cust->name }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                <div>{{ $cust->pic_name ?? '-' }}</div>
                                @if ($cust->pic_phone)
                                    <div class="text-xs text-slate-400">{{ $cust->pic_phone }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-500 text-xs max-w-xs truncate">{{ $cust->address ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ $cust->orders_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" @click="openEdit(@js($cust))"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition cursor-pointer">
                                    <x-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                                @if ($cust->orders_count === 0)
                                    <form method="POST" action="{{ route('admin.customers.destroy', $cust) }}" class="inline"
                                          onsubmit="return confirm('Hapus customer ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold transition cursor-pointer">
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400">Data customer tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Customer -->
    <dialog x-ref="createDialog" @click="if ($event.target === $el) $el.close()"
        class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-transparent p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs">
        <div class="bg-white rounded-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Tambah Customer Baru</h3>
                <button type="button" @click="$refs.createDialog.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
                    <x-icon name="close" class="w-5 h-5" />
                </button>
            </div>
            <form method="POST" action="{{ route('admin.customers.store') }}" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="_form_mode" value="create">

                @if ($errors->any() && old('_form_mode') === 'create')
                    <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->first() }}</div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode</label>
                        <input type="text" name="code" value="{{ old('_form_mode') === 'create' ? old('code') : '' }}" placeholder="C-001"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Customer <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('_form_mode') === 'create' ? old('name') : '' }}" required
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                        <input type="text" name="pic_name" value="{{ old('_form_mode') === 'create' ? old('pic_name') : '' }}"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon PIC</label>
                        <input type="text" name="pic_phone" value="{{ old('_form_mode') === 'create' ? old('pic_phone') : '' }}"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat</label>
                    <textarea name="address" rows="2" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">{{ old('_form_mode') === 'create' ? old('address') : '' }}</textarea>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="$refs.createDialog.close()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium cursor-pointer">
                        <x-icon name="close" class="w-4 h-4" />
                        <span>Batal</span>
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    <!-- Modal Edit Customer -->
    <dialog x-ref="editDialog" @click="if ($event.target === $el) $el.close()"
        class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-transparent p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs">
        <div class="bg-white rounded-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Edit Customer</h3>
                <button type="button" @click="$refs.editDialog.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
                    <x-icon name="close" class="w-5 h-5" />
                </button>
            </div>
            <form method="POST" :action="'{{ url('/admin/customers') }}/' + editItem.id" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form_mode" value="edit">
                <input type="hidden" name="edit_id" x-model="editItem.id">

                @if ($errors->any() && old('_form_mode') === 'edit')
                    <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->first() }}</div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode</label>
                        <input type="text" name="code" x-model="editItem.code"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Customer <span class="text-red-500">*</span></label>
                        <input type="text" name="name" x-model="editItem.name" required
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                        <input type="text" name="pic_name" x-model="editItem.pic_name"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon PIC</label>
                        <input type="text" name="pic_phone" x-model="editItem.pic_phone"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat</label>
                    <textarea name="address" rows="2" x-model="editItem.address" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="$refs.editDialog.close()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium cursor-pointer">
                        <x-icon name="close" class="w-4 h-4" />
                        <span>Batal</span>
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Update</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

</div>
@endsection