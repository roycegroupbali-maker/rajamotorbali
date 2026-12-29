<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['Oli', 'Filter', 'Rem', 'Aki', 'Ban', 'AC', 'Sparepart', 'Aksesoris', 'Lainnya'];

    protected $guarded = [];
}
