<?php

namespace App\Services\Kasir;

use App\Models\Menu;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PosOrderService
{
    public const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        protected PosOrderNumberGenerator $numberGenerator = new PosOrderNumberGenerator()
    ) {}

    /**
     * Buat order draft baru dengan nomor TP-xxxx unik.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createDraft(User $kasir, array $attributes = []): PosOrder
    {
        if (! PosOrder::canAccessKasir($kasir)) {
            throw new AuthorizationException('Hanya Admin/Pengelola atau Super Admin yang dapat membuat order kasir.');
        }

        $tipe = $attributes['tipe'] ?? PosOrder::TIPE_BUNGKUS;
        $namaPelanggan = isset($attributes['nama_pelanggan']) && trim((string) $attributes['nama_pelanggan']) !== ''
            ? trim((string) $attributes['nama_pelanggan'])
            : 'Umum';
        $noMeja = isset($attributes['no_meja']) && trim((string) $attributes['no_meja']) !== ''
            ? trim((string) $attributes['no_meja'])
            : null;
        $catatan = isset($attributes['catatan']) && trim((string) $attributes['catatan']) !== ''
            ? trim((string) $attributes['catatan'])
            : null;
        $kodeTerminal = isset($attributes['kode_terminal']) && trim((string) $attributes['kode_terminal']) !== ''
            ? trim((string) $attributes['kode_terminal'])
            : PosOrder::DEFAULT_TERMINAL;

        return $this->numberGenerator->createWithUniqueNumber(function (string $nomorOrder) use (
            $kasir,
            $kodeTerminal,
            $tipe,
            $namaPelanggan,
            $noMeja,
            $catatan
        ): PosOrder {
            return PosOrder::create([
                'nomor_order' => $nomorOrder,
                'kode_terminal' => $kodeTerminal,
                'id_kasir' => $kasir->id_user,
                'tipe' => $tipe,
                'nama_pelanggan' => $namaPelanggan,
                'no_meja' => $noMeja,
                'catatan' => $catatan,
                'subtotal' => 0,
                'diskon' => 0,
                'diskon_alasan' => null,
                'total' => 0,
                'status' => PosOrder::STATUS_DRAFT,
                'metode_bayar' => PosOrder::METODE_TUNAI,
            ]);
        });
    }

    /**
     * Sinkronisasi item pesanan dari daftar id_menu & qty menggunakan snapshot harga/nama Menu,
     * menolak menu habis, dan menghitung ulang subtotal serta total di server.
     *
     * @param  array<int, array{id_menu: int, qty: int}>  $itemsInput
     */
    public function syncItems(PosOrder $order, array $itemsInput): PosOrder
    {
        if (! $order->isEditable()) {
            throw new InvalidArgumentException("Order {$order->nomor_order} berstatus '{$order->status}' dan tidak dapat diubah.");
        }

        // Gabungkan qty jika id_menu muncul lebih dari sekali
        $normalizedQtyByMenu = [];
        foreach ($itemsInput as $row) {
            $menuId = (int) ($row['id_menu'] ?? 0);
            $qty = (int) ($row['qty'] ?? 0);

            if ($menuId <= 0) {
                throw new InvalidArgumentException('Menu tidak valid.');
            }
            if ($qty < PosOrderItem::MIN_QTY || $qty > PosOrderItem::MAX_QTY) {
                throw new InvalidArgumentException('Jumlah item harus antara 1 sampai 99.');
            }

            $combined = ($normalizedQtyByMenu[$menuId] ?? 0) + $qty;
            if ($combined > PosOrderItem::MAX_QTY) {
                throw new InvalidArgumentException('Jumlah maksimal per item adalah 99.');
            }
            $normalizedQtyByMenu[$menuId] = $combined;
        }

        return DB::transaction(function () use ($order, $normalizedQtyByMenu): PosOrder {
            $menus = Menu::whereIn('id_menu', array_keys($normalizedQtyByMenu))
                ->get()
                ->keyBy('id_menu');

            foreach (array_keys($normalizedQtyByMenu) as $menuId) {
                if (! $menus->has($menuId)) {
                    throw new InvalidArgumentException("Menu dengan ID {$menuId} tidak ditemukan.");
                }
            }

            $order->items()->delete();

            $createdItems = [];
            foreach ($normalizedQtyByMenu as $menuId => $qty) {
                /** @var Menu $menu */
                $menu = $menus->get($menuId);

                if ($menu->status_stok !== 'tersedia') {
                    throw new InvalidArgumentException("Menu '{$menu->nama_menu}' sedang habis dan tidak dapat ditambahkan.");
                }

                $hargaSnapshot = (int) round((float) $menu->harga);
                $itemSubtotal = PosOrderCalculator::calculateItemSubtotal($hargaSnapshot, $qty);

                $createdItems[] = $order->items()->create([
                    'id_menu' => $menu->id_menu,
                    'nama_snapshot' => $menu->nama_menu,
                    'harga_snapshot' => $hargaSnapshot,
                    'qty' => $qty,
                    'subtotal' => $itemSubtotal,
                ]);
            }

            $subtotal = PosOrderCalculator::calculateSubtotal($createdItems);
            $diskon = min((int) $order->diskon, $subtotal);
            if ($subtotal === 0) {
                $diskon = 0;
            }
            $total = PosOrderCalculator::calculateTotal($subtotal, $diskon);

            $order->update([
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'diskon_alasan' => $diskon > 0 ? $order->diskon_alasan : null,
                'total' => $total,
            ]);

            return $order->fresh(['items']);
        });
    }

    /**
     * Terapkan diskon manual (khusus Super Admin sesuai aturan peran) dengan alasan wajib.
     */
    public function applyDiscount(
        PosOrder $order,
        User $actor,
        int $discountValue,
        string $reason,
        string $mode = 'nominal'
    ): PosOrder {
        if (! PosOrder::canApplyDiscount($actor)) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mengisi diskon manual.');
        }

        if (! $order->isEditable()) {
            throw new InvalidArgumentException("Order {$order->nomor_order} berstatus '{$order->status}' dan tidak dapat diberi diskon.");
        }

        $cleanReason = trim($reason);
        if ($discountValue > 0 && $cleanReason === '') {
            throw new InvalidArgumentException('Alasan diskon wajib diisi.');
        }

        $subtotal = (int) $order->subtotal;
        $diskonAmount = PosOrderCalculator::calculateDiscountAmount($subtotal, $discountValue, $mode);
        $total = PosOrderCalculator::calculateTotal($subtotal, $diskonAmount);

        $order->update([
            'diskon' => $diskonAmount,
            'diskon_alasan' => $diskonAmount > 0 ? $cleanReason : null,
            'total' => $total,
        ]);

        return $order->fresh(['items']);
    }

    /**
     * Simpan order sebagai tagihan pending.
     */
    public function markPending(PosOrder $order): PosOrder
    {
        return $this->transitionStatus($order, PosOrder::STATUS_PENDING);
    }

    /**
     * Lanjutkan tagihan pending kembali menjadi draft aktif.
     */
    public function resumeToDraft(PosOrder $order): PosOrder
    {
        return $this->transitionStatus($order, PosOrder::STATUS_DRAFT);
    }

    /**
     * Batalkan order (draft atau pending) dengan alasan opsional.
     */
    public function cancelOrder(PosOrder $order, User $actor, ?string $reason = null): PosOrder
    {
        return $this->transitionStatus($order, PosOrder::STATUS_BATAL, $actor, [
            'batal_alasan' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
        ]);
    }

    /**
     * Proses pembayaran tunai penuh dan ubah status menjadi lunas.
     */
    public function payCash(PosOrder $order, User $actor, int $uangDiterima): PosOrder
    {
        return $this->transitionStatus($order, PosOrder::STATUS_LUNAS, $actor, [
            'metode_bayar' => PosOrder::METODE_TUNAI,
            'uang_diterima' => $uangDiterima,
        ]);
    }

    /**
     * Proses pembayaran QRIS statis (verifikasi manual oleh kasir/pemilik) dan ubah status menjadi lunas.
     */
    public function payQris(PosOrder $order, User $actor): PosOrder
    {
        return $this->transitionStatus($order, PosOrder::STATUS_LUNAS, $actor, [
            'metode_bayar' => PosOrder::METODE_QRIS,
        ]);
    }

    /**
     * Void transaksi yang sudah lunas (khusus Super Admin, wajib alasan).
     */
    public function voidOrder(PosOrder $order, User $actor, string $reason): PosOrder
    {
        return $this->transitionStatus($order, PosOrder::STATUS_VOID, $actor, [
            'void_alasan' => trim($reason),
        ]);
    }

    /**
     * Mesin transisi status resmi dengan validasi ketat dan pencatatan audit.
     *
     * @param  array<string, mixed>  $context
     */
    public function transitionStatus(
        PosOrder $order,
        string $targetStatus,
        ?User $actor = null,
        array $context = []
    ): PosOrder {
        if (! in_array($targetStatus, PosOrder::STATUSES, true)) {
            throw new InvalidArgumentException("Status tujuan '{$targetStatus}' tidak valid.");
        }

        return DB::transaction(function () use ($order, $targetStatus, $actor, $context): PosOrder {
            /** @var PosOrder $lockedOrder */
            $lockedOrder = PosOrder::query()
                ->where('id_pos', $order->id_pos)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            if (! $lockedOrder->bisaUbahKeStatus($targetStatus)) {
                throw new InvalidArgumentException(
                    "Transisi status dari '{$lockedOrder->status}' ke '{$targetStatus}' tidak diizinkan."
                );
            }

            $now = Carbon::now(self::TIMEZONE);
            $updates = ['status' => $targetStatus];

            if ($targetStatus === PosOrder::STATUS_LUNAS) {
                if (! $actor || ! PosOrder::canAccessKasir($actor)) {
                    throw new AuthorizationException('Tidak memiliki akses untuk memproses pembayaran kasir.');
                }

                if ($lockedOrder->items->isEmpty()) {
                    throw new InvalidArgumentException('Tidak dapat membayar order yang masih kosong.');
                }

                $subtotal = PosOrderCalculator::calculateSubtotal($lockedOrder->items);
                $total = PosOrderCalculator::calculateTotal($subtotal, (int) $lockedOrder->diskon);
                $metode = (string) ($context['metode_bayar'] ?? PosOrder::METODE_TUNAI);

                if (! in_array($metode, PosOrder::METODES, true)) {
                    throw new InvalidArgumentException("Metode pembayaran '{$metode}' tidak valid.");
                }

                if ($metode === PosOrder::METODE_QRIS) {
                    $uangDiterima = $total;
                    $kembalian = 0;
                } else {
                    $uangDiterima = (int) ($context['uang_diterima'] ?? -1);
                    $payment = PosOrderCalculator::calculateCashPayment($total, $uangDiterima);
                    $uangDiterima = $payment['uang_diterima'];
                    $kembalian = $payment['kembalian'];
                }

                $updates['subtotal'] = $subtotal;
                $updates['total'] = $total;
                $updates['metode_bayar'] = $metode;
                $updates['uang_diterima'] = $uangDiterima;
                $updates['kembalian'] = $kembalian;
                $updates['dibayar_by'] = $actor->id_user;
                $updates['dibayar_at'] = $now;
            } elseif ($targetStatus === PosOrder::STATUS_BATAL) {
                if (! $actor || ! PosOrder::canAccessKasir($actor)) {
                    throw new AuthorizationException('Tidak memiliki akses untuk membatalkan order.');
                }

                $updates['batal_by'] = $actor->id_user;
                $updates['batal_at'] = $now;
                $updates['batal_alasan'] = $context['batal_alasan'] ?? null;
            } elseif ($targetStatus === PosOrder::STATUS_VOID) {
                if (! $actor || ! PosOrder::canVoid($actor)) {
                    throw new AuthorizationException('Hanya Super Admin yang dapat melakukan void transaksi lunas.');
                }

                $voidReason = trim((string) ($context['void_alasan'] ?? ''));
                if ($voidReason === '') {
                    throw new InvalidArgumentException('Alasan void wajib diisi.');
                }

                $updates['void_by'] = $actor->id_user;
                $updates['void_at'] = $now;
                $updates['void_alasan'] = $voidReason;
            }

            $lockedOrder->update($updates);

            return $lockedOrder->fresh(['items']);
        });
    }
}
