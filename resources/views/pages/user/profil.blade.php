<x-layout.app_user title="Profil Saya - Sinau Bareng" class="bg-[#E5E5E5]">
    <main class="flex justify-center py-4">
        <div class="w-full max-w-2xl space-y-6">

            <h1 class="text-3xl font-bold text-black">Profil Saya</h1>

            {{-- Alert --}}
            @if(session('success'))
                <div class="bg-green-500 text-white p-4 rounded-2xl shadow-lg flex items-center justify-between">
                    <span class="font-bold">✅ {{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-white/70 hover:text-white font-bold">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-500 text-white p-4 rounded-2xl shadow-lg">
                    <ul class="list-disc list-inside text-sm font-semibold">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Card: Profil Info --}}
            <div class="bg-white rounded-2xl shadow-sm p-8 border border-gray-100">
                <div class="flex flex-col items-center text-center">
                    {{-- Foto Profil --}}
                    <div class="relative mb-4">
                        @if($user->profile_photo)
                            <img src="{{ asset('storage/' . $user->profile_photo) }}" alt="Foto Profil"
                                class="w-24 h-24 rounded-full object-cover border-4 border-indigo-100 shadow-md">
                        @else
                            <div class="w-24 h-24 bg-gradient-to-br from-indigo-500 to-purple-500 rounded-full flex items-center justify-center text-white text-3xl font-black shadow-md border-4 border-indigo-100">
                                {{ strtoupper(substr($user->username, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <h2 class="text-xl font-black text-gray-800">{{ $user->username }}</h2>
                    <p class="text-gray-400 text-sm">{{ $user->email }}</p>

                    {{-- Stats --}}
                    <div class="grid grid-cols-3 gap-4 w-full mt-6">
                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                            <p class="text-2xl font-black text-indigo-600">{{ $totalMateri }}</p>
                            <p class="text-[11px] text-gray-400 font-semibold mt-1">Materi</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                            <p class="text-lg font-black text-green-600">{{ ucfirst($user->role === 'user' ? 'Mahasiswa' : $user->role) }}</p>
                            <p class="text-[11px] text-gray-400 font-semibold mt-1">Peran</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                            <p class="text-sm font-black text-gray-600">{{ $joinedDate->format('d M Y') }}</p>
                            <p class="text-[11px] text-gray-400 font-semibold mt-1">Bergabung</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card: Edit Profil --}}
            <div class="bg-white rounded-2xl shadow-sm p-8 border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-6">Edit Profil</h3>

                <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    {{-- Upload Foto --}}
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Foto Profil</label>
                        <div class="flex items-center gap-4">
                            <div id="photoPreviewContainer">
                                @if($user->profile_photo)
                                    <img id="photoPreview" src="{{ asset('storage/' . $user->profile_photo) }}" alt="Preview"
                                        class="w-16 h-16 rounded-full object-cover border-2 border-gray-200">
                                @else
                                    <div id="photoPreview" class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center text-gray-400 border-2 border-dashed border-gray-300">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1">
                                <label class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold text-sm rounded-xl transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    Pilih Foto
                                    <input type="file" name="profile_photo" id="inputPhoto" accept="image/*" class="hidden">
                                </label>
                                <p class="text-[11px] text-gray-400 mt-1">JPG, PNG, WEBP. Maks 2 MB.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Nama --}}
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Nama Lengkap</label>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-400 focus:border-transparent outline-none font-semibold text-gray-700 transition-all">
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-400 focus:border-transparent outline-none font-semibold text-gray-700 transition-all">
                    </div>

                    {{-- Peran --}}
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Peran</label>
                        <select name="role" required
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-400 focus:border-transparent outline-none font-semibold text-gray-700 transition-all">
                            <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>Mahasiswa / Siswa</option>
                            <option value="dosen" {{ $user->role === 'dosen' ? 'selected' : '' }}>Dosen / Guru</option>
                        </select>
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 bg-gradient-to-r from-indigo-500 to-purple-500 text-white font-bold rounded-xl shadow-lg hover:opacity-90 transition-all active:scale-[0.98]">
                        Simpan Perubahan
                    </button>
                </form>
            </div>

        </div>
    </main>

    <script>
        document.getElementById('inputPhoto').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(ev) {
                const container = document.getElementById('photoPreviewContainer');
                container.innerHTML = `<img id="photoPreview" src="${ev.target.result}" alt="Preview" class="w-16 h-16 rounded-full object-cover border-2 border-indigo-300">`;
            };
            reader.readAsDataURL(file);
        });
    </script>
</x-layout.app_user>
