<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">

        <!-- Brand -->
        <a class="navbar-brand fw-bold text-success" href="{{ route('welcome') }}">
            <h3 class="mb-0">Turfz</h3>
        </a>

        <!-- Toggler -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent"
            aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Collapsible Content -->
        <div class="collapse navbar-collapse align-items-center" id="navbarContent">

            <!-- Left Nav Links -->
            <ul class="navbar-nav me-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link @if (request()->routeIs('welcome', 'dashboard')) active @endif"
                        href="{{ route('welcome') }}">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if (request()->routeIs('showArenas')) active @endif"
                        href="{{ route('showArenas') }}">Arenas</a>
                </li>

                @guest
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('showArenas') }}">Make Booking</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('register', ['role' => 'owner']) }}">Become a Host</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('register') }}">Sign up</a>
                    </li>
                @endguest

                @auth
                    @if (Auth::user()->isPlayer())
                        <li class="nav-item">
                            <a class="nav-link @if (request()->routeIs('viewUserBookings')) active @endif"
                                href="{{ route('viewUserBookings') }}">My Bookings</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('showAdmin') }}">Owner Panel</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('addArena') }}">Add a Turf</a>
                        </li>
                    @endif

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            Profile
                            <img src="{{ Auth::user()->profile_photo_url }}" alt="Profile Photo" class="rounded-circle"
                                style="width: 28px; height: 28px; object-fit: cover;">
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end bg-dark text-light" aria-labelledby="profileDropdown">
                            <li class="px-3 small text-secondary">{{ Auth::user()->isOwner() ? 'Turf owner' : 'Player' }}</li>
                            <li>
                                <a class="nav-link d-flex align-items-center gap-2 px-3" href="{{ route('profile.show') }}">
                                    <span>View Profile</span>
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider bg-light">
                            </li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="nav-link nav-linkdanger px-3 bg-transparent border-0"
                                        onclick="return confirm('Are you sure you want to log out?');">
                                        Log Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @endauth
            </ul>

            
        </div>
    </div>
</nav>
