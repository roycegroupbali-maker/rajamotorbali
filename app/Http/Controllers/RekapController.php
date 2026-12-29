<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\DailyRow;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Payroll;
use App\Models\Product;
use App\Support\Export;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RekapController extends Controller
{
    public const SALES = ['jasa' => 'Jasa', 'part' => 'Part', 'oli' => 'Oli', 'ban' => 'Ban', 'aki' => 'Aki'];

    public const SPEND = ['jasa' => 'Jasa', 'part' => 'Part', 'bank' => 'Bank'];

    // Persentase masuk uang bank, sama dengan rumus di Excel.
    public const RATES = ['part' => 25, 'oli' => 20, 'ban' => 10, 'aki' => 15];

    public const NOTES = ['dapur' => 'Uang dapur', 'keluarga' => 'Pengeluaran keluarga', 'nabung' => 'Nabung', 'supplier' => 'Pengeluaran part (supplier)'];

    public function daily(Request $request)
    {
        $date = Carbon::hasFormat((string) $request->query('tanggal'), 'Y-m-d') ? Carbon::parse($request->query('tanggal')) : today();
        $rows = DailyRow::whereDate('date', $date)->orderBy('id')->get();
        $sales = $rows->where('section', 'toko')->concat($this->invoiceRows($date, $date));

        return view('admin.rekap-harian', [
            'date' => $date, 'sales' => $sales, 'spend' => $rows->where('section', 'keluar'),
            'workshop' => $rows->where('section', 'bengkel'), 'cut' => $rows->where('section', 'potong'),
            'sum' => $this->summary($sales, $rows),
        ]);
    }

    public function monthly(Request $request)
    {
        return view('admin.rekap-bulanan', $this->month($request));
    }

    public function export(Request $request)
    {
        $d = $this->month($request);
        $rows = [];
        foreach ($d['days'] as $day => $s) {
            $rows[] = array_merge([$day], array_values($s['sales']), array_values($s['spend']), [$s['bank']]);
        }
        $rows[] = array_merge(['JUMLAH'], array_values($d['total']['sales']), array_values($d['total']['spend']), [$d['total']['bank']]);
        $header = array_merge(['Tanggal'], array_values(self::SALES), array_map(fn ($x) => "Keluar $x", array_values(self::SPEND)), ['Uang bank']);

        return Export::send("Laporan bulanan {$d['month']}", $header, $rows);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'section' => 'required|in:toko,keluar,bengkel,potong,'.implode(',', array_keys(self::NOTES)),
            'name' => 'required|max:150', 'shop' => 'nullable|max:100', 'qty' => 'nullable|integer|min:1',
        ] + array_fill_keys(['jasa', 'part', 'oli', 'ban', 'aki', 'bank', 'amount'], 'nullable|integer|min:0'));
        foreach (['jasa', 'part', 'oli', 'ban', 'aki', 'bank', 'amount'] as $column) {
            $data[$column] = (int) ($data[$column] ?? 0);
        }
        if (! array_sum(array_intersect_key($data, array_flip(['jasa', 'part', 'oli', 'ban', 'aki', 'bank', 'amount'])))) {
            return back()->withErrors('Isi nominalnya dulu.')->withInput();
        }

        DB::transaction(function () use ($data) {
            $row = DailyRow::create($data);
            $base = ['date' => $row->date, 'daily_row_id' => $row->id];
            if ($row->section === 'toko') {
                CashEntry::create($base + ['type' => 'masuk', 'category' => 'operasional', 'description' => "Penjualan toko: {$row->name}",
                    'amount' => $row->jasa + $row->part + $row->oli + $row->ban + $row->aki]);
            }
            if ($row->section === 'keluar') {
                // Part = belanja stok, Bank = ambilan pribadi/tabungan: keduanya tidak mengurangi laba sebagai biaya.
                foreach (['jasa' => 'operasional', 'part' => 'stok', 'bank' => 'lain'] as $column => $category) {
                    if ($row->$column) {
                        CashEntry::create($base + ['type' => 'keluar', 'category' => $category, 'description' => "{$row->name} ({$column})", 'amount' => $row->$column]);
                    }
                }
            }
        });

        return back()->with('ok', 'Baris disimpan.');
    }

    public function destroy(DailyRow $row)
    {
        DB::transaction(function () use ($row) {
            CashEntry::where('daily_row_id', $row->id)->delete();
            $row->delete();
        });

        return back()->with('ok', 'Baris dihapus.');
    }

    /** Nota yang tidak dibatalkan ikut tampil otomatis, jadi tidak perlu diketik ulang. */
    private function invoiceRows(Carbon $from, Carbon $to)
    {
        $invoices = Invoice::with('items')->whereNull('cancelled_at')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();
        $categories = Product::pluck('category', 'id');
        $row = fn ($invoice, $name, $qty, $column, $value) => (object) (array_merge(array_fill_keys(array_keys(self::SALES), 0),
            [$column => (int) $value, 'name' => $name, 'qty' => $qty, 'date' => $invoice->date, 'section' => 'toko', 'id' => null, 'number' => $invoice->number]));
        $rows = collect();
        foreach ($invoices as $invoice) {
            foreach ($invoice->items as $item) {
                $column = $item->product_id ? match ($categories[$item->product_id] ?? '') {
                    'Oli' => 'oli', 'Ban' => 'ban', 'Aki' => 'aki', default => 'part',
                } : (($item->kind ?? 'jasa') === 'jasa' ? 'jasa' : 'part');
                $rows->push($row($invoice, $item->name, $item->qty, $column, $item->price * $item->qty));
                if ($item->service) {
                    $rows->push($row($invoice, "Jasa pasang {$item->name}", null, 'jasa', $item->service));
                }
            }
            if ($invoice->service_fee) {
                $rows->push($row($invoice, 'Jasa service', null, 'jasa', $invoice->service_fee));
            }
            if ($invoice->discount) {
                $rows->push($row($invoice, 'Diskon', null, 'jasa', -$invoice->discount));
            }
        }

        return $rows;
    }

    private function summary($sales, $rows): array
    {
        $in = [];
        foreach (self::SALES as $column => $label) {
            $in[$column] = (int) $sales->sum($column);
        }
        $out = [];
        foreach (self::SPEND as $column => $label) {
            $out[$column] = (int) $rows->where('section', 'keluar')->sum($column);
        }
        $share = [];
        foreach (self::RATES as $column => $rate) {
            $share[$column] = (int) round($in[$column] * $rate / 100);
        }

        return ['sales' => $in, 'spend' => $out, 'share' => $share,
            'cut' => (int) $rows->where('section', 'potong')->sum('jasa'), 'bank' => array_sum($share) - $out['bank']];
    }

    private function month(Request $request): array
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
        $from = Carbon::parse("$month-01");
        $to = $from->copy()->endOfMonth();
        $rows = DailyRow::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->orderBy('date')->orderBy('id')->get();
        $sales = $rows->where('section', 'toko')->concat($this->invoiceRows($from, $to));
        $days = [];
        for ($d = $from->copy(); $d <= $to; $d->addDay()) {
            $same = fn ($r) => $r->date->isSameDay($d);
            $days[$d->format('d/m/Y')] = $this->summary($sales->filter($same), $rows->filter($same)) + ['iso' => $d->toDateString()];
        }
        $names = Employee::pluck('name', 'id');

        return [
            'month' => $month, 'days' => $days, 'total' => $this->summary($sales, $rows),
            'notes' => $rows->whereIn('section', array_keys(self::NOTES))->groupBy('section'),
            'salaries' => Payroll::with('cashEntry')->where('month', $month)->get()
                ->map(fn ($p) => ['name' => $names[$p->employee_id] ?? '-', 'amount' => (int) ($p->cashEntry->amount ?? 0)]),
        ];
    }
}
