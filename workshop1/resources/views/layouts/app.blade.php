<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Training Institute')</title>
    <link rel="stylesheet" href="{{ asset('css/forms.css') }}">
</head>
<body>
    <div class="site-shell">
        <x-navbar />
        <hr>

        @if(session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif

        <main>
            @yield('content')
        </main>
    </div>
</body>
</html>
