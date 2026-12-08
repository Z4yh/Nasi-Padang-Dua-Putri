<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KateringOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller untuk halaman Buku Pesanan Katering (admin).
 *
 * Isi controller ini:
 * - index, store, update          : tampilan dan pencatatan pesanan
 * - updateStatus, markCompleted   : alur status pesanan (bagian Anggota 4 / W6)
 * - confirmPayment                : pencatatan DP dan pelunasan
 * - archive, restore              : arsip pesanan
 * - nota, exportPdf, exportCsv    : cetak dan ekspor data
 */
class KateringController extends Controller
{
    /**
     * Tampilkan halaman Buku Pesanan Katering.
     * Parameter tab (semua / terdekat / selesai / arsip) menentukan data yang tampil.
     * Jika tabel masih kosong, tampilkan 4 data contoh agar desain tetap terlihat.
     */
    public function index(Request $request): View
    {
        // Tab yang sedang dipilih, default "semua"
        $tab = $request->query('tab', 'semua');

        // Jika database masih kosong, tampilkan 4 kartu preview sesuai desain UI
        if (KateringOrder::count() === 0) {
            // Data contoh (tidak disimpan ke database)
            $allOrders = collect([
                new KateringOrder([
                    'id_katering' => 1,
                    'nomor_pesanan' => '#ORD-081',
                    'nama_pemesan' => 'Bpk. Hendra',
                    'nama_paket' => 'Paket Nasi Rendang Komplit',
                    'tanggal_kirim' => today()->toDateString(),
                    'jam_kirim' => '11:30:00',
                    'alamat_pengiriman' => 'Kantor Bapenda, Jl. Pemda No. 12',
                    'metode_antar' => 'Diantar via Kurir Pick-up',
                    'catatan_dapur' => 'Minta sambal ijo dipisah per bungkus & sendok plastik steril, tanpa jengkol.',
                    'total_boks_pesan' => 80,
                    'total_boks_bonus' => 2,
                    'total_tagihan' => 2240000,
                    'nominal_dp' => 1000000,
                    'sisa_tagihan' => 1240000,
                    'metode_bayar' => 'transfer',
                    'status_pesanan' => 'diproses',
                ]),
                new KateringOrder([
                    'id_katering' => 2,
                    'nomor_pesanan' => '#ORD-082',
                    'nama_pemesan' => 'Ibu Hj. Fatimah',
                    'nama_paket' => 'Paket Nasi Ayam Pop & Gulai Tunjang',
                    'tanggal_kirim' => today()->toDateString(),
                    'jam_kirim' => '16:00:00',
                    'alamat_pengiriman' => 'Masjid Raya Baitul Makmur, Sukatanah',
                    'metode_antar' => 'Diantar',
                    'catatan_dapur' => 'Kuah gulai tunjang dibuat kental bumbu terpisah, sambal ijo tidak terlalu pedas.',
                    'total_boks_pesan' => 60,
                    'total_boks_bonus' => 2,
                    'total_tagihan' => 1680000,
                    'nominal_dp' => 0,
                    'sisa_tagihan' => 1680000,
                    'metode_bayar' => 'cod',
                    'status_pesanan' => 'menunggu_dp',
                ]),
                new KateringOrder([
                    'id_katering' => 3,
                    'nomor_pesanan' => '#ORD-080',
                    'nama_pemesan' => 'CV. Sumber Rezeki (Pak Danang)',
                    'nama_paket' => 'Paket Nasi Gulai Kakap Super',
                    'tanggal_kirim' => today()->toDateString(),
                    'jam_kirim' => '12:45:00',
                    'alamat_pengiriman' => 'Kawasan Industri Jababeka 2, Cikarang',
                    'metode_antar' => 'Diantar',
                    'info_kurir' => 'Kang Asep Pick-up Box (Plat B 4812 FOO).',
                    'catatan_dapur' => 'Nota rangkap 2 berkop Tiga Putri dibawa kurir.',
                    'total_boks_pesan' => 40,
                    'total_boks_bonus' => 0,
                    'total_tagihan' => 1800000,
                    'nominal_dp' => 1800000,
                    'sisa_tagihan' => 0,
                    'metode_bayar' => 'transfer',
                    'status_pesanan' => 'siap_kirim',
                ]),
                new KateringOrder([
                    'id_katering' => 4,
                    'nomor_pesanan' => '#ORD-079',
                    'nama_pemesan' => 'Bpk. Rahmat',
                    'nama_paket' => 'Paket Nasi Rendang Spesial & Ayam Gulai',
                    'tanggal_kirim' => today()->subDay()->toDateString(),
                    'jam_kirim' => '12:00:00',
                    'alamat_pengiriman' => 'Perumahan Grand Cikarang Asri Blok C-12',
                    'metode_antar' => 'Terkirim & Diterima',
                    'bukti_selesai' => 'Makanan tiba pukul 11.45 WIB, diterima Ibu Rahmat, nota bertanda tangan.',
                    'total_boks_pesan' => 75,
                    'total_boks_bonus' => 2,
                    'total_tagihan' => 2100000,
                    'nominal_dp' => 2100000,
                    'sisa_tagihan' => 0,
                    'metode_bayar' => 'cod',
                    'status_pesanan' => 'selesai',
                ]),
            ]);

            // Pilih data contoh sesuai tab yang aktif
            $orders = match ($tab) {
                'terdekat' => $allOrders->where('status_pesanan', '!=', 'selesai')->values(),
                'selesai' => $allOrders->where('status_pesanan', 'selesai')->values(),
                'arsip' => collect(),
                default => $allOrders,
            };

            return view('admin.katering.index', [
                'orders' => $orders,
                'tab' => $tab,
                'counts' => [
                    'semua' => $allOrders->count(),
                    'terdekat' => $allOrders->where('status_pesanan', '!=', 'selesai')->count(),
                    'selesai' => $allOrders->where('status_pesanan', 'selesai')->count(),
                    'arsip' => 0,
                ],
                'todayOrderCount' => 3,
                'todayBoxCount' => 210,
                'totalReceivables' => 2450000,
            ]);
        }

        // Ambil data asli dari database jika sudah terisi
        // Pesanan yang dikirim hari ini (kecuali yang diarsipkan)
        $todayOrders = KateringOrder::whereDate('tanggal_kirim', today())
            ->where('status_pesanan', '!=', 'diarsipkan')
            ->get();

        // Ringkasan hari ini: jumlah pesanan dan total boks (pesan + bonus)
        $todayOrderCount = $todayOrders->count();
        $todayBoxCount = $todayOrders->sum(fn ($o) => (int) $o->total_boks_pesan + (int) $o->total_boks_bonus);

        // Total piutang: jumlah sisa tagihan dari pesanan yang belum lunas
        $totalReceivables = KateringOrder::where('status_pesanan', '!=', 'diarsipkan')
            ->where('sisa_tagihan', '>', 0)
            ->sum('sisa_tagihan');

        // Angka di samping nama tab
        $counts = [
            'semua' => KateringOrder::where('status_pesanan', '!=', 'diarsipkan')->count(),
            'terdekat' => KateringOrder::whereNotIn('status_pesanan', ['selesai', 'diarsipkan'])->count(),
            'selesai' => KateringOrder::where('status_pesanan', 'selesai')->count(),
            'arsip' => KateringOrder::where('status_pesanan', 'diarsipkan')->count(),
        ];

        // Susun query sesuai tab yang dipilih
        if ($tab === 'arsip') {
            // Tab Arsip: hanya pesanan yang diarsipkan, terbaru di atas
            $query = KateringOrder::query()
                ->where('status_pesanan', 'diarsipkan')
                ->orderByDesc('tanggal_kirim')
                ->orderByDesc('updated_at');
        } else {
            // Tab lain: semua pesanan kecuali yang diarsipkan
            $query = KateringOrder::query()->where('status_pesanan', '!=', 'diarsipkan');

            if ($tab === 'terdekat') {
                // Terdekat & Aktif: belum selesai, diurutkan dari jadwal terdekat
                $query->where('status_pesanan', '!=', 'selesai')->orderBy('tanggal_kirim')->orderBy('jam_kirim');
            } elseif ($tab === 'selesai') {
                // Selesai: pesanan yang sudah tuntas, terbaru di atas
                $query->where('status_pesanan', 'selesai')->orderByDesc('tanggal_kirim');
            } else {
                // Semua: pesanan selesai ditaruh di bawah, sisanya urut tanggal kirim
                $query->orderByRaw("CASE WHEN status_pesanan = 'selesai' THEN 1 ELSE 0 END ASC")->orderBy('tanggal_kirim');
            }
        }

        $orders = $query->get();

        return view('admin.katering.index', compact(
            'orders', 'tab', 'counts', 'todayOrderCount', 'todayBoxCount', 'totalReceivables'
        ));
    }

