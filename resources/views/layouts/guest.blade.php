<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Login') | StokKita UMKM</title>
    <link rel="stylesheet" href="/css/app.css">
    @stack('styles')
</head>
<body style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.25rem;background:linear-gradient(135deg,#F8FAFC 0%,#ECFDF5 100%);">
    <main style="width:100%;max-width:430px;">
        @yield('content')
    </main>
    <div id="toast-container" class="toast-container" aria-live="polite"></div>
    <script src="/js/app.js"></script>
    @stack('scripts')
</body>
</html>
