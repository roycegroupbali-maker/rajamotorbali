<?php

namespace App\Support;

use App\Models\CashEntry;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Carbon;

class Profit
{
    // Laba kotor = penjualan - modal barang. Laba bersih = laba kotor - biaya operasional + pendapatan lain.
    public static function between(Carbon $from, Carbon $to): array
    {
        $invoices = Invoice::whereNull('cancelled_at')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();
        $sales = (int) $invoices->sum('total');
        $cost = (int) InvoiceItem::whereIn('invoice_id', $invoices->modelKeys())->get()->sum(fn ($i) => $i->cost * $i->qty);
        $cash = CashEntry::whereNull('invoice_id')->where('category', 'operasional')
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get();
        $expense = (int) $cash->where('type', 'keluar')->sum('amount');
        $other = (int) $cash->where('type', 'masuk')->sum('amount');

        return [
            'count' => $invoices->count(), 'sales' => $sales, 'cost' => $cost, 'gross' => $sales - $cost,
            'expense' => $expense, 'other' => $other, 'net' => $sales - $cost - $expense + $other,
        ];
    }
}
