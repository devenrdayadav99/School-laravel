<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'School ERP') · School ERP</title>
    <link rel="stylesheet" href="{{ asset('css/erp-auth.css') }}">
</head>
<body>
    <main class="page-shell">
        @yield('content')
    </main>
</body>
</html>
