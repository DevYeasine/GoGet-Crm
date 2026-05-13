<?php

namespace App\Jobs;

use App\Mail\AppointmentReminderMail;
use App\Models\Appointment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAppointmentReminder implements ShouldQueue
{
    use Queueable;

    public int $tries   = 3;
    public int $timeout = 300;

    public function handle(): void
    {
        $cutoff = now()->addHours(24);

        Appointment::where('reminder_sent', false)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->where('start_time', '>', now())       // skip already-past slots
            ->where('start_time', '<=', $cutoff)
            ->each(function (Appointment $appointment) {
                $this->sendRemindersForAppointment($appointment);
            });
    }

    private function sendRemindersForAppointment(Appointment $appointment): void
    {
        $emails = $appointment->assigned_to ?? [];

        if (empty($emails)) {
            $appointment->update(['reminder_sent' => true]);
            return;
        }

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(new AppointmentReminderMail($appointment));
            } catch (\Throwable $e) {
                Log::warning("Appointment reminder failed for {$email}", [
                    'appointment_id' => $appointment->id,
                    'error'          => $e->getMessage(),
                ]);
            }
        }

        $appointment->update(['reminder_sent' => true]);
    }
}
