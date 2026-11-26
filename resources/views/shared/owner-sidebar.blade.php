<div class="admin-sidebar">
    <h3>Turfz Owner</h3>

    <a href="{{ route('showAdmin') }}" @class(['active' => request()->routeIs('showAdmin')])><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
    <a href="{{ route('showAdminArenas') }}" @class(['active' => request()->routeIs('showAdminArenas', 'showEditArena', 'slots.index')])><i class="bi bi-grid-3x3-gap me-2"></i>Manage Your Turf(s)</a>
    <a href="{{ route('showAdminBookings') }}" @class(['active' => request()->routeIs('showAdminBookings')])><i class="bi bi-calendar-check me-2"></i>Bookings</a>
    <a href="{{ route('showAdminUsers') }}" @class(['active' => request()->routeIs('showAdminUsers')])><i class="bi bi-people me-2"></i>Customers</a>
    <a href="{{ route('showAdminReports') }}" @class(['active' => request()->routeIs('showAdminReports')])><i class="bi bi-bar-chart me-2"></i>Reports</a>
    <a href="{{ route('showAdminSettings') }}" @class(['active' => request()->routeIs('showAdminSettings')])><i class="bi bi-gear me-2"></i>Settings</a>
    <a href="{{ route('showArenas') }}"><i class="bi bi-house me-2"></i>Back to site</a>
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
        </button>
    </form>
</div>
