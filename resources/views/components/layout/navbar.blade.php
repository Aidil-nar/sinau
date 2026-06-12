<header class="fixed top-0 left-0 w-full bg-white/80 backdrop-blur-md border-b border-gray-300 z-50" id="main-navbar">
    <div class="max-w-7xl mx-auto px-4 py-2">
        <div class="flex items-center justify-between h-16 mx-3 md:mx-0">

            <div class="flex items-center gap-16">
                <a href="/" class="inline-flex items-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Sinau Bareng Logo" class="h-12 w-auto mr-2" />
                </a>
            </div>

            <div class="hidden md:flex items-center gap-4 text-indigo-600">
                <a href="/#beranda" class="text-gray-700 hover:text-indigo-600 transition px-3 py-2 font-medium">Beranda</a>
                <a href="/#ai-tools" class="text-gray-700 hover:text-indigo-600 transition px-3 py-2 font-medium">AI Tools</a>
                <a href="/#tentang" class="text-gray-700 hover:text-indigo-600 transition px-3 py-2 font-medium">Tentang</a>
                <a href="/#kontak" class="text-gray-700 hover:text-indigo-600 transition px-3 py-2 font-medium">Kontak</a>

                <div class="h-6 w-px bg-gray-300 mx-2"></div>

                @auth
                    @php $role = auth()->user()->role; @endphp
                    @if($role === 'admin')
                        <a href="/admin" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition font-medium">Dashboard</a>
                    @elseif($role === 'dosen')
                        <a href="{{ route('dosen.dashboard') }}" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition font-medium">Dashboard</a>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition font-medium">Dashboard</a>
                    @endif
                @else
                    <a href="/auth/login" class="text-gray-700 hover:text-indigo-600 transition px-3 py-2 font-medium">Masuk</a>
                    <a href="/auth/register" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition font-medium">
                        Daftar Gratis
                    </a>
                @endauth
            </div>

            <button id="menu-btn" class="md:hidden flex items-center text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>

        </div>
    </div>

    <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-gray-300">
        <div class="px-6 py-4 space-y-3">
            <a href="/#beranda" class="block text-gray-700 font-medium py-2">Beranda</a>
            <a href="/#ai-tools" class="block text-gray-700 font-medium py-2">AI Tools</a>
            <a href="/#tentang" class="block text-gray-700 font-medium py-2">Tentang</a>
            <a href="/#kontak" class="block text-gray-700 font-medium py-2">Kontak</a>
            <hr class="border-gray-200">
            @auth
                @php $role = auth()->user()->role; @endphp
                @if($role === 'admin')
                    <a href="/admin" class="block w-full text-center bg-indigo-600 text-white px-4 py-3 rounded-lg font-medium">Dashboard</a>
                @elseif($role === 'dosen')
                    <a href="{{ route('dosen.dashboard') }}" class="block w-full text-center bg-indigo-600 text-white px-4 py-3 rounded-lg font-medium">Dashboard</a>
                @else
                    <a href="{{ route('user.dashboard') }}" class="block w-full text-center bg-indigo-600 text-white px-4 py-3 rounded-lg font-medium">Dashboard</a>
                @endif
            @else
                <a href="/auth/login" class="block w-full text-center border border-indigo-600 text-indigo-600 px-4 py-3 rounded-lg font-medium">Masuk</a>
                <a href="/auth/register" class="block w-full text-center bg-indigo-600 text-white px-4 py-3 rounded-lg font-medium">Daftar Gratis</a>
            @endauth
        </div>
    </div>
</header>

<script>
    const btn = document.getElementById("menu-btn");
    const menu = document.getElementById("mobile-menu");
    btn?.addEventListener("click", () => {
        menu?.classList.toggle("hidden");
    });
</script>