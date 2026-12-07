<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Mata KUAAT' }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-mata-kuaat.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#f6f3ea] font-sans text-slate-900 antialiased">
    {{ $slot }}

    @livewireScripts
</body>
</html>
