<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\Invoice;
use App\Models\Product;
use App\Support\Export;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    private const SORTS = ['baru' => ['id', 'desc'], 'lama' => ['id', 'asc'], 'besar' => ['total', 'desc'], 'kecil' => ['total', 'asc']];

    public function index(Request $request)
    {
        $period = Period::from($request);
        $query = $this->filtered($request, $period);
        $total = (clone $query)->whereNull('cancelled_at')->sum('total');

        return view('admin.invoices', ['invoices' => $query->paginate(30)->withQueryString(), 'period' => $period, 'total' => $total]);
    }

    public function export(Request $request)
    {
        $period = Period::from($request);
        $rows = $this->filtered($request, $period)->get()->map(fn ($i) => [
            $i->number, $i->date->format('d/m/Y'), (string) $i->customer, (string) $i->plate, $i->payment,
            (int) $i->total, $i->cancelled_at ? 'Batal' : 'Sah',
        ])->all();

        return Export::send("Nota {$period['label']}", ['Nomor', 'Tanggal', 'Pelanggan', 'Plat', 'Bayar', 'Total', 'Status'], $rows);
    }

    private function filtered(Request $request, array $period)
    {
        [$column, $direction] = self::SORTS[$request->query('urut')] ?? self::SORTS['baru'];

        return Invoice::whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->orderBy($column, $direction);
    }

    public function create()
    {
        return view('admin.invoice-create', ['products' => Product::orderBy('name')->get(), 'invoice' => null]);
    }

    public function edit(Invoice $invoice)
    {
        abort_if($invoice->cancelled_at, 403, 'Nota yang dibatalkan tidak bisa diubah.');
        $used = $invoice->items()->pluck('product_id')->filter();
        $products = Product::withTrashed()->where(fn ($q) => $q->whereNull('deleted_at')->orWhereIn('id', $used))->orderBy('name')->get();

        return view('admin.invoice-create', ['products' => $products, 'invoice' => $invoice->load('items')]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $invoice = DB::transaction(fn () => $this->save(new Invoice(['date' => today()]), $data));

        return redirect()->route('invoices.show', $invoice)->with('ok', 'Nota tersimpan.');
    }

    public function update(Request $request, Invoice $invoice)
    {
        abort_if($invoice->cancelled_at, 403);
        $this->verify($request);
        $data = $this->validated($request);
        DB::transaction(fn () => $this->save($invoice, $data));

        return redirect()->route('invoices.show', $invoice)->with('ok', 'Nota diperbarui.');
    }

    public function destroy(Request $request, Invoice $invoice)
    {
        $this->verify($request);
        DB::transaction(function () use ($invoice) {
            if (! $invoice->cancelled_at) {
                $this->returnStock($invoice);
            }
            CashEntry::where('invoice_id', $invoice->id)->delete();
            $invoice->delete();
        });

        return redirect()->route('invoices.index')->with('ok', "Nota {$invoice->number} dihapus.");
    }

    private function verify(Request $request): void
    {
        $request->validate(['password' => 'required|current_password'], ['password.*' => 'Password salah atau belum diisi.']);
    }

    private function returnStock(Invoice $invoice): void
    {
        foreach ($invoice->items()->whereNotNull('product_id')->get() as $item) {
            Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->qty);
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer' => 'nullable|max:100',
            'plate' => 'nullable|max:20',
            'mechanic' => 'nullable|max:100',
            'payment' => 'nullable|in:Tunai,Transfer,QRIS',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.name' => 'required_without:items.*.product_id|nullable|max:150',
            'items.*.qty' => 'required|integer|min:1|max:100000',
            'items.*.price' => 'required_without:items.*.product_id|nullable|integer|min:0',
        ]);
    }

    // Dipakai untuk nota baru dan ubah nota: stok lama dikembalikan dulu, lalu dihitung ulang.
    private function save(Invoice $invoice, array $data): Invoice
    {
        $oldCosts = collect();
        if ($invoice->exists) {
            $oldCosts = $invoice->items()->whereNotNull('product_id')->pluck('cost', 'product_id');
            $this->returnStock($invoice);
            $invoice->items()->delete();
        }
        $invoice->fill([
            'customer' => $data['customer'] ?? null,
            'plate' => $data['plate'] ?? null,
            'mechanic' => $data['mechanic'] ?? null,
            'payment' => $data['payment'] ?? 'Tunai',
        ])->save();
        $total = 0;

        foreach ($data['items'] as $item) {
            $name = $item['name'] ?? null;
            $price = $item['price'] ?? null;
            $cost = 0;

            if (! empty($item['product_id'])) {
                $product = Product::withTrashed()->findOrFail($item['product_id']);
                abort_if($product->trashed() && ! $oldCosts->has($product->id), 422, 'Barang sudah dihapus.');
                $taken = Product::withTrashed()->whereKey($product->id)->where('stock', '>=', $item['qty'])->decrement('stock', $item['qty']);

                if (! $taken) {
                    throw ValidationException::withMessages(['items' => "Stok {$product->name} tidak cukup."]);
                }
                $name = $product->name;
                $price ??= $product->sell_price;
                $cost = $oldCosts->get($product->id, $product->buy_price);
            }

            $invoice->items()->create(['product_id' => $item['product_id'] ?? null, 'name' => $name, 'qty' => $item['qty'], 'price' => $price, 'cost' => $cost]);
            $total += $price * $item['qty'];
        }

        $invoice->number ??= sprintf('RMB-%s-%04d', now()->format('Ymd'), $invoice->id);
        $invoice->total = $total;
        $invoice->save();
        CashEntry::updateOrCreate(['invoice_id' => $invoice->id], [
            'date' => $invoice->date, 'type' => 'masuk', 'amount' => $total, 'description' => "Nota {$invoice->number}",
        ]);

        return $invoice;
    }

    public function show(Invoice $invoice)
    {
        return view('admin.invoice-show', ['invoice' => $invoice->load('items')]);
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        $this->verify($request);
        DB::transaction(function () use ($invoice) {
            // Hanya sekali, supaya stok tidak kembali dua kali.
            if (! Invoice::whereKey($invoice->id)->whereNull('cancelled_at')->update(['cancelled_at' => now()])) {
                return;
            }
            $this->returnStock($invoice);
            CashEntry::where('invoice_id', $invoice->id)->delete();
        });

        return back()->with('ok', 'Nota dibatalkan, stok dikembalikan.');
    }
}
