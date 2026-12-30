<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $guarded = [];

    protected $casts = ["date" => "date", "cancelled_at" => "datetime", "paid_at" => "date"];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
