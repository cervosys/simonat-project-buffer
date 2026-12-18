<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Dashboard') - SIMONAT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Alpine.js untuk fitur toggle sidebar & dropdown -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Chart.js untuk grafik (mis. Riwayat Konsumsi Pakan) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 font-sans antialiased" x-data="{ sidebarOpen: window.innerWidth >= 768 }">

    <div class="flex min-h-screen overflow-hidden">
        <!-- Include Sidebar -->
        @include('layouts.partials.sidebar')

        <!-- Main Content Area -->
        <div class="flex flex-1 flex-col overflow-y-auto p-4 sm:p-6 lg:p-8">
            <!-- Include Navbar -->
            @include('layouts.partials.navbar')

            <!-- Content Utama (Tabel CRUD Akun akan tampil di sini) -->
            <main class="flex-1">
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials.confirm-modal')
    @include('layouts.partials.heartbeat')
</body>
</html>