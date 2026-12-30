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

    // Pilihan "dipotong dari" untuk pengeluaran.
    public const SOURCES = self::SALES + ['ops' => 'Biaya operasional', 'laba' => 'Lain-lain'];

    // Persentase masuk uang bank, sama dengan rumus di Excel.
    public const RATES = ['part' => 25, 'oli' => 20, 'ban' => 10, 'aki' => 15];

    public const NOTES = ['dapur' => 'Uang dapur', 'keluarga' => 'Pengeluaran keluarga', 'nabung' => 'Nabung'];

    public function daily(Request $request)
    {
        $date = Carbon::hasFormat((string) $request->query('tanggal'), 'Y-m-d') ? Carbon::parse($request->query('tanggal')) : today();
        $rows = DailyRow::whereDate('date', $date)->orderBy('id')->get();
        $sales = $rows->where('section', 'toko')->concat($this->invoiceRows($date, $date));

        return view('admin.rekap-harian', [
            'date' => $date, 'sales' => $sales, 'spend' => $this->spending($rows->where('section', 'keluar')->concat($rows->where('section', 'potong'))),
            'resellers' => $this->spending($rows->where('section', 'reseller')),
            'products' => Product::orderBy('name')->get(),
            // Daftar reseller: dari data barang dan pembayaran sebelumnya.
            'shops' => Product::pluck('supplier')->concat(DailyRow::where('section', 'reseller')->pluck('shop'))
                ->filter()->unique()->sort()->values(),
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
        $line = fn ($label, $s) => array_merge([$label], array_values($s['sales']), [array_sum($s['sales']), array_sum($s['share'])],
            array_values($s['spend']), [array_sum($s['spend']), $s['net']]);
        $rows = [];
        foreach ($d['days'] as $day => $s) {
            $rows[] = $line($day, $s);
        }
        $rows[] = $line('JUMLAH', $d['total']);
        $header = array_merge(['Tanggal'], array_values(self::SALES), ['Total pendapatan', 'Potongan persen'],
            array_map(fn ($x) => "Keluar $x", array_values(self::SOURCES)), ['Total pengeluaran', 'Laba bersih']);

        return Export::send("Laporan bulanan {$d['month']}", $header, $rows);
    }

    public function store(Request $request)
    {
        $section = $request->input('section');
        $source = 'required|in:'.implode(',', array_keys(self::SOURCES));
        $data = $request->validate(['date' => 'required|date', 'section' => 'required|in:toko,keluar,reseller,'.implode(',', array_keys(self::NOTES))] + match ($section) {
            'toko' => ['name' => 'required|max:150', 'qty' => 'nullable|integer|min:1']
                + array_fill_keys(array_keys(self::SALES), 'nullable|integer|min:0'),
            'keluar' => ['name' => 'required|max:150', 'amount' => 'required|integer|min:1', 'source' => $source],
            // Hanya barang yang pernah terdaftar di stok, termasuk yang sudah dihapus.
            'reseller' => ['product_id' => 'required|exists:products,id', 'qty' => 'required|integer|min:1', 'amount' => 'nullable|integer|min:1', 'source' => $source, 'shop' => 'nullable|string|max:150'],
            default => ['name' => 'required|max:150', 'amount' => 'required|integer|min:1'],
        });

        if ($section === 'toko') {
            foreach (array_keys(self::SALES) as $column) {
                $data[$column] = (int) ($data[$column] ?? 0);
            }
            if (! array_sum(array_intersect_key($data, self::SALES))) {
                return back()->withErrors('Isi nominalnya dulu.')->withInput();
            }
        }
        if ($section === 'reseller') {
            $product = Product::withTrashed()->findOrFail($data['product_id']);
            $data['name'] = $product->name;
            $data['shop'] = ($data['shop'] ?? null) ?: $product->supplier;
            $data['amount'] = (int) ($data['amount'] ?? 0) ?: (int) $product->buy_price * $data['qty'];
            if (! $data['amount']) {
                return back()->withErrors('Harga beli barang ini kosong, isi biayanya.')->withInput();
            }
        }

        DB::transaction(function () use ($data) {
            $row = DailyRow::create($data);
            $base = ['date' => $row->date, 'daily_row_id' => $row->id];
            if ($row->section === 'toko') {
                CashEntry::create($base + ['type' => 'masuk', 'category' => 'operasional', 'description' => "Penjualan toko: {$row->name}",
                    'amount' => $row->jasa + $row->part + $row->oli + $row->ban + $row->aki]);
            }
            if ($row->section === 'keluar') {
                CashEntry::create($base + ['type' => 'keluar', 'category' => 'operasional', 'description' => $row->name, 'amount' => $row->amount]);
            }
            if ($row->section === 'reseller') {
                // Kategori stok: modal barang sudah dihitung di nota, jadi tidak dobel di dashboard.
                CashEntry::create($base + ['type' => 'keluar', 'category' => 'stok', 'description' => "Bayar reseller: {$row->name} x{$row->qty}", 'amount' => $row->amount]);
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
        $invoices = Invoice::with('items')->whereNull('cancelled_at')->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)->get();
        $categories = Product::pluck('category', 'id');
        $row = fn ($invoice, $name, $qty, $column, $value) => (object) (array_merge(array_fill_keys(array_keys(self::SALES), 0),
            [$column => (int) $value, 'name' => $name, 'qty' => $qty, 'date' => $invoice->paid_at, 'section' => 'toko', 'id' => null, 'number' => $invoice->number]));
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
        $share = [];
        foreach (self::SALES as $column => $label) {
            $share[$column] = (int) round($in[$column] * (self::RATES[$column] ?? 0) / 100);
        }
        $out = array_fill_keys(array_keys(self::SOURCES), 0);
        foreach ($this->spending($rows->whereIn('section', ['keluar', 'potong', 'reseller'])) as $row) {
            $out[$row->source] += $row->amount;
        }

        return ['sales' => $in, 'share' => $share, 'spend' => $out,
            'net' => array_sum($in) - array_sum($share) - array_sum($out)];
    }

    /** Baris lama (kolom jasa/part/bank dan potongan jasa) diubah ke bentuk sumber + biaya. */
    private function spending($rows)
    {
        return $rows->flatMap(function ($row) {
            if ($row->source) {
                return [$row];
            }

            return collect(['jasa' => 'jasa', 'part' => 'part', 'bank' => 'laba'])->filter(fn ($source, $column) => $row->$column > 0)
                ->map(fn ($source, $column) => (object) ['id' => $row->id, 'date' => $row->date, 'name' => $row->name,
                    'qty' => $row->qty, 'shop' => $row->shop, 'source' => $source, 'amount' => (int) $row->$column])->values();
        })->values();
    }

    /** Jumlah bulanan = jumlah semua baris harian, supaya tidak beda Rp 1 karena pembulatan. */
    private function totalOf(array $days): array
    {
        $days = collect($days);
        $total = ['net' => $days->sum('net')];
        foreach (['sales' => self::SALES, 'share' => self::SALES, 'spend' => self::SOURCES] as $group => $columns) {
            foreach ($columns as $column => $label) {
                $total[$group][$column] = $days->sum(fn ($day) => $day[$group][$column]);
            }
        }

        return $total;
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
            'month' => $month, 'days' => $days,
            'resellers' => $this->spending($rows->where('section', 'reseller')), 'total' => $this->totalOf($days),
            'notes' => $rows->whereIn('section', array_keys(self::NOTES))->groupBy('section'),
            'salaries' => Payroll::with('cashEntry')->where('month', $month)->get()
                ->map(fn ($p) => ['name' => $names[$p->employee_id] ?? '-', 'amount' => (int) ($p->cashEntry->amount ?? 0), 'source' => $p->source]),
        ];
    }
}
