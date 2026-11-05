<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Your signup verification code</title>
</head>
<body style="font-family: Arial, sans-serif; color: #334155; background: #F4F6F9; padding: 30px;">
    <div style="max-width: 520px; margin: 0 auto; padding: 32px; background: #fff; border: 1px solid #E2E8F0; border-radius: 16px;">
        <div style="text-align:center;margin-bottom:24px;">
            <img src="{{ $message->embed(public_path('logo.png')) }}" alt="Employee Relationship Management" width="220" style="display:inline-block;width:220px;max-width:100%;height:auto;">
        </div>
        <h1 style="color: #0A3161; font-size: 22px;">Verify your email</h1>
        <p>Use this code to complete your Employee Relationship Management signup:</p>
        <p style="font-size: 32px; font-weight: 700; letter-spacing: 8px; color: #B31942;">{{ $otp }}</p>
        <p>This code expires in 10 minutes. If you did not request it, you can ignore this email.</p>
    </div>
</body>
</html>
