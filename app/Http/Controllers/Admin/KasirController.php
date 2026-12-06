<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsBeranda;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PosOrder;
use App\Models\User;
use App\Services\Kasir\PosOrderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class KasirController extends Controller
{
    public function __construct(
        protected PosOrderService $posOrderService = new PosOrderService()
    ) {}

    /**
     * Tampilkan layar utama Kasir (POS) dengan draft aktif milik kasir, daftar menu, kategori, & pending bills.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $activeDraft = $this->getOrCreateActiveDraft($user);
        $payload = $this->buildStatePayload($user, $activeDraft);

        return view('admin.kasir.index', [
            'initialState' => $payload,
            'kasirName' => $user->nama_lengkap,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Endpoint JSON untuk menyegarkan state layar kasir.
     */
    public function state(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $activeDraft = $this->getOrCreateActiveDraft($user);

        return response()->json($this->buildStatePayload($user, $activeDraft));
    }

    /**
     * Buat order draft baru (secara otomatis mengamankan draft lama yang berisi item ke pending).
     */
    public function createDraft(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'tipe' => ['nullable', 'string', Rule::in(PosOrder::TIPES)],
            'nama_pelanggan' => ['nullable', 'string', 'max:50'],
            'no_meja' => ['nullable', 'string', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $draft = DB::transaction(function () use ($user, $validated): PosOrder {
            $this->parkOrCloseOtherDrafts($user);

            return $this->posOrderService->createDraft($user, $validated);
        });

        return response()->json([
            'message' => "Order draft {$draft->nomor_order} siap digunakan.",
            'state' => $this->buildStatePayload($user, $draft),
        ], 201);
    }

    /**
     * Perbarui metadata draft aktif (tipe pesanan, nama pelanggan, no meja, catatan).
     */
    public function updateDraft(Request $request, PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        if (! $posOrder->isEditable()) {
            return response()->json([
                'message' => "Order {$posOrder->nomor_order} berstatus '{$posOrder->status}' dan tidak dapat diubah.",
            ], 422);
        }

        $validated = $request->validate([
            'tipe' => ['sometimes', 'required', 'string', Rule::in(PosOrder::TIPES)],
            'nama_pelanggan' => ['nullable', 'string', 'max:50'],
            'no_meja' => ['nullable', 'string', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ], [
            'tipe.in' => 'Tipe pesanan harus bungkus atau makan_sini.',
            'nama_pelanggan.max' => 'Nama pelanggan maksimal 50 karakter.',
            'no_meja.max' => 'Nomor meja maksimal 10 karakter.',
            'catatan.max' => 'Catatan pesanan maksimal 200 karakter.',
        ]);

        $updates = [];

        if (array_key_exists('tipe', $validated)) {
            $updates['tipe'] = $validated['tipe'];
            if ($validated['tipe'] === PosOrder::TIPE_BUNGKUS) {
                $updates['no_meja'] = null;
            }
        }

        if (array_key_exists('nama_pelanggan', $validated)) {
            $nama = trim((string) ($validated['nama_pelanggan'] ?? ''));
            $updates['nama_pelanggan'] = $nama !== '' ? $nama : 'Umum';
        }

        if (array_key_exists('no_meja', $validated) && ($updates['tipe'] ?? $posOrder->tipe) === PosOrder::TIPE_MAKAN_SINI) {
            $meja = trim((string) ($validated['no_meja'] ?? ''));
            $updates['no_meja'] = $meja !== '' ? $meja : null;
        }

        if (array_key_exists('catatan', $validated)) {
            $catatan = trim((string) ($validated['catatan'] ?? ''));
            $updates['catatan'] = $catatan !== '' ? $catatan : null;
        }

        if (! empty($updates)) {
            $posOrder->update($updates);
        }

        return response()->json([
            'order' => $this->serializeOrder($posOrder->fresh(['items'])),
        ]);
    }

    /**
     * Sinkronisasi item pesanan pada draft / pending menggunakan snapshot data Menu di server.
     */
    public function syncItems(Request $request, PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        $validated = $request->validate([
            'items' => ['present', 'array'],
            'items.*.id_menu' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'items.*.qty.min' => 'Jumlah item minimal 1.',
            'items.*.qty.max' => 'Jumlah maksimal per item adalah 99.',
        ]);

        try {
            $updatedOrder = $this->posOrderService->syncItems($posOrder, $validated['items']);

            return response()->json([
                'order' => $this->serializeOrder($updatedOrder),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'order' => $this->serializeOrder($posOrder->fresh(['items'])),
            ], 422);
        }
    }

    /**
     * Kosongkan seluruh item, diskon, dan catatan opsional pada order aktif.
     */
    public function clearItems(PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        try {
            $updatedOrder = $this->posOrderService->syncItems($posOrder, []);

            return response()->json([
                'message' => "Tagihan {$updatedOrder->nomor_order} berhasil dikosongkan.",
                'order' => $this->serializeOrder($updatedOrder),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Terapkan diskon manual (khusus Super Admin) dengan alasan wajib.
     */
    public function applyDiscount(Request $request, PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        if (! PosOrder::canApplyDiscount($user)) {
            return response()->json([
                'message' => 'Hanya Super Admin yang dapat mengisi diskon manual.',
            ], 403);
        }

        $validated = $request->validate([
            'mode' => ['nullable', 'string', Rule::in(['nominal', 'persen'])],
            'value' => ['required', 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $updatedOrder = $this->posOrderService->applyDiscount(
                $posOrder,
                $user,
                (int) $validated['value'],
                (string) ($validated['reason'] ?? ''),
                $validated['mode'] ?? 'nominal'
            );

            return response()->json([
                'message' => 'Diskon berhasil diperbarui.',
                'order' => $this->serializeOrder($updatedOrder),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Simpan draft menjadi tagihan pending dan buka order draft baru.
     */
    public function markPending(PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        if ($posOrder->items()->count() === 0) {
            return response()->json([
                'message' => 'Pilih minimal 1 menu sebelum menyimpan tagihan sebagai Pending.',
            ], 422);
        }

        try {
            $newDraft = DB::transaction(function () use ($user, $posOrder): PosOrder {
                $this->posOrderService->markPending($posOrder);

                return $this->posOrderService->createDraft($user);
            });

            return response()->json([
                'message' => "Tagihan {$posOrder->nomor_order} disimpan ke daftar Pending.",
                'state' => $this->buildStatePayload($user, $newDraft),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Lanjutkan tagihan pending menjadi draft aktif di layar Kasir.
     */
    public function resumePending(PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        try {
            $resumedOrder = DB::transaction(function () use ($user, $posOrder): PosOrder {
                $this->parkOrCloseOtherDrafts($user, $posOrder->id_pos);

                return $this->posOrderService->resumeToDraft($posOrder);
            });

            return response()->json([
                'message' => "Melanjutkan tagihan {$resumedOrder->nomor_order}.",
                'state' => $this->buildStatePayload($user, $resumedOrder),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Batalkan order (draft atau pending) dengan alasan opsional (soft status 'batal', tidak dihapus fisik).
     */
    public function cancelOrder(Request $request, PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        $validated = $request->validate([
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $wasActiveDraft = $posOrder->status === PosOrder::STATUS_DRAFT;

            $nextActiveDraft = DB::transaction(function () use ($user, $posOrder, $validated, $wasActiveDraft): PosOrder {
                $this->posOrderService->cancelOrder($posOrder, $user, $validated['alasan'] ?? null);

                if ($wasActiveDraft) {
                    return $this->posOrderService->createDraft($user);
                }

                return $this->getOrCreateActiveDraft($user);
            });

            return response()->json([
                'message' => "Pesanan {$posOrder->nomor_order} telah dibatalkan.",
                'state' => $this->buildStatePayload($user, $nextActiveDraft),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Proses pembayaran tunai penuh dan ubah status order menjadi 'lunas'.
     */
    public function payCash(Request $request, PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        $validated = $request->validate([
            'metode_bayar' => ['nullable', 'string', Rule::in(PosOrder::METODES)],
            'uang_diterima' => ['required_unless:metode_bayar,qris', 'nullable', 'integer', 'min:0'],
        ], [
            'metode_bayar.in' => 'Metode pembayaran tidak valid.',
            'uang_diterima.required_unless' => 'Nominal uang diterima wajib diisi untuk pembayaran tunai.',
            'uang_diterima.integer' => 'Nominal uang diterima harus berupa angka bulat rupiah.',
            'uang_diterima.min' => 'Nominal uang diterima tidak boleh negatif.',
        ]);

        $metode = $validated['metode_bayar'] ?? PosOrder::METODE_TUNAI;

        try {
            $paidOrder = $metode === PosOrder::METODE_QRIS
                ? $this->posOrderService->payQris($posOrder, $user)
                : $this->posOrderService->payCash($posOrder, $user, (int) $validated['uang_diterima']);
            $paidOrder->load(['items', 'kasir:id_user,nama_lengkap']);
            $nextActiveDraft = $this->getOrCreateActiveDraft($user);

            $labelMetode = $metode === PosOrder::METODE_QRIS ? 'QRIS' : 'tunai';

            return response()->json([
                'message' => "Pembayaran {$labelMetode} #{$paidOrder->nomor_order} berhasil.",
                'paid_order' => $this->serializeOrder($paidOrder),
                'receipt_url' => route('kasir.orders.receipt', ['posOrder' => $paidOrder->id_pos, 'copy' => 0]),
                'state' => $this->buildStatePayload($user, $nextActiveDraft),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Batalkan (void) transaksi yang sudah lunas — khusus Super Admin dengan alasan wajib.
     */
    public function voidOrder(Request $request, PosOrder $posOrder): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'void_alasan' => ['required', 'string', 'max:255'],
        ], [
            'void_alasan.required' => 'Alasan void wajib diisi.',
            'void_alasan.max' => 'Alasan void maksimal 255 karakter.',
        ]);

        try {
            $voidedOrder = $this->posOrderService->voidOrder($posOrder, $user, $validated['void_alasan']);
            $voidedOrder->load(['items', 'kasir:id_user,nama_lengkap']);
            $activeDraft = $this->getOrCreateActiveDraft($user);

            return response()->json([
                'message' => "Transaksi #{$voidedOrder->nomor_order} berhasil di-void.",
                'voided_order' => $this->serializeOrder($voidedOrder),
                'state' => $this->buildStatePayload($user, $activeDraft),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Tampilkan halaman struk cetak (thermal 58mm/80mm) untuk order lunas atau void.
     */
    public function receipt(Request $request, PosOrder $posOrder): View
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeOrderAccess($user, $posOrder);

        if (! in_array($posOrder->status, [PosOrder::STATUS_LUNAS, PosOrder::STATUS_VOID], true)) {
            abort(422, 'Struk hanya tersedia untuk transaksi yang sudah lunas.');
        }

        $posOrder->load(['items', 'kasir:id_user,nama_lengkap']);
        $isCopy = $request->boolean('copy', true);
        $paperWidth = in_array((string) $request->query('width'), ['58', '80'], true)
            ? (string) $request->query('width')
            : '80';

        return view('admin.kasir.receipt', [
            'order' => $posOrder,
            'isCopy' => $isCopy,
            'paperWidth' => $paperWidth,
        ]);
    }

    /**
     * Pastikan penjual hanya mengakses order miliknya sendiri; super_admin bisa mengakses semua order.
     */
    protected function authorizeOrderAccess(User $user, PosOrder $order): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        if ((int) $order->id_kasir !== (int) $user->id_user) {
            abort(403, 'Tidak punya akses');
        }
    }

    /**
     * Ambil draft aktif terbaru milik kasir, atau buat draft baru jika belum ada.
     */
    protected function getOrCreateActiveDraft(User $user): PosOrder
    {
        $draft = PosOrder::query()
            ->with('items')
            ->where('id_kasir', $user->id_user)
            ->where('status', PosOrder::STATUS_DRAFT)
            ->orderByDesc('updated_at')
            ->orderByDesc('id_pos')
            ->first();

        if ($draft) {
            return $draft;
        }

        return $this->posOrderService->createDraft($user);
    }

    /**
     * Amankan draft lain milik user yang sama sebelum berpindah ke draft baru/pending yang dilanjutkan:
     * - Draft berisi item dipindahkan ke status 'pending' agar tidak hilang.
     * - Draft kosong dibatalkan otomatis agar setiap kasir hanya memiliki 1 draft aktif.
     */
    protected function parkOrCloseOtherDrafts(User $user, ?int $exceptOrderId = null): void
    {
        $otherDrafts = PosOrder::query()
            ->withCount('items')
            ->where('id_kasir', $user->id_user)
            ->where('status', PosOrder::STATUS_DRAFT)
            ->when($exceptOrderId !== null, fn ($q) => $q->where('id_pos', '!=', $exceptOrderId))
            ->get();

        foreach ($otherDrafts as $other) {
            if ($other->items_count > 0) {
                $this->posOrderService->markPending($other);
            } else {
                $this->posOrderService->cancelOrder($other, $user, 'Otomatis ditutup saat berpindah ke tagihan lain');
            }
        }
    }

    /**
     * Susun payload lengkap state layar Kasir untuk inisialisasi Blade & pembaruan JSON.
     *
     * @return array<string, mixed>
     */
    protected function buildStatePayload(User $user, PosOrder $activeDraft): array
    {
        $categories = KategoriMenu::query()
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get(['id_kategori_menu', 'nama_kategori', 'slug_kategori', 'urutan'])
            ->map(fn (KategoriMenu $cat) => [
                'id_kategori_menu' => (int) $cat->id_kategori_menu,
                'nama_kategori' => $cat->nama_kategori,
                'slug_kategori' => $cat->slug_kategori,
            ])
            ->values();

        $menus = Menu::query()
            ->orderBy('id_kategori_menu')
            ->orderBy('nama_menu')
            ->get()
            ->map(fn (Menu $menu) => [
                'id_menu' => (int) $menu->id_menu,
                'id_kategori_menu' => (int) $menu->id_kategori_menu,
                'nama_menu' => $menu->nama_menu,
                'harga' => (int) round((float) $menu->harga),
                'status_stok' => $menu->status_stok,
                'foto_url' => $menu->foto_url,
            ])
            ->values();

        $pendingQuery = PosOrder::query()
            ->with(['items', 'kasir:id_user,nama_lengkap'])
            ->where('status', PosOrder::STATUS_PENDING)
            ->orderByDesc('updated_at')
            ->orderByDesc('id_pos');

        if (! $user->isSuperAdmin()) {
            $pendingQuery->where('id_kasir', $user->id_user);
        }

        $pendingOrders = $pendingQuery->get()->map(fn (PosOrder $order) => $this->serializeOrder($order))->values();

        // Transaksi lunas & void hari ini (WIB) untuk Cetak Ulang Struk & Void Admin
        $todayStart = \Carbon\Carbon::now(PosOrderService::TIMEZONE)->startOfDay();
        $todayEnd = $todayStart->copy()->addDay();

        $paidQuery = PosOrder::query()
            ->with(['items', 'kasir:id_user,nama_lengkap'])
            ->whereIn('status', [PosOrder::STATUS_LUNAS, PosOrder::STATUS_VOID])
            ->whereNotNull('dibayar_at')
            ->where('dibayar_at', '>=', $todayStart)
            ->where('dibayar_at', '<', $todayEnd)
            ->orderByDesc('dibayar_at')
            ->orderByDesc('id_pos');

        if (! $user->isSuperAdmin()) {
            $paidQuery->where('id_kasir', $user->id_user);
        }

        $recentPaidOrders = $paidQuery->get()->map(fn (PosOrder $order) => $this->serializeOrder($order))->values();

        return [
            'active_order' => $this->serializeOrder($activeDraft->loadMissing('items')),
            'pending_orders' => $pendingOrders,
            'pending_count' => $pendingOrders->count(),
            'recent_paid_orders' => $recentPaidOrders,
            'recent_paid_count' => $recentPaidOrders->where('status', PosOrder::STATUS_LUNAS)->count(),
            'categories' => $categories,
            'menus' => $menus,
            'qris_url' => (CmsBeranda::first() ?? new CmsBeranda())->qris_url,
            'permissions' => [
                'can_apply_discount' => PosOrder::canApplyDiscount($user),
                'can_void' => PosOrder::canVoid($user),
            ],
        ];
    }

    /**
     * Serialisasi satu order POS beserta item snapshot-nya.
     *
     * @return array<string, mixed>
     */
    protected function serializeOrder(PosOrder $order): array
    {
        $items = $order->items->map(fn ($item) => [
            'id' => (int) $item->id,
            'id_menu' => (int) $item->id_menu,
            'nama_snapshot' => $item->nama_snapshot,
            'harga_snapshot' => (int) $item->harga_snapshot,
            'qty' => (int) $item->qty,
            'subtotal' => (int) $item->subtotal,
        ])->values();

        return [
            'id_pos' => (int) $order->id_pos,
            'nomor_order' => $order->nomor_order,
            'kode_terminal' => $order->kode_terminal,
            'id_kasir' => (int) $order->id_kasir,
            'kasir_name' => $order->relationLoaded('kasir') ? ($order->kasir?->nama_lengkap ?? null) : null,
            'tipe' => $order->tipe,
            'nama_pelanggan' => $order->nama_pelanggan,
            'no_meja' => $order->no_meja,
            'catatan' => $order->catatan,
            'subtotal' => (int) $order->subtotal,
            'diskon' => (int) $order->diskon,
            'diskon_alasan' => $order->diskon_alasan,
            'total' => (int) $order->total,
            'status' => $order->status,
            'metode_bayar' => $order->metode_bayar ?: PosOrder::METODE_TUNAI,
            'uang_diterima' => $order->uang_diterima !== null ? (int) $order->uang_diterima : null,
            'kembalian' => $order->kembalian !== null ? (int) $order->kembalian : null,
            'dibayar_at_wib' => $order->dibayar_at
                ? $order->dibayar_at->copy()->setTimezone(PosOrderService::TIMEZONE)->format('d/m/Y H:i') . ' WIB'
                : null,
            'void_alasan' => $order->void_alasan,
            'void_at_wib' => $order->void_at
                ? $order->void_at->copy()->setTimezone(PosOrderService::TIMEZONE)->format('d/m/Y H:i') . ' WIB'
                : null,
            'items' => $items,
            'menu_count' => $items->count(),
            'total_qty' => (int) $items->sum('qty'),
            'updated_at_wib' => $order->updated_at
                ? $order->updated_at->copy()->setTimezone(PosOrderService::TIMEZONE)->format('H:i') . ' WIB'
                : null,
        ];
    }
}
