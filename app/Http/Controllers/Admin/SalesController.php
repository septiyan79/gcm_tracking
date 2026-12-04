<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sales;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $query = Sales::withCount('orders');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $salesList = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.sales.index', compact('salesList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100', 'unique:sales,name'],
            'code'      => ['nullable', 'string', 'max:30'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Sales::create([
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.sales.index')
            ->with('success', 'Data Sales baru berhasil ditambahkan.');
    }

    public function update(Request $request, Sales $sales)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100', Rule::unique('sales', 'name')->ignore($sales->id)],
            'code'      => ['nullable', 'string', 'max:30'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'email'     => ['nullable', 'email', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $sales->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.sales.index')
            ->with('success', 'Data Sales berhasil diperbarui.');
    }

    public function destroy(Sales $sales)
    {
        if ($sales->orders()->exists()) {
            return back()->with('error', "Sales \"{$sales->name}\" tidak dapat dihapus karena masih terhubung dengan order. Silakan ubah statusnya menjadi Nonaktif jika sudah tidak aktif.");
        }

        $sales->delete();

        return redirect()->route('admin.sales.index')
            ->with('success', 'Data Sales berhasil dihapus.');
    }
}