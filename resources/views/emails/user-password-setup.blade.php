<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set up your account password</title>
</head>
<body style="margin:0;padding:32px 16px;background-color:#EAF1F8;font-family:Arial,Helvetica,sans-serif;color:#0A3161;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid rgba(10, 49, 97, 0.2);border-radius:16px;">
        <tr>
            <td style="padding:36px;text-align:center;">
                <img src="{{ $message->embed(public_path('logo.png')) }}" alt="Employee Relationship Management" width="220" style="display:block;width:220px;max-width:100%;height:auto;margin:0 auto 28px;">
                <h1 style="margin:0 0 16px;color:#B31942;font-size:24px;">Set up your password</h1>
                <p style="margin:0 0 12px;font-size:15px;line-height:1.6;text-align:left;">Hello {{ $user->first_name ?: $user->name }},</p>
                <p style="margin:0 0 24px;font-size:15px;line-height:1.6;text-align:left;">An account has been created for you. Use the button below to set your password and sign in.</p>
                <a href="{{ $setupUrl }}" style="display:inline-block;padding:14px 28px;background-color:#0a3161;border-radius:8px;color:#ffffff;text-decoration:none;font-size:15px;font-weight:bold;">Set up your password</a>
                <p style="margin:28px 0 0;font-size:13px;line-height:1.6;color:#0A3161;text-align:left;">This link does not expire and can be used once, unless a new password link is requested. If you did not expect this email, you can ignore it.</p>
            </td>
        </tr>
    </table>
</body>
</html>
