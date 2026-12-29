<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\Product;
use Illuminate\Http\Request;

class CashController extends Controller
{
    public function dashboard()
    {
        $today = CashEntry::whereDate('date', today())->get();

        return view('admin.dashboard', [
            'day' => \App\Support\Profit::between(today(), today()),
            'monthly' => \App\Support\Profit::between(now()->startOfMonth(), now()->endOfMonth()),
            'queue' => \App\Models\Booking::whereDate('date', '<=', today())->whereIn('status', ['menunggu', 'dicek', 'dikerjakan'])->count(),
            'income' => $today->where('type', 'masuk')->sum('amount'),
            'expense' => $today->where('type', 'keluar')->sum('amount'),
            'lowStock' => Product::whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->get(),
        ]);
    }

    public function index(Request $request)
    {
        return view('admin.cash', $this->report($request));
    }

    public function export(Request $request)
    {
        $r = $this->report($request);
        $rows = $r['entries']->map(fn ($e) => [$e->date->format('d/m/Y'), $e->description,
            $e->type === 'masuk' ? (int) $e->amount : 0, $e->type === 'keluar' ? (int) $e->amount : 0, (int) $e->balance])->all();
        $rows[] = ['', 'Total', (int) $r['income'], (int) $r['expense'], (int) $r['closing']];
        foreach (['Saldo awal' => 'opening'] as $label => $key) {
            $rows[] = ['', $label, '', '', (int) $r[$key]];
        }
        foreach (['Penjualan' => 'sales', 'Modal barang terjual' => 'cost', 'Laba kotor' => 'gross', 'Biaya operasional' => 'expense', 'Pendapatan lain' => 'other', 'Laba bersih' => 'net'] as $label => $key) {
            $rows[] = ['', $label, '', '', (int) $r['profit'][$key]];
        }

        return \App\Support\Export::send("Pembukuan {$r['period']['label']}", ['Tanggal', 'Keterangan', 'Masuk', 'Keluar', 'Saldo'], $rows);
    }

    private function report(Request $request): array
    {
        $period = \App\Support\Period::from($request);
        $signed = fn ($entry) => $entry->type === 'masuk' ? $entry->amount : -$entry->amount;
        $opening = CashEntry::whereDate('date', '<', $period['from'])->get()->sum($signed);
        $balance = $opening;
        $entries = CashEntry::whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])
            ->orderBy('date')->orderBy('id')->get()
            ->each(function ($entry) use (&$balance, $signed) {
                $entry->balance = $balance += $signed($entry);
            });
        $group = in_array($period['type'], ['tahun', 'semua']) ? 'm/y' : 'd/m';

        return [
            'period' => $period, 'entries' => $entries, 'opening' => $opening, 'closing' => $balance,
            'income' => $entries->where('type', 'masuk')->sum('amount'),
            'expense' => $entries->where('type', 'keluar')->sum('amount'),
            'profit' => \App\Support\Profit::between($period['from'], $period['to']),
            'daily' => $entries->groupBy(fn ($entry) => $entry->date->format($group))->map(fn ($day) => [
                'masuk' => $day->where('type', 'masuk')->sum('amount'),
                'keluar' => $day->where('type', 'keluar')->sum('amount'),
            ]),
        ];
    }

    public function store(Request $request)
    {
        CashEntry::create($request->validate([
            'date' => 'required|date',
            'type' => 'required|in:masuk,keluar',
            'category' => 'sometimes|in:operasional,stok,lain',
            'description' => 'required|max:200',
            'amount' => 'required|integer|min:1',
        ]));

        return back()->with('ok', 'Catatan disimpan.');
    }

    public function destroy(CashEntry $cash)
    {
        abort_if($cash->invoice_id, 403, 'Batalkan lewat halaman nota.');
        abort_if($cash->daily_row_id, 403, 'Hapus lewat menu Laporan Bulanan.');
        $cash->delete();

        return back()->with('ok', 'Catatan dihapus.');
    }
}
