<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const STATUSES = ['menunggu' => 'Menunggu antrean', 'dicek' => 'Sedang dicek', 'dikerjakan' => 'Sedang dikerjakan', 'selesai' => 'Selesai, siap diambil', 'diambil' => 'Sudah diambil', 'batal' => 'Dibatalkan'];

    protected $guarded = [];

    protected $casts = ['date' => 'date'];
}
