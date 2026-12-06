<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KateringOrder;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    /**
     * Tampilkan halaman riwayat transaksi dengan pencarian, filter, dan paginasi.
     */
    public function index(Request $request)
    {
        // Ambil nilai filter dari form (query string)
        $cari   = $request->input('cari');
        $status = $request->input('status');
        $dari   = $request->input('dari');
        $sampai = $request->input('sampai');

        $orders = KateringOrder::query()
            // Cari di nomor pesanan ATAU nama pemesan
            ->when($cari, function ($query) use ($cari) {
                $query->where(function ($grup) use ($cari) {
                    $grup->where('nomor_pesanan', 'like', "%{$cari}%")
                        ->orWhere('nama_pemesan', 'like', "%{$cari}%");
                });
            })
            ->when($status, fn ($query) => $query->where('status_pesanan', $status))
            ->when($dari, fn ($query) => $query->whereDate('tanggal_kirim', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal_kirim', '<=', $sampai))
            ->latest()                // terbaru dulu (berdasarkan created_at)
            ->paginate(10)            // 10 data per halaman
            ->withQueryString();      // filter tetap terbawa saat pindah halaman

        $daftarStatus = KateringOrder::daftarLabelStatus();

        return view('admin.riwayat.index', compact('orders', 'daftarStatus', 'cari', 'status', 'dari', 'sampai'));
    }

    /**
     * Tampilkan halaman detail satu pesanan katering.
     */
    public function show(KateringOrder $riwayat)
    {
        // Eager load relasi details dan menu di setiap detail agar tidak N+1 query
        $riwayat->load('details.menu');

        // Ambil label status untuk ditampilkan di badge
        $daftarStatus = KateringOrder::daftarLabelStatus();

        return view('admin.riwayat.show', compact('riwayat', 'daftarStatus'));
    }
}
