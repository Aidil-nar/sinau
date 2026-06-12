<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Materi;

class ProfilController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $totalMateri = Materi::where('user_id', $user->id)->count();
        $joinedDate = $user->created_at;

        return view('pages.user.profil', compact('user', 'totalMateri', 'joinedDate'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'username'      => 'required|string|max:255|unique:users,username,' . $user->id,
            'email'         => 'required|email|unique:users,email,' . $user->id,
            'role'          => 'required|in:user,dosen',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'username.required'     => 'Nama tidak boleh kosong.',
            'username.unique'       => 'Nama pengguna sudah digunakan.',
            'email.required'        => 'Email tidak boleh kosong.',
            'email.unique'          => 'Email sudah digunakan.',
            'role.required'         => 'Peran harus dipilih.',
            'profile_photo.image'   => 'File harus berupa gambar.',
            'profile_photo.max'     => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user->username = $request->username;
        $user->email = $request->email;
        $user->role = $request->role;

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            // Hapus foto lama jika ada
            if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $path = $request->file('profile_photo')->store('profile_photos', 'public');
            $user->profile_photo = $path;
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui!');
    }
}
