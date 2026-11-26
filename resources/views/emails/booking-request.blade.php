<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            background: #0a0f1a;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #e5e7eb;
        }

        .wrapper {
            max-width: 600px;
            margin: 0 auto;
            background: #0f1722;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0, 0, 0, .6);
        }

        .header {
            background: #020617;
            text-align: center;
            padding: 20px;
        }

        .logo {
            height: 50px;
        }

        .content {
            padding: 25px;
        }

        h2 {
            color: #38bdf8;
        }

        p {
            color: #cbd5f5;
            line-height: 1.6;
        }

        .highlight {
            background: #020617;
            border: 1px solid #1e293b;
            box-shadow: inset 0 0 0 1px #0f1722;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .highlight p {
            margin: 6px 0;
        }

        .btn {
            display: inline-block;
            background: #16a34a;
            color: #fff !important;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 6px;
            font-weight: bold;
            margin-top: 15px;
        }

        .footer {
            background: #020617;
            font-size: 12px;
            color: #94a3b8;
            text-align: center;
            padding: 15px;
        }
    </style>
</head>

<body>

    <div class="wrapper">

        <div class="header">
            <img src="{{ $logoUrl }}" class="logo" alt="Turfz">
        </div>

        <div class="content">
            <h2>{{ $heading }}</h2>

            <p>{{ $textMessage }}</p>

            <div class="highlight">
                <p><strong>Arena:</strong> {{ $arena }}</p>
                <p><strong>Date:</strong> {{ $date }}</p>
                <p><strong>Time:</strong> {{ $time }}</p>
                @isset($amount)
                    <p><strong>Amount:</strong> {{ $amount }} <small>(pay at the turf)</small></p>
                @endisset

                @if ($userName)
                    <p><strong>Booked By:</strong> {{ $userName }}</p>
                    <p><strong>Phone:</strong> {{ $userPhone }}</p>
                    <p><strong>Email:</strong> {{ $userEmail }}</p>
                @endif
            </div>

            <a href="{{ $buttonUrl }}" class="btn">
                {{ $buttonText }}
            </a>
        </div>

        <div class="footer">
            © {{ date('Y') }} Turfz — Book Smarter. Play Harder.
        </div>

    </div>

</body>

</html>
