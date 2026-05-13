<?php

use App\Jobs\GenerateDeadlineAlerts;
use App\Jobs\GenerateMissingInfoAlerts;
use App\Jobs\GenerateOverdueAlerts;
use App\Jobs\MarkOverdueInvoices;
use App\Jobs\SendAppointmentReminder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Jobs
|--------------------------------------------------------------------------
*/

// Scan for appointments starting within the next 24 hours and send reminders.
Schedule::job(new SendAppointmentReminder)->hourly();

// Compliance alert generators — run once per day at 07:00
Schedule::job(new GenerateMissingInfoAlerts)->dailyAt('07:00');
Schedule::job(new GenerateDeadlineAlerts)->dailyAt('07:05');
Schedule::job(new GenerateOverdueAlerts)->dailyAt('07:10');

// Mark unpaid invoices as overdue once their due_date has passed.
Schedule::job(new MarkOverdueInvoices)->dailyAt('00:05');
