<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $emailSubject }}</title>
</head>
<body style="margin:0;background:#f4f1eb;color:#251044;font-family:Arial,sans-serif;line-height:1.6">
    <main style="max-width:640px;margin:32px auto;padding:32px;background:#fff">
        <p style="margin-top:0;color:#c65314;font-weight:bold">AKUABA STEM GIRLS</p>
        <h1 style="font-size:24px">{{ $emailSubject }}</h1>
        <p style="white-space:pre-line">{{ $body }}</p>
        @if ($unsubscribeUrl)
            <p style="margin-top:24px;font-size:12px;color:#625b66">
                You are receiving this email because you signed up for AkuaBa outreach updates.
                <a href="{{ $unsubscribeUrl }}" style="color:#321057">Unsubscribe from future updates</a>.
            </p>
        @endif
        <p style="margin-bottom:0">AkuaBa STEM Girls</p>
    </main>
</body>
</html>
