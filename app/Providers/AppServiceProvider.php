<?php

namespace App\Providers;

use App\Services\MovieCsvImporter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole() && ! Schema::hasTable('movies')) {
            Artisan::call('migrate', ['--force' => true]);

            $this->app->make(MovieCsvImporter::class)
                ->import(database_path('data/Movielist.csv'));
        }
    }
}
