<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMONAT - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="bg-slate-100 min-h-screen flex items-center justify-center p-3 sm:p-4 font-sans antialiased">

    <!-- Container Utama Split 2 Kolom (satu kolom di HP) -->
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden flex flex-col md:flex-row w-full max-w-4xl min-h-[480px] md:h-[500px]">

        <!-- Kolom Kiri: Gambar Akuarium -->
        <div class="hidden md:block md:w-1/2 relative">
            <img src="{{ asset('img/ikanwp.png') }}"
                alt="Aquarium"
                class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-blue-900/10"></div>
        </div>

        <!-- Kolom Kanan: Form Login -->
        <div class="w-full md:w-1/2 flex-1 p-5 sm:p-8 flex flex-col justify-between items-center text-center">

            <div class="w-full my-auto max-w-xs py-4 md:py-0">
                <!-- Logo SIMONAT -->
                <div class="flex flex-col items-center mb-6 sm:mb-8">
                    <img src="{{ asset('img/rmv-logobiru.png') }}"
                        alt="Logo SIMONAT"
                        class="w-16 h-16 object-contain mb-2">

                    <h1 class="text-2xl font-black text-blue-900 tracking-wider">SIMONAT</h1>
                </div>

                <!-- Pesan Error / Status -->
                @if (session('error'))
                    <div class="mb-4 p-3 text-xs text-red-800 bg-red-100 rounded-lg text-left">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- Form Login -->
                <form action="{{ route('login.post') }}" method="POST" class="space-y-4 text-left">
                    @csrf

                    <!-- Input Username -->
                    <div>
                        <label class="block text-xs font-bold text-blue-900 mb-1">Username</label>
                        <div class="flex items-center border-2 border-blue-900 rounded-md overflow-hidden bg-white">
                            <div class="bg-blue-900 text-white p-2.5 px-3 shrink-0">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <input type="text"
                                name="username"
                                value="{{ old('username') }}"
                                required
                                placeholder="masukan username anda"
                                class="w-full min-w-0 px-3 py-2 text-sm text-slate-700 focus:outline-none placeholder-slate-400">
                        </div>
                        @error('username')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Input Password -->
                    <div>
                        <label class="block text-xs font-bold text-blue-900 mb-1">Password</label>
                        <div class="flex items-center border-2 border-blue-900 rounded-md overflow-hidden bg-white">
                            <div class="bg-blue-900 text-white p-2.5 px-3 shrink-0">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <input type="password"
                                name="password"
                                required
                                placeholder="masukan password anda"
                                class="w-full min-w-0 px-3 py-2 text-sm text-slate-700 focus:outline-none placeholder-slate-400">
                        </div>
                        @error('password')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tombol Login -->
                    <button type="submit"
                        class="w-full bg-blue-900 hover:bg-blue-950 text-white font-bold py-2.5 rounded-md shadow-md transition duration-200 text-sm tracking-wider uppercase mt-2">
                        LOGIN
                    </button>
                </form>
            </div>

            <!-- Footer Copyright -->
            <p class="text-[11px] text-slate-400 mt-4 md:mt-0">
                &copy; 2026 SIMONAT. All Right Reserved
            </p>
        </div>

    </div>

</body>

</html>