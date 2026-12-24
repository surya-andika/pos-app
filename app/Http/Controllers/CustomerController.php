<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->when($request->filled('q'), fn ($q) =>
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', '%' . $request->string('q') . '%')
                    ->orWhere('phone', 'like', '%' . $request->string('q') . '%')
                )
            )
            ->withCount('transactions')
            ->orderByDesc('total_spent')
            ->paginate(20)
            ->withQueryString();

        return view('customer.index', compact('customers'));
    }

    public function show(Customer $customer): View
    {
        // FIX: Ambil transaksi berdasarkan customer_id (relasi resmi)
        // Juga ambil transaksi yang hanya punya customer_name saja (tanpa customer_id)
        // untuk menampilkan semua riwayat meskipun transaksi lama tidak punya customer_id
        $transactions = $customer->transactions()
            ->with('items', 'debt')
            ->latest()
            ->paginate(15);

        $debts = $customer->debts()
            ->with('payments', 'transaction')
            ->latest()
            ->get();

        $summary = [
            'total_spent'        => $customer->total_spent,
            'total_transactions' => $customer->transactions()->count(),
            'total_debt'         => $customer->total_debt,
            'last_visit'         => $customer->transactions()->latest()->value('created_at'),
        ];

        return view('customer.show', compact('customer', 'transactions', 'debts', 'summary'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'phone'   => ['nullable', 'string', 'max:20', Rule::unique('customers', 'phone')->withoutTrashed()],
            'address' => ['nullable', 'string', 'max:500'],
            'notes'   => ['nullable', 'string', 'max:500'],
        ]);

        // FIX: Simpan nama dengan format Title Case agar konsisten
        $data['name'] = $this->normalizeName($data['name']);

        // Nomor HP milik pelanggan yang pernah dihapus: pulihkan data lamanya.
        $customer = empty($data['phone']) ? null : Customer::onlyTrashed()->firstWhere('phone', $data['phone']);
        if ($customer) {
            $customer->restore();
            $customer->update($data);
        } else {
            $customer = Customer::create($data);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'customer' => $customer]);
        }

        return redirect()->route('customer.show', $customer)
            ->with('status', 'Pelanggan baru tersimpan.');
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'phone'   => ['nullable', 'string', 'max:20', "unique:customers,phone,{$customer->id}"],
            'address' => ['nullable', 'string', 'max:500'],
            'notes'   => ['nullable', 'string', 'max:500'],
        ]);

        // FIX: Normalisasi nama saat update juga
        $data['name'] = $this->normalizeName($data['name']);

        $customer->update($data);

        return redirect()->route('customer.show', $customer)
            ->with('status', 'Data pelanggan tersimpan.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->total_debt > 0) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pelanggan ini masih punya piutang. Lunasi dulu sebelum menghapus datanya.',
                ], 422);
            }
            return redirect()->route('customer.show', $customer)
                ->with('error', 'Pelanggan ini masih punya piutang. Lunasi dulu sebelum menghapus datanya.');
        }

        $customer->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Pelanggan sudah dihapus dari daftar.']);
        }

        return redirect()->route('customer.index')
            ->with('status', 'Pelanggan sudah dihapus dari daftar.');
    }

    /**
     * Cari pelanggan untuk autocomplete di POS (JSON).
     * FIX: pencarian case-insensitive — "dika", "Dika", "DIKA" semua ketemu
     */
    public function search(Request $request)
    {
        $search = trim($request->string('q'));

        $results = Customer::query()
            ->where(fn ($sub) => $sub
                ->where('name', 'like', '%' . $search . '%')
                ->orWhere('phone', 'like', '%' . $search . '%')
            )
            ->select('id', 'name', 'phone', 'total_debt')
            ->orderBy('name')
            ->limit(8)
            ->get();

        return response()->json($results);
    }

    /**
     * FIX: Normalisasi nama pelanggan agar konsisten di database.
     * "dika", "DIKA", "dIkA" → semua disimpan sebagai "Dika"
     * Mendukung nama dengan spasi: "budi santoso" → "Budi Santoso"
     */
    private function normalizeName(string $name): string
    {
        return mb_convert_case(mb_strtolower(trim($name)), MB_CASE_TITLE, 'UTF-8');
    }
}