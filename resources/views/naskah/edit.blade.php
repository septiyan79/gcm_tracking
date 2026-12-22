@extends('layouts.app')

@section('title', 'Detail Naskah - ' . $naskah->article_name)
@section('header', 'Detail & Kontrol Perputaran Naskah')

@section('content')
    @php
        $rawRevisions = old('revisions');
        if ($rawRevisions !== null) {
            $initialRevisions = collect(array_values($rawRevisions))->map(fn($r, $i) => [
                '_key' => 'old-' . $i . '-' . uniqid(),
                'date_in' => $r['date_in'] ?? '',
                'date_out' => $r['date_out'] ?? '',
                'remark' => $r['remark'] ?? '',
            ])->values()->all();
        } else {
            $initialRevisions = $naskah->revisions->map(fn($r) => [
                '_key' => 'db-' . $r->id,
                'date_in' => $r->date_in?->format('Y-m-d') ?? '',
                'date_out' => $r->date_out?->format('Y-m-d') ?? '',
                'remark' => $r->remark ?? '',
            ])->values()->all();
        }

        $statusBadge = match ($naskah->current_status) {
            'SELESAI BP' => 'bg-emerald-100 text-emerald-700',
            'BP - CROMALIN' => 'bg-violet-100 text-violet-700',
            'PROSES ARTWORK' => 'bg-sky-100 text-sky-700',
            'CANCELLED' => 'bg-rose-100 text-rose-700',
            default => 'bg-slate-100 text-slate-700',
        };
    @endphp

    <div class="space-y-6">

        <!-- Tombol Kembali & Hapus (di luar form update) -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('naskah.index') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 shadow-xs transition">
                <x-icon name="back" class="w-4 h-4" />
                <span>Kembali ke Daftar Naskah</span>
            </a>

            @if (!$isInGcm && $user->canEditSection('NASKAH_INFO'))
                <form method="POST" action="{{ route('naskah.destroy', $naskah) }}"
                    onsubmit="return confirm('Yakin ingin menghapus naskah ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-xs font-semibold text-red-600 transition cursor-pointer">
                        <x-icon name="trash" class="w-3.5 h-3.5" />
                        <span>Hapus Naskah</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Ringkasan Naskah -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                        Job AW: {{ $naskah->no_job_aw ?? '-' }}
                    </span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700">
                        {{ $naskah->status_order }}
                    </span>
                    @if ($naskah->proses_type)
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-amber-50 text-amber-700">
                            {{ $naskah->proses_type }}
                        </span>
                    @endif
                </div>
                <h2 class="text-xl font-bold text-slate-800 mt-1.5">{{ $naskah->article_name }}</h2>
                <p class="text-sm text-slate-500">
                    Customer: <span class="font-medium text-slate-700">{{ $naskah->customer->name ?? '-' }}</span>
                    &bull;
                    Sales: <span class="font-medium text-slate-700">{{ $naskah->sales->name ?? '-' }}</span>
                </p>
            </div>

            <div class="text-left lg:text-right">
                <p class="text-xs text-slate-400 uppercase font-semibold">Status Naskah</p>
                <span class="inline-flex mt-1 px-3 py-1 rounded-full text-sm font-bold {{ $statusBadge }}">
                    {{ $naskah->current_status }}
                </span>
                @if ($naskah->current_status === 'PROSES ARTWORK' && $naskah->revision_count > 0)
                    <p class="text-xs text-sky-700 font-semibold mt-1">Koreksi ke-{{ $naskah->revision_count }}</p>
                @endif
            </div>
        </div>

        <!-- Banner Integrasi GCM -->
        @if ($isInGcm)
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-sm text-emerald-800">
                    <strong>Sudah masuk proses GCM Tracking</strong>
                    <span class="text-emerald-700">
                        ({{ $naskah->transferred_to_gcm_at?->format('d M Y H:i') ?? 'Terhubung' }}).
                        Perubahan kolom <strong>C–I</strong> &amp; <strong>Black Print</strong> saling tersinkronisasi 2 arah, dan naskah tidak dapat dihapus atau dibatalkan.
                    </span>
                </div>
                <a href="{{ route('orders.edit', $naskah->order) }}"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">
                    <span>Buka Order GCM</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>
        @else
            <div class="p-4 rounded-xl bg-sky-50 border border-sky-200 text-sm text-sky-800">
                <strong>Info Auto-Handoff:</strong> Saat <strong>BP Date Out</strong> diisi pada Section 3 dan disimpan (selama status tidak Cancelled), job ini otomatis diteruskan ke <strong>GCM Tracking</strong> beserta kolom C–I dan tanggal Black Print.
            </div>
        @endif

        @if (!$hasAnyEditPermission)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                Anda berada dalam <strong>Mode Baca Saja (Read-Only)</strong>. Hubungi Administrator jika memerlukan izin edit.
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('naskah.update', $naskah) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- SECTION 1: NASKAH_INFO -->
            @if ($user->canViewSection('NASKAH_INFO'))
                @php $canEditInfo = $user->canEditSection('NASKAH_INFO'); @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="font-bold text-slate-800 text-sm">Naskah Section 1: Data Naskah & Spesifikasi Awal (Kolom B–K)</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $canEditInfo ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $canEditInfo ? 'Dapat Diedit' : 'Terkunci (Read-Only)' }}
                        </span>
                    </div>
                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">No. Job AW (Kolom B)</label>
                            <input type="text" name="no_job_aw" value="{{ old('no_job_aw', $naskah->no_job_aw) }}"
                                @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Article (Kolom C)</label>
                            <input type="text" name="article_name" value="{{ old('article_name', $naskah->article_name) }}"
                                @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Customer (Kolom D)</label>
                            <select name="customer_id" @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                @foreach ($customers as $cust)
                                    <option value="{{ $cust->id }}" @selected((string) old('customer_id', $naskah->customer_id) === (string) $cust->id)>
                                        {{ $cust->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Sales PIC (Kolom E)</label>
                            <select name="sales_id" @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Pilih Sales --</option>
                                @foreach ($salesList as $sales)
                                    <option value="{{ $sales->id }}" @selected((string) old('sales_id', $naskah->sales_id) === (string) $sales->id)>
                                        {{ $sales->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">No. MDG (Kolom F)</label>
                            <input type="text" name="no_mdg" value="{{ old('no_mdg', $naskah->no_mdg) }}"
                                @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Color Proses (Kolom G)</label>
                            <input type="number" min="0" name="color_proses" value="{{ old('color_proses', $naskah->color_proses) }}"
                                @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Total Color (Kolom H)</label>
                            <input type="number" min="0" name="total_color" value="{{ old('total_color', $naskah->total_color) }}"
                                @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Order N/C (Kolom I)</label>
                            <select name="status_order" @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="NEW" @selected(old('status_order', $naskah->status_order) === 'NEW')>NEW</option>
                                <option value="CHANGE" @selected(old('status_order', $naskah->status_order) === 'CHANGE')>CHANGE</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Proses BM/BC (Kolom J)</label>
                            <select name="proses_type" @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Pilih --</option>
                                <option value="BC" @selected(old('proses_type', $naskah->proses_type) === 'BC')>BC</option>
                                <option value="BM" @selected(old('proses_type', $naskah->proses_type) === 'BM')>BM</option>
                                <option value="BN" @selected(old('proses_type', $naskah->proses_type) === 'BN')>BN</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Refrensi MDG (Kolom K)</label>
                            <input type="text" name="referensi_mdg" value="{{ old('referensi_mdg', $naskah->referensi_mdg) }}"
                                @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>

                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 text-sm {{ $isInGcm || !$canEditInfo ? 'text-slate-400 cursor-not-allowed' : 'text-rose-700 cursor-pointer' }}">
                                <input type="checkbox" name="is_cancelled" value="1"
                                    @checked(old('is_cancelled', $naskah->is_cancelled))
                                    @disabled(!$canEditInfo || $isInGcm)
                                    class="w-4 h-4 rounded text-rose-600 border-slate-300">
                                <span>
                                    Cancel Job Naskah
                                    @if ($isInGcm)
                                        (Terkunci — sudah di GCM)
                                    @endif
                                </span>
                            </label>
                        </div>

                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Keterangan (Kolom AE)</label>
                            <textarea name="keterangan" rows="2" @disabled(!$canEditInfo)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">{{ old('keterangan', $naskah->keterangan) }}</textarea>
                        </div>
                    </div>
                </div>
            @endif

            <!-- SECTION 2: NASKAH_ARTWORK & KOREKSI UNLIMITED -->
            @if ($user->canViewSection('NASKAH_ARTWORK'))
                @php $canEditArtwork = $user->canEditSection('NASKAH_ARTWORK'); @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden"
                    x-data="{
                        revisions: @js($initialRevisions),
                        addRevision() {
                            this.revisions.push({
                                _key: 'rev-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                                date_in: '',
                                date_out: '',
                                remark: '',
                            });
                        },
                        removeRevision(idx) {
                            this.revisions.splice(idx, 1);
                        },
                        calcDays(dateIn, dateOut) {
                            if (!dateIn || !dateOut) return '-';
                            const d1 = new Date(dateIn + 'T00:00:00');
                            const d2 = new Date(dateOut + 'T00:00:00');
                            const diff = Math.round((d2 - d1) / 86400000);
                            return isNaN(diff) ? '-' : diff + ' hari';
                        }
                    }">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm">Naskah Section 2: Proses Artwork & Koreksi Dinamis (K1..Kn)</h3>
                            <p class="text-[11px] text-slate-500">Seluruh putaran koreksi berada dalam satu status utama <strong>PROSES ARTWORK</strong> tanpa batas jumlah revisi.</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $canEditArtwork ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $canEditArtwork ? 'Dapat Diedit' : 'Terkunci (Read-Only)' }}
                        </span>
                    </div>

                    <div class="p-5 space-y-5">
                        <!-- Artwork Awal (Kolom L-N) -->
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Artwork Date In (Kolom L)</label>
                                <input type="date" name="artwork_date_in"
                                    value="{{ old('artwork_date_in', $naskah->artwork_date_in?->format('Y-m-d')) }}"
                                    @disabled(!$canEditArtwork)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Artwork Date Out (Kolom M)</label>
                                <input type="date" name="artwork_date_out"
                                    value="{{ old('artwork_date_out', $naskah->artwork_date_out?->format('Y-m-d')) }}"
                                    @disabled(!$canEditArtwork)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Durasi Artwork</label>
                                <div class="px-3 py-2 text-sm font-semibold rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                    {{ $naskah->artwork_duration_days !== null ? $naskah->artwork_duration_days . ' hari' : '-' }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Remark Artwork (Kolom N)</label>
                                <input type="text" name="artwork_remark"
                                    value="{{ old('artwork_remark', $naskah->artwork_remark) }}"
                                    placeholder="DESAIN, TEKS, dll." @disabled(!$canEditArtwork)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                        </div>

                        <!-- Daftar Koreksi Dinamis Unlimited (K1..Kn) -->
                        <div class="border-t border-slate-200 pt-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                    Riwayat Koreksi (<span x-text="revisions.length"></span> putaran)
                                </p>
                                @if ($canEditArtwork)
                                    <button type="button" @click="addRevision()"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-700 text-xs font-semibold transition cursor-pointer">
                                        <x-icon name="plus-circle" class="w-3.5 h-3.5" />
                                        <span>Tambah Koreksi (K<span x-text="revisions.length + 1"></span>)</span>
                                    </button>
                                @endif
                            </div>

                            <template x-if="revisions.length === 0">
                                <div class="p-4 rounded-lg border border-dashed border-slate-300 text-center text-xs text-slate-400">
                                    Belum ada putaran koreksi.
                                </div>
                            </template>

                            <template x-for="(rev, idx) in revisions" :key="rev._key">
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                    <div class="md:col-span-1 flex items-center pb-2">
                                        <span class="px-2 py-1 rounded-md bg-sky-100 text-sky-800 text-xs font-bold"
                                            x-text="'K' + (idx + 1)"></span>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">IN K<span x-text="idx + 1"></span></label>
                                        <input type="date" :name="'revisions[' + idx + '][date_in]'" x-model="rev.date_in"
                                            @disabled(!$canEditArtwork)
                                            class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 disabled:bg-slate-100">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">OUT K<span x-text="idx + 1"></span></label>
                                        <input type="date" :name="'revisions[' + idx + '][date_out]'" x-model="rev.date_out"
                                            @disabled(!$canEditArtwork)
                                            class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 disabled:bg-slate-100">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Durasi</label>
                                        <div class="px-2.5 py-1.5 text-xs font-semibold rounded-lg bg-white border border-slate-200 text-slate-600 text-center"
                                            x-text="calcDays(rev.date_in, rev.date_out)"></div>
                                    </div>
                                    <div class="md:col-span-4">
                                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Remark Revisi</label>
                                        <input type="text" :name="'revisions[' + idx + '][remark]'" x-model="rev.remark"
                                            placeholder="Catatan koreksi..." @disabled(!$canEditArtwork)
                                            class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 disabled:bg-slate-100">
                                    </div>
                                    <div class="md:col-span-1 flex justify-end">
                                        @if ($canEditArtwork)
                                            <button type="button" @click="removeRevision(idx)" title="Hapus koreksi"
                                                class="p-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition cursor-pointer">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </template>

                            <div class="pt-2">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Remark Umum Koreksi (Kolom Y)</label>
                                <input type="text" name="koreksi_remark"
                                    value="{{ old('koreksi_remark', $naskah->koreksi_remark) }}"
                                    placeholder="Misal: PENDING SLS / CLOSED" @disabled(!$canEditArtwork)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- SECTION 3: NASKAH_BP (TRIGGER AUTO-HANDOFF GCM) -->
            @if ($user->canViewSection('NASKAH_BP'))
                @php $canEditBp = $user->canEditSection('NASKAH_BP'); @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm">Naskah Section 3: Black Print / Cromalin (Kolom Z–AB)</h3>
                            <p class="text-[11px] text-slate-500">
                                Mengisi <strong>BP Date Out</strong> otomatis membuat Order di GCM Tracking &amp; menyalin tanggal BP ke sana. (Proses Tool Link dikerjakan di GCM.)
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $canEditBp ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $canEditBp ? 'Dapat Diedit' : 'Terkunci (Read-Only)' }}
                        </span>
                    </div>
                    <div class="p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">BP Date In (Kolom Z)</label>
                            <input type="date" name="bp_date_in"
                                value="{{ old('bp_date_in', $naskah->bp_date_in?->format('Y-m-d')) }}"
                                @disabled(!$canEditBp)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-emerald-700 mb-1">
                                BP Date Out (Kolom AA) — Trigger GCM
                            </label>
                            <input type="date" name="bp_date_out"
                                value="{{ old('bp_date_out', $naskah->bp_date_out?->format('Y-m-d')) }}"
                                @disabled(!$canEditBp)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-emerald-300 focus:ring-2 focus:ring-emerald-500 disabled:bg-slate-100 disabled:border-slate-300">
                            @if ($isInGcm)
                                <p class="text-[11px] text-emerald-700 mt-1">Tidak dapat dikosongkan (sudah di GCM).</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Durasi BP</label>
                            <div class="px-3 py-2 text-sm font-semibold rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                {{ $naskah->bp_duration_days !== null ? $naskah->bp_duration_days . ' hari' : '-' }}
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Remark BP (Kolom AB)</label>
                            <input type="text" name="bp_remark"
                                value="{{ old('bp_remark', $naskah->bp_remark) }}"
                                placeholder="BP, BP & EPSON, dll." @disabled(!$canEditBp)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                        </div>
                    </div>
                </div>
            @endif

            @if ($hasAnyEditPermission)
                <div class="sticky bottom-4 bg-white/95 backdrop-blur border border-slate-200 rounded-xl p-4 shadow-lg flex items-center justify-between">
                    <p class="text-xs text-slate-500">
                        Hanya section dengan status <strong>Dapat Diedit</strong> yang akan diproses saat menyimpan.
                    </p>
                    <div class="flex gap-3">
                        <a href="{{ route('naskah.index') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                            <x-icon name="close" class="w-4 h-4" />
                            Batal
                        </a>
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 px-6 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                            <x-icon name="check" class="w-4 h-4" />
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            @endif
        </form>

    </div>
@endsection