<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class Period
{
    public const TYPES = ['hari' => 'Harian', 'minggu' => 'Mingguan', 'bulan' => 'Bulanan', 'tahun' => 'Tahunan', 'rentang' => 'Rentang tanggal', 'semua' => 'Semua'];

    public static function from(Request $request): array
    {
        $type = array_key_exists((string) $request->query('periode'), self::TYPES) ? $request->query('periode') : 'bulan';
        $date = fn ($key) => Carbon::hasFormat((string) $request->query($key), 'Y-m-d') ? Carbon::parse($request->query($key)) : today();
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
        $year = preg_match('/^\d{4}$/', (string) $request->query('tahun')) ? (int) $request->query('tahun') : now()->year;

        [$from, $to] = match ($type) {
            'hari' => [$date('tanggal'), $date('tanggal')],
            'minggu' => [$date('tanggal')->startOfWeek(Carbon::MONDAY), $date('tanggal')->endOfWeek(Carbon::SUNDAY)],
            'bulan' => [Carbon::parse("$month-01"), Carbon::parse("$month-01")->endOfMonth()],
            'tahun' => [Carbon::create($year), Carbon::create($year)->endOfYear()],
            'rentang' => [$date('dari'), $date('sampai')],
            'semua' => [Carbon::create(2000), Carbon::create(2100)],
        };
        $label = $type === 'semua' ? 'Semua data' : $from->format('d/m/Y').' - '.$to->format('d/m/Y');

        return compact('type', 'from', 'to', 'label', 'month', 'year') + ['date' => $date('tanggal')->toDateString()];
    }
}
