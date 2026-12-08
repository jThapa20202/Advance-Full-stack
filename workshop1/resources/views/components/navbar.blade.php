<nav class="site-nav">
    @auth
        <a href="{{ route('courses.index') }}">Courses</a> |
        <a href="{{ route('students.index') }}">Students</a>
        <span class="current-user">
            Signed in as <strong>{{ auth()->user()->name }}</strong>
            <span class="user-role">{{ ucfirst(auth()->user()->role) }}</span>
        </span>
        <form method="POST" action="{{ route('logout') }}" style="display: inline">
            @csrf
            <button type="submit">Log Out</button>
        </form>
    @else
        <a href="{{ route('register') }}">Register</a> |
        <a href="{{ route('login') }}">Login</a>
    @endauth
</nav>
