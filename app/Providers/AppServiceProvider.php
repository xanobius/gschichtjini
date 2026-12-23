<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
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
        // A login just now counts as confirmation, so nobody has to enter their password twice in a row.
        Event::listen(function (Login $event): void {
            if (request()->hasSession() && ! Auth::guard('web')->viaRemember()) {
                request()->session()->passwordConfirmed();
            }
        });

        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
