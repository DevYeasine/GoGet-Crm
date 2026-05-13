<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Reminder</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .wrapper { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        .header  { background: #1d4ed8; padding: 28px 32px; }
        .header h1 { color: #ffffff; margin: 0; font-size: 20px; }
        .body    { padding: 32px; color: #374151; }
        .body h2 { font-size: 18px; margin-top: 0; color: #111827; }
        .detail  { background: #f9fafb; border-left: 4px solid #1d4ed8; border-radius: 4px; padding: 16px 20px; margin: 20px 0; }
        .detail table { width: 100%; border-collapse: collapse; }
        .detail td { padding: 6px 0; font-size: 14px; vertical-align: top; }
        .detail td:first-child { color: #6b7280; width: 140px; font-weight: 600; }
        .cta { text-align: center; margin: 28px 0 8px; }
        .cta a { background: #1d4ed8; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-size: 14px; font-weight: 600; }
        .footer { background: #f9fafb; padding: 16px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>⏰ Appointment Reminder</h1>
    </div>

    <div class="body">
        <h2>{{ $appointment->title }}</h2>
        <p>This is a reminder that you have an upcoming appointment scheduled within the next 24 hours.</p>

        <div class="detail">
            <table>
                <tr>
                    <td>Date &amp; Time</td>
                    <td>{{ $appointment->start_time->format('l, F j, Y') }} at {{ $appointment->start_time->format('g:i A') }}</td>
                </tr>
                <tr>
                    <td>Duration</td>
                    <td>{{ $appointment->start_time->diffInMinutes($appointment->end_time) }} minutes
                        (until {{ $appointment->end_time->format('g:i A') }})
                    </td>
                </tr>
                @if ($appointment->location)
                <tr>
                    <td>Location</td>
                    <td>{{ $appointment->location }}</td>
                </tr>
                @endif
                @if ($appointment->meeting_link)
                <tr>
                    <td>Meeting Link</td>
                    <td><a href="{{ $appointment->meeting_link }}">Join Meeting</a></td>
                </tr>
                @endif
                <tr>
                    <td>Status</td>
                    <td>{{ $appointment->status }}</td>
                </tr>
                @if ($appointment->description)
                <tr>
                    <td>Notes</td>
                    <td>{{ $appointment->description }}</td>
                </tr>
                @endif
            </table>
        </div>

        @if ($appointment->meeting_link)
        <div class="cta">
            <a href="{{ $appointment->meeting_link }}">Join Meeting</a>
        </div>
        @endif

        <p style="font-size:13px;color:#6b7280;">
            If you need to reschedule or have questions, please contact your account manager.
        </p>
    </div>

    <div class="footer">
        This reminder was sent automatically. Please do not reply to this email.
        &copy; {{ date('Y') }} {{ config('app.name') }}
    </div>
</div>
</body>
</html>
