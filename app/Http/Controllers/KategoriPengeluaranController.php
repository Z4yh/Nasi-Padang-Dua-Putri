<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\KategoriPengeluaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriPengeluaranController extends Controller
{
    /**
     * Tampilkan form tambah kategori catat pengeluaran.
     */
    public function create(): View
    {
        $nextUrutan = ((int) KategoriPengeluaran::max('urutan')) + 1;

        return view('kategori-pengeluaran.create', compact('nextUrutan'));
    }

    /**
     * Simpan kategori catat pengeluaran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori_pengeluaran' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tigaputri_md_kategori_pengeluaran', 'nama_kategori_pengeluaran'),
            ],
            'kelompok_kas' => [
                'required',
                'string',
                Rule::in([
                    KategoriPengeluaran::KELOMPOK_PASAR_SUBUH,
                    KategoriPengeluaran::KELOMPOK_OPERASIONAL,
                ]),
            ],
            'wajib_catatan' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'status_aktif' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'nama_kategori_pengeluaran.required' => 'Nama kategori pengeluaran wajib diisi.',
            'nama_kategori_pengeluaran.max' => 'Nama kategori pengeluaran maksimal 100 karakter.',
            'nama_kategori_pengeluaran.unique' => 'Nama kategori pengeluaran tersebut sudah terdaftar.',
            'kelompok_kas.required' => 'Kelompok laporan arus kas wajib dipilih.',
            'kelompok_kas.in' => 'Kelompok laporan arus kas tidak valid.',
            'urutan.integer' => 'Urutan tampilan harus berupa angka bulat.',
            'urutan.min' => 'Urutan tampilan minimal 0.',
        ]);

        $kategori = KategoriPengeluaran::create([
            'nama_kategori_pengeluaran' => trim($validated['nama_kategori_pengeluaran']),
            'kelompok_kas' => $validated['kelompok_kas'],
            'wajib_catatan' => $request->boolean('wajib_catatan'),
            'urutan' => $validated['urutan'] ?? (((int) KategoriPengeluaran::max('urutan')) + 1),
            'status_aktif' => isset($validated['status_aktif']) ? (int) $validated['status_aktif'] : 1,
        ]);

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori pengeluaran "' . $kategori->nama_kategori_pengeluaran . '" berhasil ditambahkan.');
    }

    /**
     * Tampilkan form edit kategori catat pengeluaran.
     */
    public function edit(KategoriPengeluaran $kategoriPengeluaran): View
    {
        return view('kategori-pengeluaran.edit', compact('kategoriPengeluaran'));
    }

    /**
     * Perbarui data kategori catat pengeluaran.
     */
    public function update(Request $request, KategoriPengeluaran $kategoriPengeluaran): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori_pengeluaran' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tigaputri_md_kategori_pengeluaran', 'nama_kategori_pengeluaran')
                    ->ignore($kategoriPengeluaran->id_kategori_pengeluaran, 'id_kategori_pengeluaran'),
            ],
            'kelompok_kas' => [
                'required',
                'string',
                Rule::in([
                    KategoriPengeluaran::KELOMPOK_PASAR_SUBUH,
                    KategoriPengeluaran::KELOMPOK_OPERASIONAL,
                ]),
            ],
            'wajib_catatan' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'status_aktif' => ['nullable', 'integer', 'in:0,1'],
        ], [
            'nama_kategori_pengeluaran.required' => 'Nama kategori pengeluaran wajib diisi.',
            'nama_kategori_pengeluaran.max' => 'Nama kategori pengeluaran maksimal 100 karakter.',
            'nama_kategori_pengeluaran.unique' => 'Nama kategori pengeluaran tersebut sudah terdaftar.',
            'kelompok_kas.required' => 'Kelompok laporan arus kas wajib dipilih.',
            'kelompok_kas.in' => 'Kelompok laporan arus kas tidak valid.',
            'urutan.integer' => 'Urutan tampilan harus berupa angka bulat.',
            'urutan.min' => 'Urutan tampilan minimal 0.',
        ]);

        $targetStatus = isset($validated['status_aktif'])
            ? (int) $validated['status_aktif']
            : (int) $kategoriPengeluaran->status_aktif;

        if (
            $targetStatus === 0
            && (int) $kategoriPengeluaran->status_aktif === 1
            && KategoriPengeluaran::where('status_aktif', 1)->count() <= 1
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Minimal harus ada 1 kategori pengeluaran yang berstatus Aktif.');
        }

        $kategoriPengeluaran->update([
            'nama_kategori_pengeluaran' => trim($validated['nama_kategori_pengeluaran']),
            'kelompok_kas' => $validated['kelompok_kas'],
            'wajib_catatan' => $request->boolean('wajib_catatan'),
            'urutan' => $validated['urutan'] ?? $kategoriPengeluaran->urutan,
            'status_aktif' => $targetStatus,
        ]);

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori pengeluaran "' . $kategoriPengeluaran->nama_kategori_pengeluaran . '" berhasil diperbarui.');
    }

    /**
     * Ubah status aktif / nonaktif kategori pengeluaran secara cepat dari tabel Master Data.
     */
    public function toggleStatus(KategoriPengeluaran $kategoriPengeluaran): RedirectResponse
    {
        $isCurrentlyActive = (int) $kategoriPengeluaran->status_aktif === 1;

        if ($isCurrentlyActive && KategoriPengeluaran::where('status_aktif', 1)->count() <= 1) {
            return redirect()
                ->route('kategori-menu.index')
                ->with('error', 'Minimal harus ada 1 kategori pengeluaran yang berstatus Aktif.');
        }

        $newStatus = $isCurrentlyActive ? 0 : 1;
        $kategoriPengeluaran->update(['status_aktif' => $newStatus]);

        $statusLabel = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori pengeluaran "' . $kategoriPengeluaran->nama_kategori_pengeluaran . '" berhasil ' . $statusLabel . '.');
    }

    /**
     * Hapus kategori pengeluaran bila belum pernah dipakai oleh catatan pengeluaran.
     */
    public function destroy(KategoriPengeluaran $kategoriPengeluaran): RedirectResponse
    {
        $expensesCount = $kategoriPengeluaran->kode_kategori
            ? Expense::withTrashed()->where('category', $kategoriPengeluaran->kode_kategori)->count()
            : 0;
        $legacyCount = $kategoriPengeluaran->pengeluaran()->count();
        $totalUsed = $expensesCount + $legacyCount;

        if ($totalUsed > 0) {
            return redirect()
                ->route('kategori-menu.index')
                ->with(
                    'error',
                    'Kategori pengeluaran "' . $kategoriPengeluaran->nama_kategori_pengeluaran . '" tidak dapat dihapus karena masih digunakan pada ' . $totalUsed . ' catatan pengeluaran. Nonaktifkan statusnya jika tidak ingin ditampilkan lagi.'
                );
        }

        if ((int) $kategoriPengeluaran->status_aktif === 1 && KategoriPengeluaran::where('status_aktif', 1)->count() <= 1) {
            return redirect()
                ->route('kategori-menu.index')
                ->with('error', 'Kategori pengeluaran terakhir yang aktif tidak dapat dihapus.');
        }

        $nama = $kategoriPengeluaran->nama_kategori_pengeluaran;
        $kategoriPengeluaran->delete();

        return redirect()
            ->route('kategori-menu.index')
            ->with('success', 'Kategori pengeluaran "' . $nama . '" berhasil dihapus.');
    }
}
