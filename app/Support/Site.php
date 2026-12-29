<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

// Isi website yang diubah lewat panel admin, disimpan di storage/app/site.json.
class Site
{
    public static function all(): array
    {
        $path = storage_path('app/site.json');

        return File::exists($path) ? (json_decode(File::get($path), true) ?: []) : [];
    }

    public static function save(array $values): void
    {
        File::put(storage_path('app/site.json'), json_encode(array_merge(self::all(), $values), JSON_PRETTY_PRINT));
    }
}
