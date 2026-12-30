<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('q');
        $products = Product::when($search, fn ($query) => $query->where(
            fn ($query) => $query->where('name', 'like', "%$search%")->orWhere('code', 'like', "%$search%")->orWhere('supplier', 'like', "%$search%")->orWhere('supplier_origin', 'like', "%$search%")
        ))->orderBy('name')->get();

        return view('admin.products', ['products' => $products, 'editing' => null]);
    }

    public function labels(Request $request)
    {
        $products = Product::when($request->query('id'), fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get();
        $copies = min(200, max(1, $request->integer('n', 1)));

        return view('admin.labels', compact('products', 'copies'));
    }

    public function export()
    {
        $rows = Product::orderBy('name')->get()->map(fn ($p) => [
            $p->code, $p->name, (int) $p->buy_price, (int) $p->sell_price, (int) $p->stock, (int) $p->min_stock,
            (int) ($p->stock * $p->buy_price), $p->stock <= $p->min_stock ? 'Perlu restock' : 'Aman', (string) $p->supplier, (string) $p->supplier_phone, (string) $p->supplier_origin,
        ])->all();

        return \App\Support\Export::send('Stok barang '.now()->format('d-m-Y'), ['Kode', 'Nama', 'Harga beli', 'Harga jual', 'Stok', 'Minimum', 'Nilai stok', 'Status', 'Reseller/Supplier', 'Telepon supplier', 'Asal barang'], $rows);
    }

    public function edit(Product $product)
    {
        return view('admin.products', ['products' => collect(), 'editing' => $product]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        // Kode kosong: buat otomatis. Kode ini yang menjadi barcode.
        if (empty($data['code'])) {
            do {
                $data['code'] = 'RMB'.random_int(100000, 999999);
            } while (Product::withTrashed()->where('code', $data['code'])->exists());
        }
        Product::create($data);

        return back()->with('ok', 'Barang ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('products.index')->with('ok', 'Barang disimpan.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('ok', 'Barang dihapus.');
    }

    public function restock(Request $request, Product $product)
    {
        $data = $request->validate(['qty' => 'required|integer|min:1|max:100000']);

        DB::transaction(function () use ($data, $product) {
            $product->increment('stock', $data['qty']);

            if ($product->buy_price > 0) {
                CashEntry::create([
                    'date' => today(), 'type' => 'keluar', 'category' => 'stok',
                    'description' => "Beli stok {$product->name} x{$data['qty']}",
                    'amount' => $product->buy_price * $data['qty'],
                ]);
            }
        });

        return back()->with('ok', 'Stok ditambah.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'code' => [$product ? 'required' : 'nullable', 'max:50', Rule::unique('products')->ignore($product)],
            'name' => 'required|max:150',
            'category' => ['sometimes', Rule::in(Product::CATEGORIES)],
            'buy_price' => 'required|integer|min:0',
            'sell_price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'min_stock' => 'required|integer|min:0',
            'supplier' => 'nullable|max:100',
            'supplier_phone' => 'nullable|max:30',
            'supplier_origin' => 'nullable|max:150',
        ]);
    }
}
