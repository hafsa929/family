<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('ar');

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Blade::directive('money', fn ($expr) => "<?php echo \\App\\Support\\Format::money($expr); ?>");
        Blade::directive('money2', fn ($expr) => "<?php echo \\App\\Support\\Format::money2($expr); ?>");
        Blade::directive('month', fn ($expr) => "<?php echo e(\\App\\Support\\Format::month($expr)); ?>");
    }
}
