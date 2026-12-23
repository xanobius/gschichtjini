<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Loaded in bootstrap/app.php instead, limited to the main domain.
        Passkeys::ignoreRoutes();
    }

    public function boot(): void
    {
        // A proxy may talk plain HTTP to the app although visitors use HTTPS.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        // A login just now counts as confirmation, so nobody has to enter their password twice in a row.
        Event::listen(function (Login $event): void {
            if (request()->hasSession() && ! Auth::guard('web')->viaRemember()) {
                request()->session()->passwordConfirmed();
            }
        });

        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
