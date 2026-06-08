<?php

namespace App\Http\Controllers;

use App\Models\Log;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', [
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()],
            'foto_profil' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_foto_profil' => 'nullable|boolean',
        ]);

        try {
            $user->nama = $validated['nama'];
            $user->jabatan = $validated['jabatan'];

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            if ($request->boolean('remove_foto_profil') && $user->foto_profil) {
                Storage::disk('public')->delete($user->foto_profil);
                $user->foto_profil = null;
            }

            if ($request->hasFile('foto_profil')) {
                if ($user->foto_profil) {
                    Storage::disk('public')->delete($user->foto_profil);
                }

                $file = $request->file('foto_profil');
                $filename = 'profile_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('profile-photos', $filename, 'public');
                $user->foto_profil = $path;
            }

            $user->save();

            Log::create([
                'user_id' => $user->id,
                'aktivitas' => 'Update Profil',
                'keterangan' => 'User memperbarui data profil',
                'ip_address' => $request->ip(),
            ]);

            return back()->with('success', 'Profil berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal update: ' . $e->getMessage());
        }
    }
}
