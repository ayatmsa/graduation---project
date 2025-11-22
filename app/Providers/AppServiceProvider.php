<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\View;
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

public function boot()
{
    View::composer('*', function ($view) {

        $todayActive   = Request::is('appointments/today');
        $manageActive  = Request::is('appointments/manage');
        $indexActive   = Request::routeIs('appointments.index') || Request::is('appointments');

        $appointmentsSectionActive =
            $todayActive ||
            $manageActive ||
            $indexActive ||
            Request::routeIs('appointments.show') ||
            Request::routeIs('appointments.edit');

        $view->with([
            'todayActive' => $todayActive,
            'manageActive' => $manageActive,
            'indexActive' => $indexActive,
            'appointmentsSectionActive' => $appointmentsSectionActive,
        ]);
    });
}

}
