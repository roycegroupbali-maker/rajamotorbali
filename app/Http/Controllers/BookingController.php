<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:'.today()->addDays(30)->toDateString(),
            'name' => 'required|max:100',
            'phone' => 'required|max:20',
            'plate' => 'required|max:20',
            'motor' => 'required|max:100',
            'complaint' => 'required|max:500',
        ]);

        $booking = DB::transaction(fn () => Booking::create($data + [
            'code' => Str::upper(Str::random(8)),
            'queue' => Booking::whereDate('date', $data['date'])->max('queue') + 1,
        ]));

        return redirect()->route('status', ['code' => $booking->code])->with('ok', 'Booking berhasil. Simpan kode Anda.');
    }

    public function status(Request $request)
    {
        $code = Str::upper(trim((string) $request->query('code')));

        $booking = $code ? Booking::where('code', $code)->first() : null;
        $ahead = $booking ? Booking::whereDate('date', $booking->date)->where('queue', '<', $booking->queue)->whereIn('status', ['menunggu', 'dicek', 'dikerjakan'])->count() : 0;

        return view('status', compact('code', 'booking', 'ahead'));
    }

    public function index(Request $request)
    {
        $date = strtotime((string) $request->query('date')) ? date('Y-m-d', strtotime($request->query('date'))) : today()->toDateString();

        return view('admin.bookings', ['date' => $date, 'bookings' => Booking::whereDate('date', $date)->orderBy('queue')->get()]);
    }

    public function export(Request $request)
    {
        $period = \App\Support\Period::from($request);
        $rows = Booking::whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->orderBy('date')->orderBy('queue')->get()
            ->map(fn ($b) => [$b->date->format('d/m/Y'), (int) $b->queue, $b->name, $b->phone, $b->plate, $b->motor, $b->complaint, Booking::STATUSES[$b->status]])->all();

        return \App\Support\Export::send("Antrean {$period['label']}", ['Tanggal', 'No', 'Nama', 'Telepon', 'Plat', 'Mobil', 'Keluhan', 'Status'], $rows);
    }

    public function update(Request $request, Booking $booking)
    {
        $booking->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Booking::STATUSES))],
            'note' => 'nullable|max:200',
            'estimate' => 'nullable|max:60',
        ]));

        return back()->with('ok', "Antrean {$booking->queue} diperbarui.");
    }
}
