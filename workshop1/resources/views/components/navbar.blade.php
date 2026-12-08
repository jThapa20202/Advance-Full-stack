<nav>
    @auth
        <a href="{{ route('courses.index') }}">Courses</a> |
        <a href="{{ route('students.index') }}">Students</a>
        <form method="POST" action="{{ route('logout') }}" style="display: inline">
            @csrf
            <button type="submit">Log Out</button>
        </form>
    @else
        <a href="{{ route('register') }}">Register</a> |
        <a href="{{ route('login') }}">Login</a>
    @endauth
</nav>
