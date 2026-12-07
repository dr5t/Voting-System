<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print CampusVote Voter ID</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/campusvote-mascot.webp') }}">
    <link rel="stylesheet" href="{{ asset('css/campusvote.css') }}">
</head>
<body class="print-body">
    <main class="print-wrap">
        <div class="flex-between no-print" style="margin-bottom: 1.15rem;">
            <a href="{{ route('voter.card.show') }}" class="btn btn-cream btn-sm">Back to Voter ID</a>
            <button type="button" class="btn btn-lime btn-sm" data-print-trigger>Print / Save as PDF</button>
        </div>

        @include('partials.voter-id-card', ['voter' => $voter, 'cardNumber' => $cardNumber])
    </main>

    <script src="{{ asset('js/campusvote.js') }}" defer></script>
</body>
</html>