    /**
     * Simpan pesanan katering baru.
     * Alurnya: validasi form, hitung sisa tagihan (total dikurangi DP),
     * tentukan status awal (ada DP = diproses, tanpa DP = menunggu_dp),
     * buat nomor pesanan otomatis, simpan bukti bayar jika ada,
     * lalu arahkan ke halaman nota.
     */
    public function store(Request $request): RedirectResponse
    {
        // Validasi isian form pesanan
        $validated = $request->validate([
            'nama_pemesan' => 'required|string|max:255',
            'no_whatsapp' => 'nullable|string|max:30',
            'nama_paket' => 'required|string|max:255',
            'total_boks_pesan' => 'required|integer|min:1',
            'total_boks_bonus' => 'nullable|integer|min:0',
            'harga_satuan' => 'nullable|numeric|min:0',
            'ongkos_kirim' => 'nullable|numeric|min:0',
            'tanggal_kirim' => 'required|date',
            'jam_kirim' => 'required',
            'alamat_pengiriman' => 'nullable|string',
            'metode_antar' => 'required|string|max:100',
            'info_kurir' => 'nullable|string|max:255',
            'catatan_dapur' => 'nullable|string',
            'total_tagihan' => 'required|numeric|min:0',
            'nominal_dp' => 'nullable|numeric|min:0',
            'metode_bayar' => 'nullable|in:transfer,cod',
            'bukti_bayar' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        // Nilai bawaan: kalau alamat kosong, isi sesuai metode antar
        $metodeAntar = $validated['metode_antar'] ?? 'Diantar';
        $alamat = !empty($validated['alamat_pengiriman'])
            ? $validated['alamat_pengiriman']
            : ($metodeAntar === 'Diambil' ? 'Ambil Langsung di Rumah Makan Padang Tiga Putri' : '-');
        // Metode bayar bawaan: COD
        $metodeBayar = !empty($validated['metode_bayar'])
            ? $validated['metode_bayar']
            : 'cod';

        // Hitung sisa tagihan dan tentukan status awal pesanan
        $totalTagihan = (float) $validated['total_tagihan'];
        $nominalDp = (float) ($validated['nominal_dp'] ?? 0);
        $sisaTagihan = max(0, $totalTagihan - $nominalDp);
        $statusPesanan = $nominalDp > 0 ? 'diproses' : 'menunggu_dp';

        // Buat nomor pesanan otomatis (#ORD-xxx) dari nomor pesanan terakhir
        $lastCode = KateringOrder::orderByDesc('id_katering')->value('nomor_pesanan');
        $lastNumber = $lastCode ? (int) preg_replace('/\D/', '', $lastCode) : 83;
        $nomorPesanan = '#ORD-' . str_pad((string) ($lastNumber + 1), 3, '0', STR_PAD_LEFT);

        // Simpan file bukti bayar (kalau ada) di disk public
        $buktiPath = $request->hasFile('bukti_bayar')
            ? $request->file('bukti_bayar')->store('bukti-katering', 'public')
            : null;

        // Data utama yang pasti ada di tabel
        $data = [
            'nomor_pesanan' => $nomorPesanan,
            'id_user' => auth()->id(),
            'nama_pemesan' => $validated['nama_pemesan'],
            'no_whatsapp' => $validated['no_whatsapp'] ?? '-',
            'tanggal_kirim' => $validated['tanggal_kirim'],
            'jam_kirim' => $validated['jam_kirim'],
            'total_boks_pesan' => $validated['total_boks_pesan'],
            'total_boks_bonus' => $validated['total_boks_bonus'] ?? 0,
            'total_tagihan' => $totalTagihan,
            'nominal_dp' => $nominalDp,
            'sisa_tagihan' => $sisaTagihan,
            'bukti_bayar' => $buktiPath,
            'status_pesanan' => $statusPesanan,
        ];

        // Kolom tambahan (opsional)
        $optionalCols = [
            'nama_paket' => $validated['nama_paket'],
            'alamat_pengiriman' => $alamat,
            'metode_antar' => $metodeAntar,
            'info_kurir' => $validated['info_kurir'] ?? null,
            'catatan_dapur' => $validated['catatan_dapur'] ?? null,
            'harga_satuan' => $validated['harga_satuan'] ?? 0,
            'ongkos_kirim' => $validated['ongkos_kirim'] ?? 0,
            'metode_bayar' => $metodeBayar,
        ];

        // Kolom opsional hanya diisi kalau kolomnya memang ada di tabel,
        // supaya aplikasi tetap jalan walau struktur tabel berbeda
        foreach ($optionalCols as $col => $val) {
            if (Schema::hasColumn('tigaputri_md_katering_order', $col)) {
                $data[$col] = $val;
            }
        }

        $order = KateringOrder::create($data);

        // Setelah simpan, arahkan ke halaman nota pesanan baru
        return redirect()->route('katering.nota', $order)
            ->with('success', 'Pesanan Berhasil Disimpan!');
    }

    /**
     * Perbarui data pesanan (bukan statusnya).
     * Validasi sama seperti store(), sisa tagihan dihitung ulang,
     * dan bukti bayar lama dipertahankan jika tidak ada file baru.
     */
    public function update(Request $request, KateringOrder $kateringOrder): RedirectResponse
    {
        // Validasi isian form (aturan sama seperti store)
        $validated = $request->validate([
            'nama_pemesan' => 'required|string|max:255',
            'no_whatsapp' => 'nullable|string|max:30',
            'nama_paket' => 'required|string|max:255',
            'total_boks_pesan' => 'required|integer|min:1',
            'total_boks_bonus' => 'nullable|integer|min:0',
            'harga_satuan' => 'nullable|numeric|min:0',
            'ongkos_kirim' => 'nullable|numeric|min:0',
            'tanggal_kirim' => 'required|date',
            'jam_kirim' => 'required',
            'alamat_pengiriman' => 'nullable|string',
            'metode_antar' => 'required|string|max:100',
            'info_kurir' => 'nullable|string|max:255',
            'catatan_dapur' => 'nullable|string',
            'total_tagihan' => 'required|numeric|min:0',
            'nominal_dp' => 'nullable|numeric|min:0',
            'metode_bayar' => 'nullable|in:transfer,cod',
            'bukti_bayar' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        // Nilai bawaan untuk alamat dan metode bayar
        $metodeAntar = $validated['metode_antar'] ?? 'Diantar';
        $alamat = !empty($validated['alamat_pengiriman'])
            ? $validated['alamat_pengiriman']
            : ($metodeAntar === 'Diambil' ? 'Ambil Langsung di Rumah Makan Padang Tiga Putri' : '-');
        $metodeBayar = !empty($validated['metode_bayar'])
            ? $validated['metode_bayar']
            : 'cod';

        // Hitung ulang sisa tagihan
        $totalTagihan = (float) $validated['total_tagihan'];
        $nominalDp = (float) ($validated['nominal_dp'] ?? 0);
        $sisaTagihan = max(0, $totalTagihan - $nominalDp);

        // Pakai file bukti baru kalau ada, kalau tidak pertahankan yang lama
        $buktiPath = $request->hasFile('bukti_bayar')
            ? $request->file('bukti_bayar')->store('bukti-katering', 'public')
            : $kateringOrder->bukti_bayar;

        // Data utama yang diperbarui (status_pesanan tidak diubah di sini)
        $data = [
            'nama_pemesan' => $validated['nama_pemesan'],
            'no_whatsapp' => $validated['no_whatsapp'] ?? $kateringOrder->no_whatsapp,
            'tanggal_kirim' => $validated['tanggal_kirim'],
            'jam_kirim' => $validated['jam_kirim'],
            'total_boks_pesan' => $validated['total_boks_pesan'],
            'total_boks_bonus' => $validated['total_boks_bonus'] ?? 0,
            'total_tagihan' => $totalTagihan,
            'nominal_dp' => $nominalDp,
            'sisa_tagihan' => $sisaTagihan,
            'bukti_bayar' => $buktiPath,
        ];

        // Kolom tambahan (opsional)
        $optionalCols = [
            'nama_paket' => $validated['nama_paket'],
            'alamat_pengiriman' => $alamat,
            'metode_antar' => $metodeAntar,
            'info_kurir' => $validated['info_kurir'] ?? null,
            'catatan_dapur' => $validated['catatan_dapur'] ?? null,
            'harga_satuan' => $validated['harga_satuan'] ?? 0,
            'ongkos_kirim' => $validated['ongkos_kirim'] ?? 0,
            'metode_bayar' => $metodeBayar,
        ];

        // Kolom opsional hanya diisi kalau kolomnya memang ada di tabel
        foreach ($optionalCols as $col => $val) {
            if (Schema::hasColumn('tigaputri_md_katering_order', $col)) {
                $data[$col] = $val;
            }
        }

        $kateringOrder->update($data);

        return redirect()->route('katering.index')
            ->with('success', "Data pesanan {$kateringOrder->nomor_pesanan} berhasil diperbarui.");
    }

    /**
     * Ubah status pesanan lewat dropdown di halaman Katering.
     * Hanya Kasir dan Pemilik, dan hanya ke status yang diizinkan
     * oleh KateringOrder::statusBerikutnya() (aturan alur status).
     */
    public function updateStatus(Request $request, KateringOrder $kateringOrder): RedirectResponse
    {
        // 1. Otorisasi: Hanya Kasir (penjual) dan Pemilik (super_admin) yang boleh mengubah status
        $user = auth()->user();
        if (! $user || (! $user->isPenjual() && ! $user->isSuperAdmin())) {
            abort(403, 'Akses ditolak. Hanya Kasir dan Pemilik yang dapat mengubah status pesanan.');
        }

        // 2. Ambil daftar status yang diizinkan dari model KateringOrder
        $allowedStatuses = $kateringOrder->statusBerikutnya();
        $daftarLabel = KateringOrder::daftarLabelStatus();

        // Jika status sudah terkunci (selesai / dibatalkan)
        if (empty($allowedStatuses)) {
            $labelSekarang = $daftarLabel[$kateringOrder->status_pesanan] ?? $kateringOrder->status_pesanan;

            return back()->with('error', "Pesanan {$kateringOrder->nomor_pesanan} sudah berstatus '{$labelSekarang}' dan tidak dapat diubah lagi.");
        }

        // 3. Validasi status_pesanan menggunakan daftar status yang diizinkan oleh model
        // (validasi di server, supaya aturan tidak bisa dilewati dengan request manual)
        $validated = $request->validate([
            'status_pesanan' => ['required', 'string', Rule::in($allowedStatuses)],
        ], [
            'status_pesanan.in' => "Perubahan status ke opsi yang dipilih tidak diizinkan untuk pesanan {$kateringOrder->nomor_pesanan}.",
        ]);

        // 4. Update status pesanan di database
        $kateringOrder->update([
            'status_pesanan' => $validated['status_pesanan'],
        ]);

        // Ubah nilai status ke label bahasa Indonesia untuk pesan sukses
        $labelBaru = $daftarLabel[$validated['status_pesanan']] ?? $validated['status_pesanan'];

        return back()->with('success', "Status pesanan {$kateringOrder->nomor_pesanan} berhasil diubah menjadi {$labelBaru}.");
    }

    /**
     * Catat pembayaran pesanan.
     * action "lunas": tagihan ditandai lunas.
     * Selain itu: konfirmasi DP, sisa tagihan dihitung ulang, dan pesanan
     * berstatus menunggu_dp otomatis berubah menjadi diproses.
     */
    public function confirmPayment(Request $request, KateringOrder $kateringOrder): RedirectResponse
    {
        // Tombol "Lunas": DP disamakan dengan total tagihan, sisa menjadi 0
        if ($request->input('action') === 'lunas') {
            $kateringOrder->update([
                'nominal_dp' => $kateringOrder->total_tagihan,
                'sisa_tagihan' => 0,
            ]);

            return back()->with('success', "Tagihan {$kateringOrder->nomor_pesanan} ditandai LUNAS.");
        }

        // Tombol "Konfirm DP": validasi nominal dan metode bayar
        $validated = $request->validate([
            'nominal_dp' => 'required|numeric|min:1',
            'metode_bayar' => 'required|in:transfer,cod',
        ]);

        // Hitung sisa tagihan setelah DP
        $nominalDp = (float) $validated['nominal_dp'];
        $sisaTagihan = max(0, (float) $kateringOrder->total_tagihan - $nominalDp);

        // Status berubah ke diproses hanya jika sebelumnya menunggu_dp
        $updateData = [
            'nominal_dp' => $nominalDp,
            'sisa_tagihan' => $sisaTagihan,
            'status_pesanan' => $kateringOrder->status_pesanan === 'menunggu_dp' ? 'diproses' : $kateringOrder->status_pesanan,
        ];

        // Simpan metode bayar hanya kalau kolomnya ada di tabel
        if (Schema::hasColumn('tigaputri_md_katering_order', 'metode_bayar')) {
            $updateData['metode_bayar'] = $validated['metode_bayar'];
        }

        $kateringOrder->update($updateData);

        return back()->with('success', "DP untuk {$kateringOrder->nomor_pesanan} berhasil dikonfirmasi.");
    }

    /**
     * Selesaikan pesanan lewat tombol Selesai.
     * Hanya boleh dari status Siap Kirim (dicek lewat bisaUbahKeStatus()),
     * lalu tagihan otomatis ditandai lunas dan bukti selesai disimpan.
     */
    public function markCompleted(Request $request, KateringOrder $kateringOrder): RedirectResponse
    {
        // Validasi urutan alur: pesanan hanya boleh diselesaikan jika diizinkan oleh model (dari siap_kirim)
        if (! $kateringOrder->bisaUbahKeStatus('selesai')) {
            return back()->with('error', "Pesanan {$kateringOrder->nomor_pesanan} belum dapat diselesaikan karena status saat ini bukan 'Siap Kirim'.");
        }

        // Bukti selesai (catatan penerimaan) wajib diisi
        $validated = $request->validate([
            'bukti_selesai' => 'required|string|max:500',
        ]);

        // Pesanan selesai dianggap lunas
        $updateData = [
            'status_pesanan' => 'selesai',
            'nominal_dp' => $kateringOrder->total_tagihan,
            'sisa_tagihan' => 0,
        ];

        // Kolom tambahan hanya diisi kalau ada di tabel
        if (Schema::hasColumn('tigaputri_md_katering_order', 'metode_antar')) {
            $updateData['metode_antar'] = 'Terkirim & Diterima';
        }
        if (Schema::hasColumn('tigaputri_md_katering_order', 'bukti_selesai')) {
            $updateData['bukti_selesai'] = $validated['bukti_selesai'];
        }

        $kateringOrder->update($updateData);

        return back()->with('success', "Pesanan {$kateringOrder->nomor_pesanan} telah selesai & tuntas.");
    }

    /**
     * Pindahkan pesanan ke arsip.
     * Syarat: status Selesai dan tagihan sudah lunas.
     * timestamps dimatikan agar updated_at tidak berubah saat diarsipkan.
     */
    public function archive(KateringOrder $kateringOrder): RedirectResponse
    {
        // Tolak kalau sudah diarsipkan
        if ($kateringOrder->status_pesanan === 'diarsipkan') {
            return back()->with('error', "Pesanan {$kateringOrder->nomor_pesanan} sudah berada di dalam arsip.");
        }

        // Hanya pesanan Selesai yang boleh diarsipkan
        if ($kateringOrder->status_pesanan !== 'selesai') {
            return back()->with('error', "Pesanan {$kateringOrder->nomor_pesanan} tidak dapat diarsipkan karena belum berstatus Selesai.");
        }

        // Pesanan harus sudah lunas
        if ((float) $kateringOrder->sisa_tagihan > 0) {
            return back()->with('error', "Pesanan {$kateringOrder->nomor_pesanan} belum lunas (sisa tagihan Rp " . number_format((float) $kateringOrder->sisa_tagihan, 0, ',', '.') . ") sehingga tidak dapat diarsipkan.");
        }

        // Matikan timestamps agar updated_at tidak berubah
        $kateringOrder->timestamps = false;
        $kateringOrder->update([
            'status_pesanan' => 'diarsipkan',
        ]);

        return back()->with('success', "Pesanan {$kateringOrder->nomor_pesanan} dipindahkan ke arsip.");
    }

    /**
     * Kembalikan pesanan dari arsip ke daftar utama (status kembali Selesai).
     */
    public function restore(KateringOrder $kateringOrder): RedirectResponse
    {
        // Hanya pesanan yang ada di arsip yang bisa dikembalikan
        if ($kateringOrder->status_pesanan !== 'diarsipkan') {
            return back()->with('error', "Pesanan {$kateringOrder->nomor_pesanan} tidak berada di dalam arsip.");
        }

        // Matikan timestamps agar updated_at tidak berubah
        $kateringOrder->timestamps = false;
        $kateringOrder->update([
            'status_pesanan' => 'selesai',
        ]);

        return back()->with('success', "Pesanan {$kateringOrder->nomor_pesanan} berhasil dikembalikan ke daftar utama.");
    }

    /**
     * Tampilkan nota satu pesanan untuk dicetak.
     */
    public function nota(KateringOrder $kateringOrder): View
    {
        // View nota menerima kumpulan pesanan; di sini isinya hanya satu
        $orders = collect([$kateringOrder]);
        $isSingle = true;

        return view('admin.katering.nota', compact('orders', 'isSingle'));
    }

    /**
     * Tampilkan semua pesanan aktif (tidak diarsipkan) dalam format cetak,
     * yang bisa disimpan sebagai PDF lewat browser.
     */
    public function exportPdf(): View
    {
        // Urutkan dari jadwal kirim paling awal
        $orders = KateringOrder::where('status_pesanan', '!=', 'diarsipkan')
            ->orderBy('tanggal_kirim', 'asc')
            ->orderBy('jam_kirim', 'asc')
            ->get();
        $isSingle = false;

        return view('admin.katering.nota', compact('orders', 'isSingle'));
    }

    /**
     * Unduh rekap pesanan aktif sebagai file CSV (bisa dibuka di Excel).
     * Karakter BOM ditambahkan di awal supaya huruf terbaca benar.
     */
    public function exportCsv(): StreamedResponse
    {
        // Ambil pesanan aktif, urut dari jadwal kirim paling awal
        $orders = KateringOrder::where('status_pesanan', '!=', 'diarsipkan')
            ->orderBy('tanggal_kirim', 'asc')
            ->orderBy('jam_kirim', 'asc')
            ->get();

        // Tulis CSV langsung ke respons unduhan (tanpa menyimpan file di server)
        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 supaya Excel membaca karakter dengan benar
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Baris judul kolom
            fputcsv($handle, [
                'Nomor Pesanan',
                'Tanggal Kirim',
                'Jam Kirim',
                'Nama Pemesan',
                'No WhatsApp',
                'Paket Katering',
                'Boks Pesan',
                'Boks Bonus',
                'Total Masak Fisik',
                'Total Tagihan',
                'Nominal DP',
                'Sisa Tagihan',
                'Status Pesanan',
            ]);

            // Satu baris untuk setiap pesanan
            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->nomor_pesanan,
                    $order->tanggal_kirim?->format('Y-m-d'),
                    $order->jam_kirim,
                    $order->nama_pemesan,
                    $order->no_whatsapp,
                    $order->nama_paket ?? 'Paket Katering Tiga Putri',
                    $order->total_boks_pesan,
                    $order->total_boks_bonus,
                    (int) $order->total_boks_pesan + (int) $order->total_boks_bonus,
                    $order->total_tagihan,
                    $order->nominal_dp,
                    $order->sisa_tagihan,
                    strtoupper(str_replace('_', ' ', $order->status_pesanan)),
                ]);
            }

            fclose($handle);
        }, 'rekap-pesanan-katering-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}