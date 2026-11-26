<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview unavailable - {{ $file->name }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #EAF1F8; color: #0A3161; font: 16px Arial, sans-serif; }
        main { max-width: 520px; margin: 24px; padding: 32px; border: 1px solid rgba(10, 49, 97, 0.2); border-radius: 16px; background: white; text-align: center; }
        h1 { margin: 0 0 12px; color: #b31942; font-size: 24px; }
        p { line-height: 1.5; }
        a { display: inline-block; margin-top: 12px; padding: 11px 18px; border-radius: 24px; background: #0a3161; color: white; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>Preview unavailable</h1>
        <p>This browser cannot display <strong>{{ $file->name }}</strong> inline. Download the original file to view it.</p>
        <a href="{{ $downloadUrl }}">Download file</a>
    </main>
</body>
</html>
