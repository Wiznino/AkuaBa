<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#321057">
    <title>Unsubscribe | AkuaBa STEM Girls</title>
    <link rel="icon" href="{{ asset('images/akuaba-logo.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/akuaba.css') }}?v=79">
</head>
<body class="information-body">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <main id="main-content" class="information-main" tabindex="-1">
        <section class="information-card" aria-labelledby="unsubscribe-title">
            @if ($isUnsubscribed)
                <p class="eyebrow"><span class="eyebrow-line"></span> Email preferences</p>
                <h1 id="unsubscribe-title">You’re unsubscribed.</h1>
                <p class="information-lead">No more AkuaBa outreach update emails will be sent to {{ $subscriber->email }}.</p>
            @else
                <p class="eyebrow"><span class="eyebrow-line"></span> Email preferences</p>
                <h1 id="unsubscribe-title">Unsubscribe from updates?</h1>
                <p class="information-lead">Confirm to stop receiving AkuaBa outreach update emails at {{ $subscriber->email }}.</p>
                <form action="{{ $unsubscribeUrl }}" method="post" class="information-action">
                    @csrf
                    <button class="button button-orange" type="submit">Unsubscribe from updates</button>
                </form>
            @endif
            <a class="text-link" href="{{ route('home') }}">Return to AkuaBa <span aria-hidden="true">&#8599;</span></a>
        </section>
    </main>
</body>
</html>
