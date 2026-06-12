<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sinau Bareng - Platform belajar bersama dengan AI. Bank soal terlengkap, materi kuliah, dan generate soal otomatis menggunakan AI.">
    <title>Sinau Bareng - Platform Belajar Bersama AI</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html { scroll-behavior: smooth; }
        .fade-up { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.16,1,0.3,1); }
        .fade-up.visible { opacity: 1; transform: translateY(0); }
        .float-anim { animation: floatY 3s ease-in-out infinite; }
        @keyframes floatY { 0%,100%{ transform: translateY(0); } 50%{ transform: translateY(-12px); } }
        .gradient-text { background: linear-gradient(135deg, #6366f1, #a78bfa, #6366f1); background-size: 200%; -webkit-background-clip: text; -webkit-text-fill-color: transparent; animation: shimmer 3s ease infinite; }
        @keyframes shimmer { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }
        .card-hover { transition: all 0.4s cubic-bezier(0.16,1,0.3,1); }
        .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 60px rgba(99,102,241,0.15); }
        .blob { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.15; pointer-events: none; }
        .pulse-ring { animation: pulseRing 2s ease-out infinite; }
        @keyframes pulseRing { 0%{box-shadow:0 0 0 0 rgba(99,102,241,0.4)} 70%{box-shadow:0 0 0 15px rgba(99,102,241,0)} 100%{box-shadow:0 0 0 0 rgba(99,102,241,0)} }
        .stat-counter { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased overflow-x-hidden">

<x-layout.navbar />

{{-- ===== HERO ===== --}}
<section id="beranda" class="relative pt-32 pb-20 lg:pt-40 lg:pb-28 overflow-hidden">
    <div class="blob w-96 h-96 bg-indigo-400 -top-20 -left-20"></div>
    <div class="blob w-80 h-80 bg-purple-400 top-40 right-0"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row items-center gap-16">
            <div class="flex-1 text-center lg:text-left fade-up">
                <div class="inline-flex items-center gap-2 bg-indigo-50 border border-indigo-100 rounded-full px-4 py-1.5 mb-6">
                    <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                    <span class="text-sm font-semibold text-indigo-600">Platform Belajar #1 Indonesia</span>
                </div>
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-gray-900 leading-tight tracking-tight">
                    Bank Soal <span class="gradient-text">Terlengkap</span>
                    <br>Untuk Ujianmu
                </h1>
                <p class="mt-6 text-lg text-gray-500 max-w-xl lg:mx-0 mx-auto leading-relaxed">
                    Sinau Bareng adalah platform berbagi materi kuliah dan bank soal yang divalidasi oleh dosen. Belajar, berbagi, dan buat soal latihan otomatis menggunakan <strong class="text-indigo-600">AI</strong>.
                </p>
                <div class="mt-10 flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                    @auth
                        <a href="{{ route('user.dashboard') }}" class="group bg-indigo-600 text-white px-8 py-4 rounded-2xl hover:bg-indigo-700 transition-all font-bold text-lg shadow-lg shadow-indigo-600/30 text-center flex items-center justify-center gap-2 pulse-ring">
                            🚀 Mulai Belajar
                            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </a>
                        <a href="{{ route('generate') }}" class="group border-2 border-gray-200 text-gray-700 px-8 py-4 rounded-2xl hover:border-indigo-400 hover:text-indigo-600 transition-all font-bold text-lg text-center flex items-center justify-center gap-2 bg-white">
                            ⚡ Generate Soal AI
                        </a>
                    @else
                        <a href="/auth/login?redirect={{ urlencode('/student/dashboard') }}" class="group bg-indigo-600 text-white px-8 py-4 rounded-2xl hover:bg-indigo-700 transition-all font-bold text-lg shadow-lg shadow-indigo-600/30 text-center flex items-center justify-center gap-2 pulse-ring">
                            🚀 Mulai Belajar
                            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </a>
                        <a href="/auth/login?redirect={{ urlencode('/student/generate-soal') }}" class="group border-2 border-gray-200 text-gray-700 px-8 py-4 rounded-2xl hover:border-indigo-400 hover:text-indigo-600 transition-all font-bold text-lg text-center flex items-center justify-center gap-2 bg-white">
                            ⚡ Generate Soal AI
                        </a>
                    @endauth
                </div>
            </div>
            <div class="flex-1 fade-up float-anim">
                <img src="{{ asset('images/hero1.png') }}" alt="Hero Illustration" class="w-[75%] max-w-lg mx-auto drop-shadow-2xl">
            </div>
        </div>
    </div>
</section>

{{-- ===== AI TOOLS ===== --}}
<section id="ai-tools" class="py-24 relative">
    <div class="blob w-72 h-72 bg-purple-500 bottom-0 left-10"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16 fade-up">
            <span class="inline-block bg-indigo-50 text-indigo-600 font-bold text-sm px-4 py-1.5 rounded-full mb-4">🤖 AI-Powered</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900">Fitur AI Tools Canggih</h2>
            <p class="mt-4 text-gray-500 max-w-2xl mx-auto text-lg">Manfaatkan kecerdasan buatan untuk mempercepat proses belajarmu</p>
        </div>
        <div class="grid md:grid-cols-3 gap-8">
            {{-- Card 1 --}}
            <div class="card-hover bg-white rounded-2xl p-8 border border-gray-100 shadow-sm fade-up">
                <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-2xl flex items-center justify-center text-white text-2xl mb-6 shadow-lg shadow-indigo-500/25">⚡</div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Generate Soal Otomatis</h3>
                <p class="text-gray-500 leading-relaxed mb-6">Upload materi (PDF, PPT, gambar) dan AI akan membuat soal pilihan ganda, benar/salah, dan isian singkat secara otomatis.</p>
                @auth
                    <a href="{{ route('generate') }}" class="inline-flex items-center gap-2 text-indigo-600 font-semibold hover:gap-3 transition-all">
                        Coba Sekarang <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                @else
                    <a href="/auth/login?redirect={{ urlencode('/student/generate-soal') }}" class="inline-flex items-center gap-2 text-indigo-600 font-semibold hover:gap-3 transition-all">
                        Coba Sekarang <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                @endauth
            </div>
            {{-- Card 2 --}}
            <div class="card-hover bg-white rounded-2xl p-8 border border-gray-100 shadow-sm fade-up">
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl flex items-center justify-center text-white text-2xl mb-6 shadow-lg shadow-emerald-500/25">📄</div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Multi-Format Support</h3>
                <p class="text-gray-500 leading-relaxed mb-6">Mendukung berbagai format file: PDF, PowerPoint (PPT/PPTX), dan gambar (JPG/PNG). Ekstraksi konten otomatis dengan AI.</p>
                <span class="inline-flex items-center gap-2 text-emerald-600 font-semibold">PDF • PPT • PPTX • JPG • PNG</span>
            </div>
            {{-- Card 3 --}}
            <div class="card-hover bg-white rounded-2xl p-8 border border-gray-100 shadow-sm fade-up">
                <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl flex items-center justify-center text-white text-2xl mb-6 shadow-lg shadow-amber-500/25">🎯</div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Kustomisasi Soal</h3>
                <p class="text-gray-500 leading-relaxed mb-6">Pilih jenis soal, atur jumlah, dan tambahkan instruksi khusus. AI akan menyesuaikan output sesuai kebutuhanmu.</p>
                <span class="inline-flex items-center gap-2 text-amber-600 font-semibold">Pilihan Ganda • B/S • Isian</span>
            </div>
        </div>
    </div>
</section>

{{-- ===== TENTANG ===== --}}
<section id="tentang" class="py-24 bg-gradient-to-b from-indigo-50/50 to-white relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row items-center gap-16">
            <div class="flex-1 fade-up">
                <img src="{{ asset('images/ai-tools.png') }}" alt="Tentang Sinau Bareng" class="w-full max-w-md mx-auto rounded-3xl shadow-2xl shadow-indigo-200/40">
            </div>
            <div class="flex-1 fade-up">
                <span class="inline-block bg-indigo-50 text-indigo-600 font-bold text-sm px-4 py-1.5 rounded-full mb-4">💡 Tentang Kami</span>
                <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-6">Platform Belajar Bersama yang Didukung AI</h2>
                <p class="text-gray-500 text-lg leading-relaxed mb-8">
                    <strong class="text-gray-700">Sinau Bareng</strong> hadir untuk membantu mahasiswa Indonesia belajar lebih efektif. Dengan teknologi AI terdepan, kami memungkinkan mahasiswa untuk membuat soal latihan dari materi kuliah secara otomatis, berbagi materi yang divalidasi oleh dosen, dan berkolaborasi dalam belajar.
                </p>
                <div class="space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5">✅</div>
                        <div><h4 class="font-bold text-gray-900">Materi Tervalidasi</h4><p class="text-gray-500 text-sm">Setiap materi diverifikasi oleh dosen untuk menjamin kualitas</p></div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5">🤝</div>
                        <div><h4 class="font-bold text-gray-900">Kolaboratif</h4><p class="text-gray-500 text-sm">Berbagi dan belajar bersama teman-teman sekampus</p></div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center flex-shrink-0 mt-0.5">🧠</div>
                        <div><h4 class="font-bold text-gray-900">AI-Powered</h4><p class="text-gray-500 text-sm">Generate soal otomatis dari materi apapun dengan teknologi AI</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== HOW IT WORKS ===== --}}
