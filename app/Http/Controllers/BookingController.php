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
            'email' => 'nullable|email|max:150',
            'plate' => 'required|max:20',
            'motor' => 'required|max:100',
            'complaint' => 'required|max:500',
        ]);

        $booking = DB::transaction(fn () => Booking::create($data + [
            'code' => Str::upper(Str::random(8)),
            'queue' => Booking::whereDate('date', $data['date'])->max('queue') + 1,
        ]));

        \App\Support\Whatsapp::booked($booking);

        return redirect()->route('status', ['code' => $booking->code])->with('ok', 'Booking berhasil. Simpan kode Anda.');
    }

    public function status(Request $request)
    {
        $code = Str::upper(trim((string) $request->query('code')));

        $booking = $code ? Booking::where('code', $code)->first() : null;
        $ahead = $booking ? Booking::whereDate('date', $booking->date)->where('queue', '<', $booking->queue)->whereIn('status', ['menunggu', 'dicek', 'dikerjakan'])->count() : 0;

        // Cari lewat plat: hanya data servis, tanpa nama, telepon, atau kode booking.
        $plate = str_replace(' ', '', $code);
        $history = ! $booking && strlen($plate) >= 4
            ? Booking::whereRaw("upper(replace(plate, ' ', '')) = ?", [$plate])->orderByDesc('date')->get()
            : collect();

        return view('status', compact('code', 'booking', 'ahead', 'history'));
    }

    public function index(Request $request)
    {
        $date = strtotime((string) $request->query('date')) ? date('Y-m-d', strtotime($request->query('date'))) : today()->toDateString();

        $q = trim((string) $request->query('q'));
        $active = ['menunggu', 'dicek', 'dikerjakan'];
        $tabs = ['proses' => ['Masih proses', $active], 'selesai' => ['Selesai', ['selesai', 'diambil']],
            'batal' => ['Dibatalkan', ['batal']], 'semua' => ['Semua', array_keys(Booking::STATUSES)]];
        $tab = is_string($request->query('tab')) && isset($tabs[$request->query('tab')]) ? $request->query('tab') : 'proses';

        if ($q === '') {
            // Hari ini dan sesudahnya: antrean hari sebelumnya yang belum selesai ikut tampil.
            $all = Booking::where(fn ($w) => $w->whereDate('date', $date)
                ->when($date >= today()->toDateString(), fn ($x) => $x->orWhere(fn ($old) => $old->whereDate('date', '<', $date)->whereIn('status', $active))))
                ->orderBy('date')->orderBy('queue')->get();
            $bookings = $all->whereIn('status', $tabs[$tab][1]);
        } else {
            $all = $bookings = Booking::where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('code', 'like', "%$q%")
                ->orWhereRaw("replace(plate, ' ', '') like ?", ['%'.str_replace(' ', '', $q).'%']))->orderByDesc('date')->limit(50)->get();
        }
        $counts = array_map(fn ($t) => $all->whereIn('status', $t[1])->count(), $tabs);

        return view('admin.bookings', compact('date', 'bookings', 'q', 'tab', 'tabs', 'counts'));
    }

    public function export(Request $request)
    {
        $period = \App\Support\Period::from($request);
        $rows = Booking::whereDate('date', '>=', $period['from'])->whereDate('date', '<=', $period['to'])->orderBy('date')->orderBy('queue')->get()
            ->map(fn ($b) => [$b->date->format('d/m/Y'), (int) $b->queue, $b->name, $b->phone, $b->plate, $b->motor, $b->complaint, Booking::STATUSES[$b->status]])->all();

        return \App\Support\Export::send("Antrean {$period['label']}", ['Tanggal', 'No', 'Nama', 'Telepon', 'Plat', 'Mobil', 'Keluhan', 'Status'], $rows);
    }

    public function destroy(Request $request, Booking $booking)
    {
        $request->validate(['password' => 'required|current_password'], [
            'password.required' => 'Masukkan kata sandi untuk menghapus.',
            'password.current_password' => 'Kata sandi salah, antrean tidak dihapus.',
        ]);
        $booking->delete();

        return back()->with('ok', "Antrean {$booking->queue} dihapus.");
    }

    public function update(Request $request, Booking $booking)
    {
        $booking->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Booking::STATUSES))],
            'note' => 'nullable|max:200',
            'estimate' => 'nullable|max:60',
        ]));

        $message = "Antrean {$booking->queue} diperbarui.";
        if ($booking->wasChanged(['status', 'estimate', 'note']) && ! \App\Support\Whatsapp::updated($booking)) {
            $message .= ' WA gagal terkirim, cek koneksi Fonnte atau pakai tombol Kabari via WA.';
        }

        return back()->with('ok', $message);
    }
}
