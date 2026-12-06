<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaAkunController extends Controller
{
    /**
     * Tampilkan halaman Manajemen Akun Pengguna (Pending ACC, Aktif, Nonaktif).
     */
    public function index(): View
    {
        $pendingUsers = User::where('status_aktif', 0)
            ->latest('created_at')
            ->get();

        $activeUsers = User::where('status_aktif', 1)
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 WHEN role = 'penjual' THEN 1 ELSE 2 END")
            ->latest('updated_at')
            ->get();

        $inactiveUsers = User::where('status_aktif', 2)
            ->latest('updated_at')
            ->get();

        return view('kelola-akun.index', compact('pendingUsers', 'activeUsers', 'inactiveUsers'));
    }

    /**
     * Tambah akun baru langsung oleh Super Admin (langsung aktif).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'lowercase', 'alpha_dash', 'max:50', 'unique:tigaputri_md_users,username'],
            'email' => ['nullable', 'email', 'max:100', 'unique:tigaputri_md_users,email'],
            'role' => ['required', Rule::in(['penjual', 'super_admin'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf kecil, angka, tanda strip (-), dan garis bawah (_).',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = $validated['email'] ?: ($validated['username'] . '@tigaputri.local');

        User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'email' => $email,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'status_aktif' => 1,
        ]);

        return redirect()->route('kelola-akun.index')
            ->with('success', 'Akun "' . $validated['nama_lengkap'] . '" berhasil ditambahkan dan langsung aktif.');
    }

    /**
     * Setujui (ACC) pendaftaran akun baru menjadi aktif.
     */
    public function approve(User $user): RedirectResponse
    {
        $user->update(['status_aktif' => 1]);

        return redirect()->route('kelola-akun.index')
            ->with('success', 'Akun "' . $user->nama_lengkap . '" berhasil disetujui (ACC) dan kini aktif.');
    }

    /**
     * Tolak pendaftaran akun baru yang masih pending.
     */
    public function reject(User $user): RedirectResponse
    {
        $nama = $user->nama_lengkap;
        $user->delete();

        return redirect()->route('kelola-akun.index')
            ->with('success', 'Pendaftaran akun "' . $nama . '" telah ditolak dan dihapus.');
    }

    /**
     * Perbarui data akun pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'lowercase', 'alpha_dash', 'max:50', Rule::unique('tigaputri_md_users', 'username')->ignore($user->id_user, 'id_user')],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('tigaputri_md_users', 'email')->ignore($user->id_user, 'id_user')],
            'role' => ['required', Rule::in(['penjual', 'super_admin'])],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan pengguna lain.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $data = [
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?: $user->email,
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('kelola-akun.index')
            ->with('success', 'Data akun "' . $user->nama_lengkap . '" berhasil diperbarui.');
    }

    /**
     * Nonaktifkan akses akun pengguna.
     */
    public function deactivate(User $user): RedirectResponse
    {
        if ($user->id_user === Auth::id()) {
            return redirect()->route('kelola-akun.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        $user->update(['status_aktif' => 2]);

        return redirect()->route('kelola-akun.index')
            ->with('success', 'Akun "' . $user->nama_lengkap . '" telah dinonaktifkan.');
    }

    /**
     * Pulihkan akses akun yang sebelumnya dinonaktifkan.
     */
    public function restore(User $user): RedirectResponse
    {
        $user->update(['status_aktif' => 1]);

        return redirect()->route('kelola-akun.index')
            ->with('success', 'Akses akun "' . $user->nama_lengkap . '" berhasil dipulihkan.');
    }
}
