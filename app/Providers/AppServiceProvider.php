<?php

namespace App\Providers;

use App\Contracts\InvoiceValidator;
use App\Validation\KositValidator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InvoiceValidator::class, fn () => new KositValidator(
            javaBinary: config('kosit.java'),
            validatorJar: $this->absolutePath(config('kosit.validator_jar')),
            configDirectory: $this->absolutePath(config('kosit.config_dir')),
            timeoutSeconds: config('kosit.timeout'),
            workDirectory: storage_path('app/private/kosit'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    private function absolutePath(string $path): string
    {
        $isAbsolute = str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;

        return $isAbsolute ? $path : base_path($path);
    }
}
