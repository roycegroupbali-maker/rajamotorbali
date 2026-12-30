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

        $unpaid = Invoice::whereNull('paid_at')->whereNull('cancelled_at');

        return view('admin.invoices', ['invoices' => $query->paginate(30)->withQueryString(), 'period' => $period, 'total' => $total,
            'unpaidCount' => (clone $unpaid)->count(), 'unpaidTotal' => $unpaid->sum('total')]);
    }

    public function export(Request $request)
    {
        $period = Period::from($request);
        $rows = $this->filtered($request, $period)->get()->map(fn ($i) => [
            $i->number, $i->date->format('d/m/Y'), (string) $i->customer, (string) $i->plate, $i->payment,
            (int) $i->total, $i->cancelled_at ? 'Batal' : 'Sah', $i->paid_at ? 'Lunas '.$i->paid_at->format('d/m/Y') : 'Belum lunas',
        ])->all();

        return Export::send("Nota {$period['label']}", ['Nomor', 'Tanggal', 'Pelanggan', 'Plat', 'Bayar', 'Total', 'Status', 'Pembayaran'], $rows);
    }

    private function filtered(Request $request, array $period)
    {
        [$column, $direction] = self::SORTS[$request->query('urut')] ?? self::SORTS['baru'];

        // Daftar belum lunas menampilkan semua periode supaya tagihan lama tidak terlewat.
        $query = $request->query('bayar') === 'belum'
            ? Invoice::whereNull('paid_at')->whereNull('cancelled_at')
            : Invoice::whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to']);

        return $query->orderBy($column, $direction);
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
            'customer' => 'nullable|required_if:status_bayar,belum|max:100',
            'status_bayar' => 'nullable|in:lunas,belum',
            'plate' => 'nullable|max:20',
            'mechanic' => 'nullable|max:100',
            'payment' => 'nullable|in:Tunai,Transfer,QRIS',
            'service_fee' => 'nullable|integer|min:0',
            'discount' => 'nullable|integer|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            ...array_fill_keys(['phone', 'address', 'car_model', 'chassis_no', 'engine_no', 'mileage', 'fuel', 'finish_at', 'complaint', 'work_order'], 'nullable|string|max:500'),
            'items.*.service' => 'nullable|integer|min:0',
            'items.*.kind' => 'nullable|in:jasa,part,lain',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.name' => 'required_without:items.*.product_id|nullable|max:150',
            'items.*.qty' => 'required|integer|min:1|max:100000',
            'items.*.price' => 'required_without:items.*.product_id|nullable|integer|min:0',
        ], ['customer.required_if' => 'Isi nama pelanggan untuk nota bayar nanti.']);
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
            'service_fee' => (int) ($data['service_fee'] ?? 0),
        ]);
        foreach (['phone', 'address', 'car_model', 'chassis_no', 'engine_no', 'mileage', 'fuel', 'finish_at', 'complaint', 'work_order'] as $column) {
            $invoice->$column = $data[$column] ?? null;
        }
        $invoice->save();
        $total = $invoice->service_fee;

        foreach ($data['items'] as $item) {
            $name = $item['name'] ?? null;
            $price = $item['price'] ?? null;
            $cost = 0;
            $code = null;
            $kind = $item['kind'] ?? 'jasa';
            $service = (int) ($item['service'] ?? 0);

            if (! empty($item['product_id'])) {
                $product = Product::withTrashed()->findOrFail($item['product_id']);
                abort_if($product->trashed() && ! $oldCosts->has($product->id), 422, 'Barang sudah dihapus.');
                $taken = Product::withTrashed()->whereKey($product->id)->where('stock', '>=', $item['qty'])->decrement('stock', $item['qty']);

                if (! $taken) {
                    throw ValidationException::withMessages(['items' => "Stok {$product->name} tidak cukup."]);
                }
                $name = $product->name;
                $code = $product->code;
                $kind = 'part';
                $price ??= $product->sell_price;
                $cost = $oldCosts->get($product->id, $product->buy_price);
            }

            $invoice->items()->create(['product_id' => $item['product_id'] ?? null, 'name' => $name, 'qty' => $item['qty'], 'price' => $price, 'cost' => $cost,
                'code' => $code, 'kind' => $kind, 'service' => $service]);
            $total += $price * $item['qty'] + $service;
        }

        $invoice->number ??= sprintf('RMB-%s-%04d', now()->format('Ymd'), $invoice->id);
        $invoice->discount = (int) ($data['discount'] ?? 0);
        if ($invoice->discount > $total) {
            throw ValidationException::withMessages(['discount' => 'Diskon melebihi total.']);
        }
        $invoice->tax_percent = (float) ($data['tax_percent'] ?? 0);
        $invoice->tax = (int) round(($total - $invoice->discount) * $invoice->tax_percent / 100);
        $total += $invoice->tax - $invoice->discount;
        $invoice->total = $total;
        $invoice->save();
        $invoice->paid_at = ($data['status_bayar'] ?? 'lunas') === 'belum' ? null : ($invoice->paid_at ?? today());
        $invoice->save();
        $this->recordCash($invoice);

        return $invoice;
    }

    // Uang hanya masuk pembukuan kalau nota sudah dibayar, pada tanggal bayarnya.
    private function recordCash(Invoice $invoice): void
    {
        if (! $invoice->paid_at) {
            CashEntry::where('invoice_id', $invoice->id)->delete();

            return;
        }
        CashEntry::updateOrCreate(['invoice_id' => $invoice->id], [
            'date' => $invoice->paid_at, 'type' => 'masuk', 'amount' => $invoice->total, 'description' => "Nota {$invoice->number}",
        ]);
    }

    public function pay(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['payment' => 'required|in:Tunai,Transfer,QRIS']);
        DB::transaction(function () use ($invoice, $data) {
            if (Invoice::whereKey($invoice->id)->whereNull('paid_at')->whereNull('cancelled_at')->update($data + ['paid_at' => today()])) {
                $this->recordCash($invoice->refresh());
            }
        });

        return back()->with('ok', 'Pembayaran dicatat. Nota lunas.');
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