<section class="py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16 fade-up">
            <span class="inline-block bg-indigo-50 text-indigo-600 font-bold text-sm px-4 py-1.5 rounded-full mb-4">📋 Cara Kerja</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900">Mudah Digunakan</h2>
            <p class="mt-4 text-gray-500 max-w-2xl mx-auto text-lg">Hanya 3 langkah untuk mulai generate soal</p>
        </div>
        <div class="grid md:grid-cols-3 gap-8">
            <div class="text-center fade-up">
                <div class="w-20 h-20 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-3xl flex items-center justify-center text-white text-3xl font-extrabold mx-auto mb-6 shadow-lg shadow-indigo-500/25">1</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Upload Materi</h3>
                <p class="text-gray-500">Upload file PDF, PPT, atau gambar materi kuliahmu</p>
            </div>
            <div class="text-center fade-up">
                <div class="w-20 h-20 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-3xl flex items-center justify-center text-white text-3xl font-extrabold mx-auto mb-6 shadow-lg shadow-indigo-500/25">2</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Pilih Pengaturan</h3>
                <p class="text-gray-500">Atur jenis soal, jumlah, dan instruksi tambahan</p>
            </div>
            <div class="text-center fade-up">
                <div class="w-20 h-20 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-3xl flex items-center justify-center text-white text-3xl font-extrabold mx-auto mb-6 shadow-lg shadow-indigo-500/25">3</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Generate & Belajar</h3>
                <p class="text-gray-500">AI membuat soal otomatis, tinggal kerjakan dan belajar!</p>
            </div>
        </div>
    </div>
