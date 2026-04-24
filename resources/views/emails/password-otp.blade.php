<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="font-family: system-ui, sans-serif; line-height: 1.5; color: #1f2937;">
    <p>Hello {{ $user->name }},</p>
    <p>Use this code to verify your identity before setting a new password:</p>
    <p style="font-size: 1.5rem; font-weight: 600; letter-spacing: 0.25em;">{{ $otp }}</p>
    <p>This code expires in {{ (int) ($expiryMinutes ?? 15) }} minutes. If you did not request this, you can ignore this email.</p>
    <p style="color: #6b7280; font-size: 0.875rem;">— {{ config('app.name') }}</p>
</body>
</html>
