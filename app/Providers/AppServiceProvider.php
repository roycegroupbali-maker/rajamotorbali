<?php

namespace App\Providers;

use App\Support\Site;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $site = Site::all();

        foreach ($site['company'] ?? [] as $key => $value) {
            config(["company.$key" => $value]);
        }
        if (! empty($site['locations'])) {
            config(['showcase.locations' => $site['locations']]);
        }
    }
}
