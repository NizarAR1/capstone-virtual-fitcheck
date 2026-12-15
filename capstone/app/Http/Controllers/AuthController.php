<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $pengguna = Pengguna::where('email', $credentials['email'])->first();
        if ($pengguna && empty($pengguna->password)) {
            return back()
                ->withErrors(['email' => 'Akun lama ini belum memiliki password. Silakan daftar akun baru di halaman Daftar.'])
                ->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended('/sesi-coba')
                ->with('sukses', 'Selamat datang kembali, ' . Auth::user()->nama . '!');
        }

        return back()
            ->withErrors(['email' => 'Email atau password tidak sesuai.'])
            ->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:pengguna,email',
            'password' => 'required|string|min:6|confirmed',
            'foto_tubuh_upload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:10240',
            'foto_tubuh_base64' => 'nullable|string',
        ], [
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk di halaman Login.',
        ]);

        $pathFotoTubuh = null;
        if ($request->hasFile('foto_tubuh_upload')) {
            $pathFotoTubuh = $request->file('foto_tubuh_upload')->store('profil_tubuh', 'public');
        } elseif ($request->filled('foto_tubuh_base64')) {
            $pathFotoTubuh = $this->simpanFotoBase64($request->foto_tubuh_base64, 'profil_tubuh', 'body_');
        }

        if ($pathFotoTubuh === null) {
            return back()
                ->withErrors(['foto_tubuh_upload' => 'Unggah 1 foto badan utama (atau jepret via kamera) agar bisa langsung mencoba outfit di Studio.'])
                ->withInput($request->except(['password', 'password_confirmation', 'foto_tubuh_base64']));
        }

        $pengguna = Pengguna::create([
            'nama' => trim($request->nama),
            'email' => strtolower(trim($request->email)),
            'password' => Hash::make($request->password),
            'foto_tubuh' => $pathFotoTubuh,
            'role' => 'user',
        ]);

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect('/sesi-coba')
            ->with('sukses', 'Akun berhasil dibuat dan foto badan utama tersimpan! Sekarang Anda bisa langsung menggabungkan baju, celana, sepatu, topi, dan aksesoris.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('sukses', 'Anda telah keluar dari akun.');
    }

    public function showProfile()
    {
        $pengguna = Auth::user();

        return view('profil.index', compact('pengguna'));
    }

    public function updateProfile(Request $request)
    {
        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();

        $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:pengguna,email,' . $pengguna->id,
            'password' => 'nullable|string|min:6|confirmed',
            'foto_tubuh_upload' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:10240',
            'foto_tubuh_base64' => 'nullable|string',
        ]);

        $data = [
            'nama' => trim($request->nama),
            'email' => strtolower(trim($request->email)),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $pathBaru = null;
        if ($request->hasFile('foto_tubuh_upload')) {
            $pathBaru = $request->file('foto_tubuh_upload')->store('profil_tubuh', 'public');
        } elseif ($request->filled('foto_tubuh_base64')) {
            $pathBaru = $this->simpanFotoBase64($request->foto_tubuh_base64, 'profil_tubuh', 'body_');
        }

        if ($pathBaru !== null) {
            if ($pengguna->foto_tubuh && str_contains($pengguna->foto_tubuh, '/')) {
                Storage::disk('public')->delete($pengguna->foto_tubuh);
            }
            $data['foto_tubuh'] = $pathBaru;
        }

        $pengguna->update($data);

        return redirect('/profil')->with('sukses', 'Profil dan foto badan utama berhasil diperbarui.');
    }

    private function simpanFotoBase64(string $base64Data, string $folder, string $prefix = 'body_'): ?string
    {
        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/s', trim($base64Data), $matches)) {
            return null;
        }

        $mimeExt = strtolower($matches[1]);
        $ext = $mimeExt === 'jpeg' ? 'jpg' : $mimeExt;

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) < 100) {
            return null;
        }

        $fileName = $folder . '/' . $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        Storage::disk('public')->put($fileName, $binary);

        return $fileName;
    }
}
