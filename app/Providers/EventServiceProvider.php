<?php

namespace App\Providers;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Events\{AppointmentBooked, AppointmentUpdated, AppointmentCancelled};
use App\Listeners\{SendImmediateAppointmentNotification, ScheduleAppointmentReminders};
class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        AppointmentBooked::class => [
            SendImmediateAppointmentNotification::class,
            ScheduleAppointmentReminders::class,
        ],
        AppointmentUpdated::class => [
            SendImmediateAppointmentNotification::class,
            ScheduleAppointmentReminders::class,
        ],
        AppointmentCancelled::class => [
            SendImmediateAppointmentNotification::class,
            // ملغى ⇒ لا تذكير
        ],
        
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */

}
