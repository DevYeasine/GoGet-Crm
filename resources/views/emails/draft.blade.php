<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $draft->subject }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; margin: 0; padding: 0; }
        .wrapper { max-width: 600px; margin: 0 auto; padding: 24px; }
        .footer { margin-top: 32px; font-size: 12px; color: #888; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="wrapper">
        {!! nl2br(e($draft->body)) !!}
        <div class="footer">
            This email was sent by {{ config('app.name') }}.
        </div>
    </div>
</body>
</html>
