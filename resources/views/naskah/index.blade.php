@extends('layouts.app')

@section('title', 'Perputaran Naskah Gravure - GCM Tracking')
@section('header', 'Perputaran Naskah Gravure (Pre-GCM)')

@section('content')
    <div class="space-y-5" x-data x-init="@if ($errors->any()) $nextTick(() => $refs.createNaskahDialog.showModal()) @endif">

        @php
            $hasActiveFilter = request()->filled('search')
                || request()->filled('month')
                || request()->filled('status')
                || request()->filled('customer_id')
                || request()->filled('sales_id')
                || request()->filled('gcm_status');
        @endphp

        <!-- Toolbar & Filter -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Filter & Pencarian Naskah</h2>
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $naskahs->total() }}</span> job naskah
                        &bull; Status <span class="font-semibold text-emerald-600">SELESAI BP</span> otomatis diteruskan ke GCM Tracking
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    @if ($hasActiveFilter)
                        <a href="{{ route('naskah.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                            <x-icon name="reset" class="w-3.5 h-3.5" />
                            <span>Reset Filter</span>
                        </a>
                    @endif

                    @if (auth()->user()->canEditSection('NASKAH_INFO'))
                        <button type="button" @click="$refs.createNaskahDialog.showModal()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Tambah Naskah Baru</span>
                        </button>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('naskah.index') }}" class="p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                    <div class="lg:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Cari Naskah
                        </label>
                        <div class="relative">
                            <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="No. Job AW, Article, MDG..."
                                class="w-full pl-9 pr-3.5 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Bulan Dibuat
                        </label>
                        <input type="month" name="month" value="{{ request('month') }}"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Customer
                        </label>
                        <select name="customer_id"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <option value="">Semua Customer</option>
                            @foreach ($customers as $cust)
                                <option value="{{ $cust->id }}" @selected((string) request('customer_id') === (string) $cust->id)>
                                    {{ $cust->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Sales PIC
                        </label>
                        <select name="sales_id"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <option value="">Semua Sales</option>
                            @foreach ($salesList as $sales)
                                <option value="{{ $sales->id }}" @selected((string) request('sales_id') === (string) $sales->id)>
                                    {{ $sales->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Integrasi GCM
                        </label>
                        <select name="gcm_status"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <option value="">Semua</option>
                            <option value="transferred" @selected(request('gcm_status') === 'transferred')>Sudah di GCM</option>
                            <option value="not_transferred" @selected(request('gcm_status') === 'not_transferred')>Belum di GCM</option>
                        </select>
                    </div>

                    <input type="hidden" name="status" value="{{ request('status') }}">

                    <div class="lg:col-span-1">
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-lg transition cursor-pointer">
                            <x-icon name="search" class="w-4 h-4" />
                            <span>Cari</span>
                        </button>
                    </div>
                </div>

                <!-- Status Pills -->
                <div class="pt-3 border-t border-slate-100 flex items-center gap-1.5 flex-wrap">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1.5">Status:</span>

                    <a href="{{ route('naskah.index', request()->except('status', 'page')) }}"
                        class="px-3 py-1 rounded-full text-xs font-semibold transition {{ !request('status') ? 'bg-slate-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>

                    @foreach ($statuses as $st)
                        <a href="{{ route('naskah.index', array_merge(request()->except('page'), ['status' => $st])) }}"
                            class="px-3 py-1 rounded-full text-xs font-semibold transition {{ request('status') === $st ? 'bg-slate-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $st }}
                        </a>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Tabel Naskah -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-500 text-slate-100 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">No. Job AW</th>
                            <th class="px-4 py-3">Article / MDG</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Sales</th>
                            <th class="px-4 py-3">Jenis / Proses</th>
                            <th class="px-4 py-3 text-center">Warna</th>
                            <th class="px-4 py-3 text-center">Koreksi</th>
                            <th class="px-4 py-3">Status Proses</th>
                            <th class="px-4 py-3">Integrasi GCM</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($naskahs as $naskah)
                            @php
                                $badgeClass = match ($naskah->current_status) {
                                    'SELESAI BP' => 'bg-emerald-100 text-emerald-700',
                                    'BP - CROMALIN' => 'bg-violet-100 text-violet-700',
                                    'PROSES ARTWORK' => 'bg-sky-100 text-sky-700',
                                    'CANCELLED' => 'bg-rose-100 text-rose-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="odd:bg-white even:bg-slate-50/70 hover:bg-blue-50/60 transition-colors">
                                <td class="px-4 py-3 font-medium text-slate-700 whitespace-nowrap">
                                    {{ $naskah->no_job_aw ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">{{ $naskah->article_name }}</div>
                                    @if ($naskah->no_mdg || $naskah->referensi_mdg)
                                        <div class="text-xs text-slate-400">
                                            MDG: {{ $naskah->no_mdg ?? '-' }}
                                            @if ($naskah->referensi_mdg)
                                                &bull; Ref: {{ $naskah->referensi_mdg }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $naskah->customer->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $naskah->sales->name ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $naskah->status_order === 'NEW' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $naskah->status_order }}
                                    </span>
                                    @if ($naskah->proses_type)
                                        <span class="ml-1 px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-amber-700">
                                            {{ $naskah->proses_type }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap text-xs font-medium text-slate-600">
                                    <span class="text-emerald-600 font-bold">{{ $naskah->color_proses }}</span>
                                    / {{ $naskah->total_color }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if ($naskah->revision_count > 0)
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-50 border border-sky-200 text-sky-700">
                                            K{{ $naskah->revision_count }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                        {{ $naskah->current_status }}
                                    </span>
                                    @if ($naskah->current_status === 'PROSES ARTWORK' && $naskah->revision_count > 0)
                                        <div class="text-[11px] text-sky-700 font-medium mt-0.5">
                                            Koreksi ke-{{ $naskah->revision_count }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($naskah->order)
                                        <a href="{{ route('orders.edit', $naskah->order) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 transition">
                                            <span>Sudah di GCM</span>
                                            <x-icon name="arrow-right" class="w-3 h-3" />
                                        </a>
                                    @elseif ($naskah->is_cancelled)
                                        <span class="text-xs text-rose-500 font-medium">Dibatalkan</span>
                                    @else
                                        <span class="text-xs text-slate-400">Menunggu BP Out</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('naskah.edit', $naskah) }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                            <x-icon name="edit" class="w-3.5 h-3.5" />
                                            <span>Detail / Input</span>
                                        </a>

                                        @if (auth()->user()->canEditSection('NASKAH_INFO') && !$naskah->order)
                                            <form method="POST" action="{{ route('naskah.destroy', $naskah) }}"
                                                onsubmit="return confirm('Hapus naskah ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus naskah"
                                                    class="inline-flex items-center p-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition cursor-pointer">
                                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-slate-400">
                                    Data naskah tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($naskahs->hasPages())
                <div class="px-5 py-3 border-t border-slate-200 bg-slate-50">
                    {{ $naskahs->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Naskah Baru (Single / Multiple Input) -->
        @if (auth()->user()->canEditSection('NASKAH_INFO'))
            @php
                $oldNaskahs = old('naskahs', [
                    [
                        'no_job_aw' => '',
                        'article_name' => '',
                        'customer_id' => '',
                        'sales_id' => '',
                        'no_mdg' => '',
                        'color_proses' => 0,
                        'total_color' => 0,
                        'status_order' => 'NEW',
                        'proses_type' => 'BC',
                        'referensi_mdg' => '',
                        'artwork_date_in' => '',
                        'keterangan' => '',
                    ],
                ]);
                $oldNaskahs = collect(array_values($oldNaskahs))->map(function ($row, $idx) {
                    return [
                        '_key' => 'init-' . $idx . '-' . uniqid(),
                        'no_job_aw' => $row['no_job_aw'] ?? '',
                        'article_name' => $row['article_name'] ?? '',
                        'customer_id' => (string) ($row['customer_id'] ?? ''),
                        'sales_id' => (string) ($row['sales_id'] ?? ''),
                        'no_mdg' => $row['no_mdg'] ?? '',
                        'color_proses' => (int) ($row['color_proses'] ?? 0),
                        'total_color' => (int) ($row['total_color'] ?? 0),
                        'status_order' => $row['status_order'] ?? 'NEW',
                        'proses_type' => $row['proses_type'] ?? '',
                        'referensi_mdg' => $row['referensi_mdg'] ?? '',
                        'artwork_date_in' => $row['artwork_date_in'] ?? '',
                        'keterangan' => $row['keterangan'] ?? '',
                    ];
                })->values();
            @endphp

            <dialog x-ref="createNaskahDialog" @click="if ($event.target === $el) $el.close()"
                class="m-auto w-full max-w-6xl rounded-2xl border border-slate-200 bg-transparent p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs">
                <div class="bg-white rounded-2xl overflow-hidden max-h-[90vh] flex flex-col"
                    x-data="{
                        rows: @js($oldNaskahs),
                        newRow() {
                            return {
                                _key: 'row-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                                no_job_aw: '',
                                article_name: '',
                                customer_id: '',
                                sales_id: '',
                                no_mdg: '',
                                color_proses: 0,
                                total_color: 0,
                                status_order: 'NEW',
                                proses_type: 'BC',
                                referensi_mdg: '',
                                artwork_date_in: '',
                                keterangan: '',
                            };
                        },
                        addRow() { this.rows.push(this.newRow()); },
                        removeRow(idx) { if (this.rows.length > 1) this.rows.splice(idx, 1); }
                    }">

                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Tambah Naskah Baru (Single / Multiple Input)</h3>
                            <p class="text-xs text-slate-500">Data naskah akan lanjut otomatis ke GCM Tracking setelah <strong>BP Date Out</strong> diisi.</p>
                        </div>
                        <button type="button" @click="$refs.createNaskahDialog.close()" aria-label="Tutup modal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <form method="POST" action="{{ route('naskah.store') }}" class="flex-1 flex flex-col overflow-hidden">
                        @csrf
                        <div class="p-6 space-y-4 overflow-y-auto flex-1">
                            @if ($errors->any())
                                <div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                                    <ul class="list-disc list-inside space-y-1">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <template x-for="(row, index) in rows" :key="row._key">
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                        <span class="text-xs font-bold text-slate-700">Naskah #<span x-text="index + 1"></span></span>
                                        <button type="button" @click="removeRow(index)" x-show="rows.length > 1"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold cursor-pointer">
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                            Hapus
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Job AW</label>
                                            <input type="text" :name="'naskahs[' + index + '][no_job_aw]'" x-model="row.no_job_aw"
                                                placeholder="AW-564746"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-4">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Article <span class="text-red-500">*</span></label>
                                            <input type="text" :name="'naskahs[' + index + '][article_name]'" x-model="row.article_name" required
                                                placeholder="Nama produk / kemasan..."
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Customer <span class="text-red-500">*</span></label>
                                            <select :name="'naskahs[' + index + '][customer_id]'" x-model="row.customer_id" required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                                <option value="">-- Pilih Customer --</option>
                                                @foreach ($customers as $cust)
                                                    <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sales PIC</label>
                                            <select :name="'naskahs[' + index + '][sales_id]'" x-model="row.sales_id"
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                                <option value="">-- Pilih Sales --</option>
                                                @foreach ($salesList as $sales)
                                                    <option value="{{ $sales->id }}">{{ $sales->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. MDG</label>
                                            <input type="text" :name="'naskahs[' + index + '][no_mdg]'" x-model="row.no_mdg"
                                                placeholder="31380"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Refrensi MDG</label>
                                            <input type="text" :name="'naskahs[' + index + '][referensi_mdg]'" x-model="row.referensi_mdg"
                                                placeholder="30712"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Color Proses</label>
                                            <input type="number" min="0" :name="'naskahs[' + index + '][color_proses]'" x-model="row.color_proses"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Total Color</label>
                                            <input type="number" min="0" :name="'naskahs[' + index + '][total_color]'" x-model="row.total_color"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Status (N/C) <span class="text-red-500">*</span></label>
                                            <select :name="'naskahs[' + index + '][status_order]'" x-model="row.status_order" required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                                <option value="NEW">NEW</option>
                                                <option value="CHANGE">CHANGE</option>
                                            </select>
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Proses (BM/BC)</label>
                                            <select :name="'naskahs[' + index + '][proses_type]'" x-model="row.proses_type"
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                                <option value="">-- Pilih --</option>
                                                <option value="BC">BC</option>
                                                <option value="BM">BM</option>
                                                <option value="BN">BN</option>
                                            </select>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Artwork Date In</label>
                                            <input type="date" :name="'naskahs[' + index + '][artwork_date_in]'" x-model="row.artwork_date_in"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>

                                        <div class="lg:col-span-9">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Keterangan</label>
                                            <input type="text" :name="'naskahs[' + index + '][keterangan]'" x-model="row.keterangan"
                                                placeholder="Catatan tambahan..."
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <button type="button" @click="addRow()"
                                class="inline-flex items-center justify-center gap-1.5 w-full py-2.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-blue-400 hover:bg-blue-50/40 text-sm font-semibold text-slate-600 hover:text-blue-700 transition cursor-pointer">
                                <x-icon name="plus-circle" class="w-4 h-4" />
                                Tambah Baris Naskah Baru
                            </button>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between shrink-0">
                            <p class="text-xs text-slate-500">
                                Total: <span class="font-bold text-slate-800" x-text="rows.length"></span> naskah akan disimpan
                            </p>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="$refs.createNaskahDialog.close()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-sm font-medium cursor-pointer">
                                    <x-icon name="close" class="w-4 h-4" />
                                    Batal
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                                    <x-icon name="check" class="w-4 h-4" />
                                    Simpan Semua (<span x-text="rows.length"></span>)
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif

    </div>
@endsection