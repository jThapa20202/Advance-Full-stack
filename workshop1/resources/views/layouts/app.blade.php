<!DOCTYPE html>
<html>
<head>
    <title>@yield('title', 'Training Institute')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>
    <nav>
        @auth
            <a href="{{ route('students.index') }}">Students</a> |
            <a href="{{ route('courses.index') }}">Courses</a> |
            <span>{{ auth()->user()->name }}</span>
            @if(auth()->user()->isAdmin())
                <span>Admin</span>
            @endif
            <form action="{{ route('logout') }}" method="POST" style="display:inline">
                @csrf
                <button type="submit">Log out</button>
            </form>
        @endauth
        @guest
            <a href="{{ route('login') }}">Log in</a> |
            <a href="{{ route('register') }}">Register</a>
        @endguest
    </nav>
    <hr>

    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif
    @if(session('error'))
        <p>{{ session('error') }}</p>
    @endif

    @yield('content')
    @stack('scripts')
</body>
</html>
