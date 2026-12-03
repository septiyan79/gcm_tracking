@extends('layouts.app')

@section('title', 'Tambah Order Baru - GCM Tracking')
@section('header', 'Pendaftaran Order Baru (Section 1: Order Info)')

@section('content')
<div class="max-w-3xl bg-white rounded-xl border border-slate-200 shadow-sm p-6">

    @if ($errors->any())
        <div class="mb-5 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('orders.store') }}" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. Order (SPK)</label>
                <input type="text" name="no_order" value="{{ old('no_order') }}" placeholder="Contoh: 185340"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status Order <span class="text-red-500">*</span></label>
                <select name="status_order" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    <option value="NEW" @selected(old('status_order') === 'NEW')>NEW (Desain Baru)</option>
                    <option value="CHANGE" @selected(old('status_order') === 'CHANGE')>CHANGE (Revisi / Ganti)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Article / Produk <span class="text-red-500">*</span></label>
            <input type="text" name="article_name" value="{{ old('article_name') }}" required
                placeholder="Contoh: 80000243-10 Tolak Angin Madu"
                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Customer <span class="text-red-500">*</span></label>
                <select name="customer_id" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Customer --</option>
                    @foreach ($customers as $cust)
                        <option value="{{ $cust->id }}" @selected((string) old('customer_id') === (string) $cust->id)>
                            {{ $cust->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Sales PIC</label>
                <select name="sales_id" class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Sales --</option>
                    @foreach ($salesUsers as $sales)
                        <option value="{{ $sales->id }}" @selected((string) old('sales_id', auth()->id()) === (string) $sales->id)>
                            {{ $sales->name }} ({{ $sales->department ?? 'Staff' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Approval (ACC)</label>
                <select name="acc_type" class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih ACC --</option>
                    <option value="SLS" @selected(old('acc_type') === 'SLS')>SLS (Sales)</option>
                    <option value="CUST" @selected(old('acc_type') === 'CUST')>CUST (Customer)</option>
                    <option value="GRV" @selected(old('acc_type') === 'GRV')>GRV (Gravure)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Target Tanggal Printing</label>
                <input type="date" name="target_printing_date" value="{{ old('target_printing_date') }}"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan (KET)</label>
            <textarea name="notes" rows="3" placeholder="Misal: JOIN MDG 27651"
                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500">{{ old('notes') }}</textarea>
        </div>

        <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
            <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                Simpan Order Baru
            </button>
        </div>
    </form>

</div>
@endsection