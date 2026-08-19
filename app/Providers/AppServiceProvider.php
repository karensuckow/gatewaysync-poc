<?php

namespace App\Providers;

use App\Services\Parsers\Contracts\FileParserInterface;
use App\Services\Parsers\CsvParser;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Force CSV, as it's the only type of file used in the POC
        $this->app->bind(FileParserInterface::class, CsvParser::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
