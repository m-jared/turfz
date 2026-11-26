<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Turfz | Book Your Arena')</title>
    <link rel="icon" href="{{ asset('images/fav.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        body {
            background-color: #121212;
            color: #e0e0e0;
            font-family: 'Poppins', sans-serif;
        }

        .dropdown-item-mine {
            transition: font-size 0.25s ease-in-out;
            background: none !important;
            color: inherit !important;
        }

        .dropdown-item-mine:hover {
            font-size: 1.5rem;
            background: none !important;
            color: inherit !important;
        }


        .navbar {
            background-color: #1f1f1f;
        }

        .navbar-brand {
            color: #00c896 !important;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .nav-link {
            color: #bbb !important;
        }

        .nav-link:hover {
            color: hsl(165, 100%, 39%) !important;
        }

        .nav-linkdanger {
            color: #bbb !important;

        }



        .nav-linkdanger:hover {
            color: #c80000 !important;


        }



        .hero {
            background: linear-gradient(to bottom right, #0a0a0a, #1e1e1e);
            color: white;
            padding: 120px 0;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
        }

        .hero p {
            font-size: 1.2rem;
            color: #ccc;
        }

        /* === EDIT MODAL === */
        .turfz-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .85);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .edit-modal {
            background: #121826;
            padding: 25px;
            width: 320px;
            border-radius: 14px;
            box-shadow: 0 0 12px rgba(0, 0, 0, .4);
        }

        .edit-modal h4 {
            color: #00c896;
            margin-bottom: 15px;
        }

        .edit-modal label {
            display: block;
            font-size: 13px;
            margin-top: 10px;
        }

        .edit-modal input {
            width: 100%;
            background: #1a2133;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px;
            margin-top: 3px;
        }

        .modal-actions {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
        }


        .btn-main {
            background-color: #00c896;
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 12px 32px;
            border-radius: 50px;
            transition: 0.3s;
        }

        .btn-main:hover {
            background-color: #00a67d;
            transform: translateY(-3px);
        }

        .section-title {
            color: #00c896;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .arena-card {
            background-color: #1c1c1c;
            border: 1px solid #2a2a2a;
            border-radius: 15px;
            overflow: hidden;
            transition: 0.3s;
        }

        .arena-card:hover {
            transform: translateY(-5px);
            border-color: #00c896;
        }

        .footer-section {
            background-color: #0d0d0d;
            color: #ccc;
            border-top: 2px solid rgba(0, 200, 150, 0.25);
            box-shadow: 0 -2px 18px rgba(0, 200, 150, 0.15);
        }

        .footer-brand {
            font-size: 2rem;
            font-weight: 700;
            color: #00c896;
        }

        .footer-desc {
            color: #aaa;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .footer-title {
            color: #00c896;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 0.6rem;
        }

        .footer-links a {
            color: #aaa;
            text-decoration: none;
            transition: 0.3s ease;
            font-size: 0.95rem;
        }

        .footer-links a:hover {
            color: #00c896;
            padding-left: 5px;
        }

        .social-icon {
            font-size: 1.4rem;
            padding: 10px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.25s ease-in-out;
        }

        /* Theme-adaptive icons */
        body.light-mode .social-icon i {
            color: #111 !important;
        }

        body.dark-mode .social-icon i,
        .social-icon i {
            color: #00c896;
        }

        .social-icon:hover {
            transform: translateY(-4px) scale(1.15);
            background-color: rgba(0, 200, 150, 0.12);
        }

        .footer-divider {
            border-color: rgba(255, 255, 255, 0.08);
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .admin-sidebar {
            width: 260px;
            background: #1a1a1a;
            border-right: 1px solid #2a2a2a;
            padding: 25px 15px;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
        }

        .admin-sidebar h3 {
            color: #00c896;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
        }

        .admin-sidebar a {
            display: block;
            padding: 12px 15px;
            border-radius: 8px;
            text-decoration: none;
            color: #ccc;
            margin-bottom: 10px;
            transition: 0.2s;
        }

        .admin-sidebar a:hover {
            background: #00c896;
            color: #000;
        }

        /* Content Section */
        .admin-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            padding: 40px;
            color: white;
        }

        .admin-title {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: #00c896;
        }

        /* Cards */
        .stat-card {
            background: #1d1d1d;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #2b2b2b;
            transition: 0.3s;
        }

        .stat-card:hover {
            border-color: #00c896;
            transform: translateY(-3px);
        }

        .stat-card h4 {
            color: #ccc;
            margin-bottom: 10px;
        }

        .stat-card .stat-value {
            color: #00c896;
            font-size: 1.8rem;
            font-weight: bold;
        }

        /* Table */
        .table-wrapper {
            margin-top: 40px;
            background: #1c1c1c;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #2a2a2a;
        }

        table {
            width: 100%;
            color: white;
        }

        table thead {
            background: #00c896;
            color: #000;
        }

        table th,
        table td {
            padding: 12px;
            border-bottom: 1px solid #333;
        }

        table tr:hover {
            background: rgba(0, 200, 150, 0.1);
        }

        /* ===== Added for the documented features (same palette) ===== */
        .form-control::placeholder { color: #8a8a8a; }
        .text-turf { color: #00c896 !important; }
        .bg-panel { background-color: #1c1c1c !important; }
        .border-turf { border-color: rgba(0, 200, 150, .35) !important; }
        .btn-outline-turf { color: #00c896; border: 1px solid #00c896; border-radius: 50px; }
        .btn-outline-turf:hover { background: #00c896; color: #000; }
        .btn-main.btn-sm { padding: 6px 16px; }

        /* Search filter bar (FR-05) */
        .filter-card { background: #1c1c1c; border: 1px solid #2a2a2a; border-radius: 15px; padding: 20px; }
        .filter-card label { font-size: .8rem; color: #aaa; margin-bottom: 4px; }
        .filter-card .form-control, .filter-card .form-select { background: #121212; color: #e0e0e0; border-color: #333; }

        /* Ratings and badges */
        .stars { color: #ffc107; letter-spacing: 1px; }
        .badge-turf { background: rgba(0, 200, 150, .15); color: #00c896; border: 1px solid rgba(0, 200, 150, .35); font-weight: 500; }
        .arena-card .card-img-wrap { position: relative; }
        .arena-card .card-img-wrap .badge { position: absolute; top: 12px; left: 12px; }

        /* Slot calendar (FR-06): booked and blocked slots are greyed out and struck through, not hidden */
        .date-strip { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; }
        .date-pill { flex: 0 0 auto; text-align: center; min-width: 64px; padding: 8px 10px; border-radius: 12px;
            background: #121212; border: 1px solid #333; color: #ccc; text-decoration: none; line-height: 1.2; }
        .date-pill small { display: block; font-size: .7rem; color: #888; }
        .date-pill.active, .date-pill:hover { border-color: #00c896; color: #00c896; }
        .date-pill.active { background: rgba(0, 200, 150, .12); }
        .slot-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: 10px; }
        .slot-btn { border: 1px solid #00c896; background: transparent; color: #e0e0e0; border-radius: 10px; padding: 10px 6px;
            text-align: center; transition: .2s; width: 100%; }
        .slot-btn small { display: block; color: #00c896; font-size: .75rem; }
        .slot-btn:hover { background: rgba(0, 200, 150, .12); }
        .btn-check:checked + .slot-btn { background: #00c896; color: #000; }
        .btn-check:checked + .slot-btn small { color: #000; }
        .slot-btn.unavailable { border-color: #333; color: #666; text-decoration: line-through; cursor: not-allowed; background: #161616; }
        .slot-btn.unavailable small { color: #555; }
        .slot-legend span { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 4px; vertical-align: middle; }

        /* Gallery */
        .gallery-thumb { width: 100%; height: 90px; object-fit: cover; border-radius: 10px; cursor: pointer; border: 1px solid #2a2a2a; }
        .gallery-thumb:hover { border-color: #00c896; }

        /* Owner dashboard: demand heat map (FR-14) */
        .heatmap { border-collapse: separate; border-spacing: 3px; width: 100%; font-size: .72rem; }
        .heatmap th, .heatmap td { padding: 0 !important; border: none !important; text-align: center; }
        .heatmap thead { background: transparent !important; }
        .heatmap thead th { color: #888 !important; font-weight: 400; }
        .heatmap tr:hover { background: transparent !important; }
        .heatmap td.cell { height: 26px; border-radius: 4px; min-width: 22px; color: #000; }
        .heatmap td.day { color: #aaa; text-align: left; padding-right: 6px !important; white-space: nowrap; }
        .heat-legend span { display: inline-block; width: 16px; height: 12px; border-radius: 3px; vertical-align: middle; }
        .suggestion { background: #161616; border: 1px solid #2a2a2a; border-left: 3px solid #00c896; border-radius: 10px; padding: 12px 14px; }
        .suggestion.low { border-left-color: #f59e0b; }
        .bar { height: 10px; border-radius: 6px; background: #00c896; }
        .bar-track { background: #262626; border-radius: 6px; }

        /* Owner area: sidebar becomes a top bar on small screens (NFR-05, 360 px) */
        .admin-sidebar .logout-btn { display: block; width: 100%; text-align: left; padding: 12px 15px; border-radius: 8px;
            background: none; border: none; color: #dc3545; }
        .admin-sidebar .logout-btn:hover { background: #dc3545; color: #fff; }
        .admin-sidebar a.active { background: #00c896; color: #000; }
        .table-responsive-turf { overflow-x: auto; }
        @media (max-width: 991.98px) {
            .admin-sidebar { position: static; width: 100%; display: flex; flex-wrap: wrap; gap: 6px; padding: 12px; }
            .admin-sidebar h3 { width: 100%; margin-bottom: 8px; }
            .admin-sidebar a, .admin-sidebar .logout-btn { margin: 0; padding: 8px 12px; width: auto; }
            .admin-content { margin-left: 0; width: 100%; padding: 20px 14px; }
            .admin-container { flex-direction: column; }
        }

        /* Chatbot widget (FR-13, Figure 4.12) */
        .chat-fab { position: fixed; right: 22px; bottom: 22px; width: 58px; height: 58px; border-radius: 50%; border: none;
            background: #00c896; color: #000; font-size: 1.6rem; box-shadow: 0 6px 18px rgba(0, 200, 150, .35); z-index: 1050; }
        .chat-fab:hover { background: #00a67d; }
        .chat-panel { position: fixed; right: 22px; bottom: 92px; width: 360px; max-width: calc(100vw - 24px); height: 520px;
            max-height: calc(100vh - 120px); background: #121826; border: 1px solid #2a2a2a; border-radius: 16px; display: none;
            flex-direction: column; overflow: hidden; z-index: 1050; box-shadow: 0 12px 30px rgba(0, 0, 0, .6); }
        .chat-panel.open { display: flex; }
        .chat-head { background: #1a2133; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; }
        .chat-head strong { color: #00c896; }
        .chat-body { flex: 1; overflow-y: auto; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
        .chat-msg { max-width: 85%; padding: 9px 12px; border-radius: 14px; font-size: .9rem; white-space: pre-line; line-height: 1.4; }
        .chat-msg.bot { background: #1a2133; color: #e0e0e0; align-self: flex-start; border-bottom-left-radius: 4px; }
        .chat-msg.me { background: #00c896; color: #000; align-self: flex-end; border-bottom-right-radius: 4px; }
        .chat-actions, .chat-suggestions { display: flex; flex-wrap: wrap; gap: 6px; align-self: flex-start; }
        .chat-actions a { background: #00c896; color: #000; border-radius: 50px; padding: 4px 12px; font-size: .8rem; text-decoration: none; font-weight: 600; }
        .chat-suggestions button { background: transparent; border: 1px solid #00c896; color: #00c896; border-radius: 50px;
            padding: 4px 10px; font-size: .78rem; }
        .chat-suggestions button:hover { background: rgba(0, 200, 150, .15); }
        .chat-input { display: flex; gap: 8px; padding: 10px; border-top: 1px solid #2a2a2a; background: #121826; }
        .chat-input input { flex: 1; background: #1a2133; color: #fff; border: none; border-radius: 50px; padding: 9px 14px; }
        .chat-input button { background: #00c896; border: none; border-radius: 50%; width: 40px; height: 40px; color: #000; }
        .typing { opacity: .6; font-style: italic; }

        /* Legal pages */
        .legal-text h1 { color: #00c896; font-size: 1.8rem; }
        .legal-text h2 { color: #00c896; font-size: 1.2rem; margin-top: 1.4rem; }

        .flash-wrap { width: 50%; margin: 12px auto 0; }
        @media (max-width: 767.98px) { .flash-wrap { width: 94%; } .hero { padding: 70px 0; } .hero h1 { font-size: 2rem; } }
    </style>
    @stack('styles')
</head>

<body>
        @unless (View::hasSection('no_navbar'))
        @include('shared.navbar')
    @endunless

    @if (session('success'))
        <div class="flash-wrap alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('failed'))
        <div class="flash-wrap alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('failed') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @yield('content')

    @unless (View::hasSection('no_footer'))
        <!-- 🏁 Footer -->
        <footer class="footer-section mt-5 pt-5 pb-4">
            <div class="container">
                <div class="row text-center text-md-start">

                    <!-- Brand Column -->
                    <div class="col-md-4 mb-4">
                        <a href="{{ route('welcome') }}" class="navbar-brand">
                            <h2>Turfz</h2>
                        </a>
                        <p class="footer-desc mb-3">
                            Book premium arenas, play on your schedule, and enjoy the best turf experience around you.
                        </p>
                        <div class="d-flex justify-content-center justify-content-md-start gap-3 mt-3">
                            <a href="#" target="_blank" class="social-icon"><i class="bi bi-facebook"></i></a>
                            <a href="#" target="_blank" class="social-icon"><i class="bi bi-instagram"></i></a>
                            <a href="#" target="_blank" class="social-icon"><i class="bi bi-twitter-x"></i></a>
                            <a href="#" target="_blank" class="social-icon"><i class="bi bi-whatsapp"></i></a>
                        </div>
                    </div>

                    <!-- Arena Links -->
                    <div class="col-md-4 mb-4">
                        <h5 class="footer-title">Arenas</h5>
                        <ul class="footer-links">
                            <li><a href="{{ route('showArenas') }}">Browse Arenas</a></li>
                            <li><a href="{{ route('showArenas', ['sort' => 'rating']) }}">Top Rated</a></li>
                            <li><a href="{{ route('showArenas', ['sort' => 'distance']) }}">Near You</a></li>
                            <li><a href="{{ auth()->user()?->isOwner() ? route('addArena') : route('register', ['role' => 'owner']) }}">Become a Host</a></li>
                        </ul>
                    </div>

                    <!-- Support Links -->
                    <div class="col-md-4 mb-4">
                        <h5 class="footer-title">Support</h5>
                        <ul class="footer-links">
                            <li><a href="#" onclick="TurfzChat.open(); return false;">Help Center (chat)</a></li>
                            <li><a href="mailto:{{ config('mail.from.address') }}">Contact Support</a></li>
                            <li><a href="{{ route('terms.show') }}">Terms &amp; Conditions</a></li>
                            <li><a href="{{ route('policy.show') }}">Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>

                <hr class="footer-divider my-4">

                <div class="text-center small">
                    &copy; {{ date('Y') }} Turfz — All Rights Reserved.
                </div>
            </div>
        </footer>
    @endunless

    @include('shared.chatbot')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
