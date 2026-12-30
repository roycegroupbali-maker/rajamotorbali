<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Payroll;
use App\Models\Product;
use App\Support\Export;
use App\Support\Period;
use App\Support\Profit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public const ACCOUNTS = ['Listrik', 'Air', 'Sewa tempat', 'Internet & telepon', 'Peralatan', 'Transportasi', 'Perawatan bengkel', 'Pajak & izin', 'Lain-lain'];

    public function report(Request $request)
    {
        return view('admin.finance', $this->data($request));
    }

    public function export(Request $request)
    {
        $d = $this->data($request);
        $rows = [];
        foreach (['Laba rugi' => $d['income'], 'Arus kas' => $d['flow'], 'Posisi aset saat ini' => $d['assets']] as $title => $lines) {
            $rows[] = [$title, ''];
            foreach ($lines as $label => $value) {
                $rows[] = [$label, (int) $value];
            }
        }

        return Export::send("Laporan keuangan {$d['period']['label']}", ['Akun', 'Jumlah'], $rows);
    }

    private function data(Request $request): array
    {
        $period = Period::from($request);
        [$from, $to] = [$period['from'], $period['to']];
        $p = Profit::between($from, $to);

        $invoices = Invoice::with('items')->whereNull('cancelled_at')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();
        $service = (int) $invoices->sum(fn ($i) => $i->service_fee + $i->items->sum(fn ($x) => $x->service + (! $x->product_id && ($x->kind ?? 'jasa') === 'jasa' ? $x->price * $x->qty : 0)));
        $discount = (int) $invoices->sum('discount');
        $tax = (int) $invoices->sum('tax');

        $entries = CashEntry::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();
        $expenses = $entries->whereNull('invoice_id')->where('category', 'operasional')->where('type', 'keluar')
            ->groupBy(fn ($e) => $e->account ?: 'Lain-lain')->map->sum('amount');

        $income = ['Pendapatan jasa service' => $service, 'Penjualan suku cadang' => $p['sales'] - $service - $tax + $discount,
            'Potongan diskon' => -$discount, 'PPN pada nota' => $tax,
            'Harga pokok barang terjual' => -$p['cost'], 'Laba kotor' => $p['gross']];
        foreach ($expenses as $name => $amount) {
            $income["Beban: $name"] = -$amount;
        }
        $income += ['Total beban operasional' => -$p['expense'], 'Pendapatan lain' => $p['other'], 'Laba bersih' => $p['net']];

        $signed = fn ($e) => $e->type === 'masuk' ? $e->amount : -$e->amount;
        $opening = CashEntry::whereDate('date', '<', $from)->get()->sum($signed);
        $in = $entries->where('type', 'masuk')->sum('amount');
        $out = $entries->where('type', 'keluar')->sum('amount');

        $cash = CashEntry::get()->sum($signed);
        $stock = Product::get()->sum(fn ($x) => $x->stock * $x->buy_price);

        $owed = (int) Invoice::whereNull('paid_at')->whereNull('cancelled_at')->sum('total');

        return [
            'period' => $period, 'income' => $income,
            'flow' => ['Saldo awal kas' => $opening, 'Kas masuk' => $in, 'Kas keluar' => -$out, 'Saldo akhir kas' => $opening + $in - $out],
            'assets' => ['Kas' => $cash, 'Persediaan barang (harga beli)' => $stock, 'Piutang (nota belum lunas)' => $owed, 'Total aset tercatat' => $cash + $stock + $owed],
            'margin' => $p['sales'] ? round($p['net'] / $p['sales'] * 100, 1) : 0,
        ];
    }

    public function expenses(Request $request)
    {
        $period = Period::from($request);
        $entries = CashEntry::whereNotNull('account')->where('account', '!=', 'Gaji karyawan')
            ->whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->orderByDesc('date')->get();

        return view('admin.expenses', ['period' => $period, 'entries' => $entries, 'accounts' => self::ACCOUNTS]);
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date', 'account' => 'required|in:'.implode(',', self::ACCOUNTS),
            'description' => 'required|max:200', 'amount' => 'required|integer|min:1',
        ]);
        CashEntry::create($data + ['type' => 'keluar', 'category' => 'operasional']);

        return back()->with('ok', 'Biaya dicatat di pembukuan.');
    }

    public function payroll(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');

        return view('admin.payroll', [
            'month' => $month, 'sources' => RekapController::SOURCES, 'employees' => Employee::orderByDesc('active')->orderBy('name')->get(),
            'paid' => Payroll::with('cashEntry')->where('month', $month)->get()->keyBy('employee_id'),
        ]);
    }

    public function storeEmployee(Request $request)
    {
        Employee::create($request->validate(['name' => 'required|max:100', 'position' => 'nullable|max:60', 'salary' => 'required|integer|min:1']));

        return back()->with('ok', 'Karyawan ditambahkan.');
    }

    public function updateEmployee(Request $request, Employee $employee)
    {
        $data = $request->validate(['salary' => 'required|integer|min:1']);
        $employee->update($data + ['active' => $request->boolean('active')]);

        return back()->with('ok', 'Data karyawan diperbarui.');
    }

    public function pay(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m', 'date' => 'required|date',
            'source' => 'required|in:'.implode(',', array_keys(RekapController::SOURCES)),
            'bonus' => 'nullable|integer|min:0', 'deduction' => 'nullable|integer|min:0',
        ]);
        $bonus = (int) ($data['bonus'] ?? 0);
        $deduction = (int) ($data['deduction'] ?? 0);
        $total = $employee->salary + $bonus - $deduction;
        if ($total < 1) {
            return back()->withErrors('Potongan melebihi gaji.');
        }
        if (Payroll::where('employee_id', $employee->id)->where('month', $data['month'])->exists()) {
            return back()->withErrors('Gaji bulan ini sudah dibayar.');
        }
        DB::transaction(function () use ($employee, $data, $bonus, $deduction, $total) {
            $entry = CashEntry::create(['date' => $data['date'], 'type' => 'keluar', 'category' => 'operasional', 'account' => 'Gaji karyawan',
                'description' => "Gaji {$employee->name} {$data['month']} (dari ".RekapController::SOURCES[$data['source']].')', 'amount' => $total]);
            Payroll::create(['employee_id' => $employee->id, 'month' => $data['month'], 'base' => $employee->salary,
                'bonus' => $bonus, 'deduction' => $deduction, 'cash_entry_id' => $entry->id, 'source' => $data['source']]);
        });

        return back()->with('ok', "Gaji {$employee->name} masuk pembukuan.");
    }
}
