<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Verify Your Email Address</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #F4F6F9; color: #334155; margin: 0; padding: 30px; }
        .card { max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #E2E8F0; padding: 36px; box-shadow: 0 4px 12px rgba(10, 49, 97, 0.05); }
        .logo-text { font-size: 18px; font-weight: 800; color: #0A3161; margin-bottom: 24px; text-transform: uppercase; letter-spacing: 0.5px; }
        h1 { font-size: 22px; font-weight: 800; color: #B31942; margin-top: 0; margin-bottom: 12px; }
        p { font-size: 14px; line-height: 1.6; color: #475569; margin-bottom: 20px; }
        .btn { display: inline-block; background-color: #0A3161; color: #ffffff !important; font-weight: 700; font-size: 14px; padding: 12px 28px; border-radius: 10px; text-decoration: none; margin: 10px 0 24px 0; }
        .footer { font-size: 12px; color: #94A3B8; text-align: center; margin-top: 24px; }
        .link-text { word-break: break-all; font-size: 12px; color: #0A3161; }
    </style>
</head>
<body>
    <div class="card">
        <div style="text-align:center;margin-bottom:24px;">
            <img src="{{ $message->embed(public_path('logo.png')) }}" alt="Employee Relationship Management" width="220" style="display:inline-block;width:220px;max-width:100%;height:auto;">
        </div>
        <h1>Verify Your Email Address</h1>
        <p>Hello {{ $user->name }},</p>
        <p>Thank you for signing up with Employee Relationship Management. Please click the button below to verify your email address and activate full account privileges:</p>
        <div style="text-align: center;">
            <a href="{{ $verifyUrl }}" class="btn" target="_blank">Verify Email Address</a>
        </div>
        <p>If you did not create an account, no further action is required.</p>
        <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 24px 0;">
        <p style="font-size: 11px; color: #64748B;">If you are having trouble clicking the button, copy and paste the URL below into your web browser:</p>
        <p class="link-text"><a href="{{ $verifyUrl }}">{{ $verifyUrl }}</a></p>
    </div>
    <div class="footer">
        &copy; {{ date('Y') }} Employee Relationship Management. All rights reserved.
    </div>
</body>
</html>
