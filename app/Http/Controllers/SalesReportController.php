<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Support\Period;
use Illuminate\Http\Request;

class SalesReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $period = Period::from($request);
        [$from, $to] = [$period['from']->toDateString(), $period['to']->toDateString()];
        $q = trim((string) $request->query('q'));
        $category = (string) $request->query('kategori');

        $products = Product::withTrashed()->get();
        $items = InvoiceItem::whereIn('invoice_id', \App\Models\Invoice::whereNull('cancelled_at')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->select('id'))->get();
        $purchases = CashEntry::where('category', 'stok')->where('type', 'keluar')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();

        $rows = $products->map(function ($p) use ($items, $purchases) {
            $sold = $items->where('product_id', $p->id);
            // Pembelian dicatat saat "Tambah stok" dengan keterangan "Beli stok {nama} x{jumlah}".
            $bought = $purchases->filter(fn ($e) => preg_match('/^Beli stok '.preg_quote($p->name, '/').' x\d+$/u', $e->description));

            return [
                'name' => $p->name, 'code' => $p->code, 'category' => $p->category, 'stock' => $p->stock,
                'bought_qty' => $bought->sum(fn ($e) => (int) substr(strrchr($e->description, 'x'), 1)),
                'bought' => $bought->sum('amount'),
                'sold_qty' => $sold->sum('qty'),
                'sales' => $sold->sum(fn ($i) => $i->price * $i->qty),
                'profit' => $sold->sum(fn ($i) => ($i->price - $i->cost) * $i->qty),
            ];
        })->filter(fn ($r) => ($category === '' || $r['category'] === $category)
            && ($q === '' || mb_stripos($r['name'].' '.$r['code'], $q) !== false))->sortByDesc('sales')->values();

        return view('admin.sales', ['period' => $period, 'rows' => $rows, 'groups' => $rows->groupBy('category'), 'q' => $q, 'category' => $category]);
    }
}