</section>

{{-- ===== CTA ===== --}}
<section class="py-20">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-purple-700 rounded-3xl p-12 md:p-16 text-center text-white relative overflow-hidden fade-up">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_50%,rgba(255,255,255,0.1),transparent)] pointer-events-none"></div>
            <h2 class="text-3xl md:text-4xl font-extrabold mb-4 relative z-10">Siap Mulai Belajar?</h2>
            <p class="text-indigo-200 text-lg mb-8 max-w-xl mx-auto relative z-10">Bergabung sekarang dan rasakan kemudahan belajar dengan AI. Gratis selamanya!</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center relative z-10">
                @auth
                    <a href="{{ route('user.dashboard') }}" class="bg-white text-indigo-700 px-8 py-4 rounded-2xl font-bold text-lg hover:bg-gray-100 transition shadow-lg">🚀 Mulai Belajar</a>
                    <a href="{{ route('generate') }}" class="border-2 border-white/30 text-white px-8 py-4 rounded-2xl font-bold text-lg hover:bg-white/10 transition">⚡ Generate Soal AI</a>
                @else
                    <a href="/auth/register" class="bg-white text-indigo-700 px-8 py-4 rounded-2xl font-bold text-lg hover:bg-gray-100 transition shadow-lg">🚀 Daftar Gratis</a>
                    <a href="/auth/login" class="border-2 border-white/30 text-white px-8 py-4 rounded-2xl font-bold text-lg hover:bg-white/10 transition">Sudah Punya Akun?</a>
                @endauth
            </div>
        </div>
    </div>
</section>

{{-- ===== KONTAK ===== --}}
<section id="kontak" class="py-24 bg-gradient-to-b from-white to-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16 fade-up">
            <span class="inline-block bg-indigo-50 text-indigo-600 font-bold text-sm px-4 py-1.5 rounded-full mb-4">📬 Kontak</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900">Hubungi Kami</h2>
            <p class="mt-4 text-gray-500 max-w-2xl mx-auto text-lg">Punya pertanyaan atau masukan? Jangan ragu untuk menghubungi kami</p>
        </div>
        <div class="grid md:grid-cols-3 gap-8 max-w-4xl mx-auto">
            <div class="card-hover bg-white rounded-2xl p-8 border border-gray-100 shadow-sm text-center fade-up">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4">📧</div>
                <h3 class="font-bold text-gray-900 mb-2">Email</h3>
                <p class="text-gray-500">support@sinaubareng.id</p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 border border-gray-100 shadow-sm text-center fade-up">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4">📍</div>
                <h3 class="font-bold text-gray-900 mb-2">Lokasi</h3>
                <p class="text-gray-500">Indonesia</p>
            </div>
            <div class="card-hover bg-white rounded-2xl p-8 border border-gray-100 shadow-sm text-center fade-up">
                <div class="w-14 h-14 bg-indigo-50 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4">💬</div>
                <h3 class="font-bold text-gray-900 mb-2">Sosial Media</h3>
                <p class="text-gray-500">@sinaubareng</p>
            </div>
        </div>
    </div>
</section>

<x-layout.footer />

{{-- Scroll Animations --}}
<script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));
</script>

</body>
</html>