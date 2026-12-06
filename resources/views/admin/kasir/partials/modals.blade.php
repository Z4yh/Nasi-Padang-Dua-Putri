{{-- Modal Daftar Tagihan Pending --}}
<div
    x-show="pendingModalOpen"
    x-cloak
    @keydown.escape.window="pendingModalOpen = false"
    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-label="Daftar Tagihan Pending"
>
    <div
        x-show="pendingModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="pendingModalOpen = false"
        class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    <div
        x-show="pendingModalOpen"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95 sm:opacity-0"
        x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-y-0 sm:scale-100 sm:opacity-100"
        x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-95 sm:opacity-0"
        class="relative w-full max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-stone-200 p-5 sm:p-6 max-h-[88vh] flex flex-col z-10"
    >
        <div class="flex items-center justify-between pb-3 border-b border-stone-200/80">
            <div>
                <h3 class="text-base sm:text-lg font-extrabold text-[#7B1113]">
                    Tagihan Pending
                </h3>
                <p class="text-xs text-stone-500 mt-0.5">
                    Pilih tagihan sementara untuk dilanjutkan ke layar kasir aktif.
                </p>
            </div>
            <button
                type="button"
                @click="pendingModalOpen = false"
                class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition"
                aria-label="Tutup daftar tagihan pending"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="overflow-y-auto py-4 space-y-3 flex-1">
            <template x-if="pendingOrders.length === 0">
                <div class="text-center py-10 px-4 bg-[#FAF6F0] rounded-2xl border border-dashed border-stone-300">
                    <p class="text-sm font-bold text-stone-700">Belum ada tagihan pending</p>
                    <p class="text-xs text-stone-500 mt-1">
                        Gunakan tombol "Simpan Tagihan (Pending)" jika pembeli ingin membayar nanti.
                    </p>
                </div>
            </template>

            <template x-for="pending in pendingOrders" :key="pending.id_pos">
                <div class="rounded-2xl border border-stone-200 bg-[#FAF6F0]/60 p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-extrabold text-[#7B1113]" x-text="'#' + pending.nomor_order"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 uppercase">
                                    Pending
                                </span>
                                <span class="text-[11px] text-stone-500" x-text="pending.updated_at_wib"></span>
                            </div>
                            <div class="text-xs font-bold text-stone-800 mt-1">
                                <span x-text="pending.nama_pelanggan || 'Umum'"></span>
                                <span class="text-stone-400 font-normal">•</span>
                                <span class="text-stone-600 font-semibold" x-text="pending.tipe === 'makan_sini' ? ('Makan Sini' + (pending.no_meja ? ' (Meja ' + pending.no_meja + ')' : '')) : 'Bungkus'"></span>
                            </div>
                            <div class="text-[11px] text-stone-500 mt-0.5" x-text="pending.menu_count + ' Menu / ' + pending.total_qty + ' Porsi'"></div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-sm font-black text-stone-900" x-text="formatRupiah(pending.total)"></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            @click="resumePendingOrder(pending.id_pos)"
                            :disabled="busyAction"
                            class="flex-1 min-h-[44px] px-3 py-2 bg-[#7B1113] hover:bg-[#630E10] text-white text-xs font-bold rounded-xl transition disabled:opacity-50"
                        >
                            Lanjutkan
                        </button>
                        <button
                            type="button"
                            @click="openCancelModal(pending)"
                            :disabled="busyAction"
                            class="min-h-[44px] px-3.5 py-2 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold rounded-xl transition disabled:opacity-50"
                        >
                            Batalkan
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Kosongkan Tagihan --}}
<div
    x-show="clearModalOpen"
    x-cloak
    @keydown.escape.window="clearModalOpen = false"
    class="fixed inset-0 z-[110] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Konfirmasi Kosongkan Tagihan"
>
    <div
        x-show="clearModalOpen"
        @click="clearModalOpen = false"
        class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    <div class="relative bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-stone-200 text-center space-y-4 z-10">
        <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-700 mx-auto flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
        </div>
        <div>
            <h4 class="font-bold text-stone-900 text-base">Kosongkan Tagihan Ini?</h4>
            <p class="text-xs text-stone-500 mt-1">
                Semua menu pada Order <strong x-text="'#' + activeOrder.nomor_order"></strong> akan dihapus dari daftar tagihan berjalan.
            </p>
        </div>
        <div class="flex items-center gap-3 pt-1">
            <button
                type="button"
                @click="clearModalOpen = false"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition"
            >
                Batal
            </button>
            <button
                type="button"
                @click="confirmClearItems()"
                :disabled="busyAction"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition shadow-xs disabled:opacity-50"
            >
                Ya, Kosongkan
            </button>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Batalkan Pesanan --}}
<div
    x-show="cancelModalOpen"
    x-cloak
    @keydown.escape.window="cancelModalOpen = false"
    class="fixed inset-0 z-[110] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Konfirmasi Batal Pesanan"
>
    <div
        x-show="cancelModalOpen"
        @click="cancelModalOpen = false"
        class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    <div class="relative bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-stone-200 space-y-4 z-10">
        <div class="text-center">
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-700 mx-auto flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <h4 class="font-bold text-stone-900 text-base">Batalkan Pesanan?</h4>
            <p class="text-xs text-stone-500 mt-1">
                Order <strong x-text="'#' + (cancelTargetOrder?.nomor_order || activeOrder.nomor_order)"></strong> akan ditandai sebagai <strong>Batal</strong> dan nomor order tidak digunakan ulang.
            </p>
        </div>

        <div>
            <label for="cancel_reason_input" class="block text-xs font-bold text-stone-700 mb-1">
                Alasan Pembatalan <span class="font-normal text-stone-400">(Opsional)</span>
            </label>
            <input
                id="cancel_reason_input"
                type="text"
                maxlength="255"
                x-model="cancelReason"
                placeholder="misal: Pembeli ganti pikiran / salah input"
                class="w-full min-h-[44px] bg-[#FAF6F0] border border-stone-200 rounded-xl px-3.5 py-2 text-xs text-stone-900 placeholder:text-stone-400 focus:ring-2 focus:ring-[#7B1113]/30 focus:border-[#7B1113]"
            />
        </div>

        <div class="flex items-center gap-3 pt-1">
            <button
                type="button"
                @click="cancelModalOpen = false"
                :disabled="busyAction"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition disabled:opacity-50"
            >
                Kembali
            </button>
            <button
                type="button"
                @click="confirmCancelOrder()"
                :disabled="busyAction"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition shadow-xs disabled:opacity-50"
            >
                Ya, Batalkan
            </button>
        </div>
    </div>
</div>

{{-- Modal Diskon Manual (Khusus Super Admin) --}}
<template x-if="permissions.can_apply_discount">
    <div
        x-show="discountModalOpen"
        x-cloak
        @keydown.escape.window="discountModalOpen = false"
        class="fixed inset-0 z-[110] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Atur Diskon Manual"
    >
        <div
            x-show="discountModalOpen"
            @click="discountModalOpen = false"
            class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"
            aria-hidden="true"
        ></div>

        <form
            @submit.prevent="submitDiscount()"
            class="relative bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-stone-200 space-y-4 z-10"
        >
            <div class="flex items-center justify-between border-b border-stone-200 pb-3">
                <h4 class="font-bold text-stone-900 text-base">Diskon Member / Promo</h4>
                <button
                    type="button"
                    @click="discountModalOpen = false"
                    class="min-w-[44px] min-h-[44px] flex items-center justify-center text-stone-400 hover:text-stone-700 rounded-full"
                    aria-label="Tutup modal diskon"
                >
                    ✕
                </button>
            </div>

            <template x-if="discountError">
                <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium" x-text="discountError"></div>
            </template>

            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1.5">Jenis Potongan</label>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="discountForm.mode = 'nominal'"
                        :class="discountForm.mode === 'nominal' ? 'border-[#7B1113] bg-[#FDF4F4] text-[#7B1113] font-bold' : 'border-stone-200 bg-white text-stone-700 font-semibold'"
                        class="min-h-[44px] rounded-xl border text-xs transition"
                    >
                        Nominal (Rp)
                    </button>
                    <button
                        type="button"
                        @click="discountForm.mode = 'persen'"
                        :class="discountForm.mode === 'persen' ? 'border-[#7B1113] bg-[#FDF4F4] text-[#7B1113] font-bold' : 'border-stone-200 bg-white text-stone-700 font-semibold'"
                        class="min-h-[44px] rounded-xl border text-xs transition"
                    >
                        Persentase (%)
                    </button>
                </div>
            </div>

            <div>
                <label for="discount_value_input" class="block text-xs font-bold text-stone-700 mb-1">
                    <span x-text="discountForm.mode === 'persen' ? 'Persentase Diskon (0–100%)' : 'Nominal Diskon (Rp)'"></span>
                </label>
                <input
                    id="discount_value_input"
                    type="number"
                    min="0"
                    :max="discountForm.mode === 'persen' ? 100 : activeOrder.subtotal"
                    x-model.number="discountForm.value"
                    class="w-full min-h-[44px] bg-[#FAF6F0] border border-stone-200 rounded-xl px-3.5 py-2 text-sm font-bold text-stone-900 focus:ring-2 focus:ring-[#7B1113]/30 focus:border-[#7B1113]"
                    required
                />
            </div>

            <div>
                <label for="discount_reason_input" class="block text-xs font-bold text-stone-700 mb-1">
                    Alasan Diskon <span class="text-rose-600">*Wajib jika diskon &gt; 0</span>
                </label>
                <input
                    id="discount_reason_input"
                    type="text"
                    maxlength="200"
                    x-model="discountForm.reason"
                    placeholder="misal: Promo pelanggan tetap"
                    class="w-full min-h-[44px] bg-[#FAF6F0] border border-stone-200 rounded-xl px-3.5 py-2 text-xs text-stone-900 placeholder:text-stone-400 focus:ring-2 focus:ring-[#7B1113]/30 focus:border-[#7B1113]"
                />
            </div>

            <div class="flex items-center gap-3 pt-1">
                <button
                    type="button"
                    @click="discountModalOpen = false"
                    class="flex-1 min-h-[44px] py-2.5 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="busyAction"
                    class="flex-1 min-h-[44px] py-2.5 px-3 bg-[#7B1113] hover:bg-[#630E10] text-white text-xs font-bold rounded-xl transition shadow-xs disabled:opacity-50"
                >
                    Simpan Diskon
                </button>
            </div>
        </form>
    </div>
</template>

{{-- Modal Daftar Transaksi Lunas & Void Hari Ini --}}
<div
    x-show="paidModalOpen"
    x-cloak
    @keydown.escape.window="paidModalOpen = false"
    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-label="Daftar Transaksi Lunas Hari Ini"
>
    <div
        x-show="paidModalOpen"
        @click="paidModalOpen = false"
        class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    <div
        x-show="paidModalOpen"
        class="relative w-full max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-stone-200 p-5 sm:p-6 max-h-[88vh] flex flex-col z-10"
    >
        <div class="flex items-center justify-between pb-3 border-b border-stone-200/80">
            <div>
                <h3 class="text-base sm:text-lg font-extrabold text-[#7B1113]">
                    Transaksi Lunas Hari Ini
                </h3>
                <p class="text-xs text-stone-500 mt-0.5">
                    Cetak ulang struk (SALINAN) atau lakukan void (khusus Super Admin).
                </p>
            </div>
            <button
                type="button"
                @click="paidModalOpen = false"
                class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition"
                aria-label="Tutup daftar transaksi lunas"
            >
                ✕
            </button>
        </div>

        <div class="overflow-y-auto py-4 space-y-3 flex-1">
            <template x-if="recentPaidOrders.length === 0">
                <div class="text-center py-10 px-4 bg-[#FAF6F0] rounded-2xl border border-dashed border-stone-300">
                    <p class="text-sm font-bold text-stone-700">Belum ada transaksi lunas hari ini</p>
                    <p class="text-xs text-stone-500 mt-1">
                        Transaksi yang dibayar tunai akan muncul di sini.
                    </p>
                </div>
            </template>

            <template x-for="order in recentPaidOrders" :key="'paid-' + order.id_pos">
                <div class="rounded-2xl border border-stone-200 bg-[#FAF6F0]/60 p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-extrabold text-[#7B1113]" x-text="'#' + order.nomor_order"></span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border"
                                    :class="order.status === 'lunas'
                                        ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                                        : 'bg-rose-100 text-rose-800 border-rose-200'"
                                    x-text="order.status === 'lunas' ? 'Lunas' : 'Void'"
                                ></span>
                                <span class="text-[11px] text-stone-500" x-text="order.dibayar_at_wib"></span>
                            </div>
                            <div class="text-xs font-bold text-stone-800 mt-1">
                                <span x-text="order.nama_pelanggan || 'Umum'"></span>
                                <span class="text-stone-400 font-normal">&bull;</span>
                                <span class="text-stone-600 font-semibold" x-text="order.tipe === 'makan_sini' ? ('Makan Sini' + (order.no_meja ? ' (Meja ' + order.no_meja + ')' : '')) : 'Bungkus'"></span>
                            </div>
                            <div class="text-[11px] text-stone-500 mt-0.5" x-text="order.menu_count + ' Menu / ' + order.total_qty + ' Porsi • ' + (order.metode_bayar === 'qris' ? 'QRIS' : 'Tunai')"></div>
                            <template x-if="order.status === 'void' && order.void_alasan">
                                <div class="text-[11px] text-rose-700 font-semibold mt-1" x-text="'Alasan Void: ' + order.void_alasan"></div>
                            </template>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-sm font-black" :class="order.status === 'void' ? 'text-stone-400 line-through' : 'text-stone-900'" x-text="formatRupiah(order.total)"></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            @click="openReceiptModal(order, true)"
                            class="flex-1 min-h-[44px] px-3 py-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-800 text-xs font-bold rounded-xl transition"
                        >
                            Cetak Ulang Struk
                        </button>
                        <template x-if="permissions.can_void && order.status === 'lunas'">
                            <button
                                type="button"
                                @click="openVoidModal(order)"
                                :disabled="busyAction"
                                class="min-h-[44px] px-3.5 py-2 bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold rounded-xl transition"
                            >
                                Void
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

{{-- Modal Struk Pembayaran (Lunas / Salinan) --}}
<div
    x-show="receiptModalOpen"
    x-cloak
    @keydown.escape.window="receiptModalOpen = false"
    class="fixed inset-0 z-[110] flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-label="Struk Pembayaran"
>
    <div
        x-show="receiptModalOpen"
        @click="receiptModalOpen = false"
        class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    <div
        x-show="receiptModalOpen && receiptOrder"
        class="relative w-full max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-stone-200 p-5 sm:p-6 max-h-[90vh] flex flex-col z-10"
    >
        <div class="flex items-center justify-between pb-3 border-b border-stone-200/80">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base sm:text-lg font-extrabold text-[#7B1113]">
                        Struk Pembayaran
                    </h3>
                    <span
                        x-show="receiptIsCopy"
                        class="px-2 py-0.5 rounded-md bg-stone-800 text-white text-[10px] font-extrabold tracking-wider uppercase"
                    >
                        SALINAN
                    </span>
                </div>
                <p class="text-xs text-stone-500 mt-0.5" x-text="'Order #' + (receiptOrder?.nomor_order || '')"></p>
            </div>
            <button
                type="button"
                @click="receiptModalOpen = false"
                class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition"
                aria-label="Tutup modal struk"
            >
                ✕
            </button>
        </div>

        <div class="overflow-y-auto py-4 flex-1">
            <div class="bg-[#FAF6F0] border border-dashed border-stone-300 rounded-2xl p-4 font-mono text-xs space-y-2 text-stone-800">
                <div class="text-center">
                    <div class="font-bold text-sm">Rumah Makan Padang Tiga Putri</div>
                    <div class="text-[11px] text-stone-600">Sukatani, Bekasi</div>
                    <div x-show="receiptIsCopy" class="inline-block mt-1 px-2 py-0.5 border border-stone-800 text-[10px] font-bold tracking-widest">
                        SALINAN
                    </div>
                </div>

                <div class="border-t border-dashed border-stone-400 my-2"></div>

                <div class="flex justify-between">
                    <span>No. Order</span>
                    <span class="font-bold" x-text="'#' + (receiptOrder?.nomor_order || '')"></span>
                </div>
                <div class="flex justify-between">
                    <span>Waktu</span>
                    <span x-text="receiptOrder?.dibayar_at_wib || '-'"></span>
                </div>
                <div class="flex justify-between">
                    <span>Kasir</span>
                    <span x-text="receiptOrder?.kasir_name || kasirName"></span>
                </div>
                <div class="flex justify-between">
                    <span>Terminal</span>
                    <span x-text="receiptOrder?.kode_terminal || 'POS #01'"></span>
                </div>
                <div class="flex justify-between">
                    <span>Pelanggan</span>
                    <span x-text="(receiptOrder?.nama_pelanggan || 'Umum') + ' (' + (receiptOrder?.tipe === 'makan_sini' ? ('Makan Sini' + (receiptOrder?.no_meja ? ' Meja ' + receiptOrder.no_meja : '')) : 'Bungkus') + ')'"></span>
                </div>

                <div class="border-t border-dashed border-stone-400 my-2"></div>

                <template x-for="item in (receiptOrder?.items || [])" :key="'rcpt-' + item.id_menu">
                    <div>
                        <div class="font-bold" x-text="item.nama_snapshot"></div>
                        <div class="flex justify-between text-[11px]">
                            <span x-text="item.qty + ' x ' + formatRupiah(item.harga_snapshot)"></span>
                            <span x-text="formatRupiah(item.subtotal)"></span>
                        </div>
                    </div>
                </template>

                <template x-if="receiptOrder?.catatan">
                    <div class="p-2 bg-white/70 border border-dashed border-stone-300 rounded-lg text-[11px]">
                        <span class="font-bold">Catatan:</span>
                        <span x-text="receiptOrder.catatan"></span>
                    </div>
                </template>

                <div class="border-t border-dashed border-stone-400 my-2"></div>

                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span x-text="formatRupiah(receiptOrder?.subtotal || 0)"></span>
                </div>
                <template x-if="(receiptOrder?.diskon || 0) > 0">
                    <div class="flex justify-between">
                        <span>Diskon</span>
                        <span x-text="'-' + formatRupiah(receiptOrder.diskon)"></span>
                    </div>
                </template>
                <div class="flex justify-between font-bold text-sm pt-1">
                    <span>TOTAL</span>
                    <span x-text="formatRupiah(receiptOrder?.total || 0)"></span>
                </div>

                <div class="border-t border-dashed border-stone-400 my-2"></div>

                <div class="flex justify-between">
                    <span>Metode Bayar</span>
                    <span class="font-bold" x-text="receiptOrder?.metode_bayar === 'qris' ? 'QRIS' : 'Tunai (Cash)'"></span>
                </div>
                <div class="flex justify-between">
                    <span x-text="receiptOrder?.metode_bayar === 'qris' ? 'Dibayar via QRIS' : 'Tunai (Diterima)'"></span>
                    <span x-text="formatRupiah(receiptOrder?.uang_diterima || 0)"></span>
                </div>
                <div class="flex justify-between font-bold">
                    <span>Kembalian</span>
                    <span x-text="formatRupiah(receiptOrder?.kembalian || 0)"></span>
                </div>

                <div class="border-t border-dashed border-stone-400 my-2"></div>
                <div class="text-center text-[11px] font-bold">Terima kasih</div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 pt-2">
            <button
                type="button"
                @click="openPrintReceiptWindow()"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-[#7B1113] hover:bg-[#630E10] text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5"
            >
                <span x-text="receiptIsCopy ? 'Cetak Ulang' : 'Cetak Struk'"></span>
            </button>
            <button
                type="button"
                @click="receiptModalOpen = false"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition"
            >
                Selesai / Order Baru
            </button>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Void (Khusus Super Admin) --}}
<div
    x-show="voidModalOpen"
    x-cloak
    @keydown.escape.window="voidModalOpen = false"
    class="fixed inset-0 z-[115] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Void Transaksi Lunas"
>
    <div x-show="voidModalOpen" @click="voidModalOpen = false" class="fixed inset-0 bg-stone-900/60 backdrop-blur-xs"></div>

    <div x-show="voidModalOpen" class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-stone-200 p-5 space-y-4 z-10">
        <div>
            <h3 class="text-base font-extrabold text-rose-700">Void Transaksi Lunas</h3>
            <p class="text-xs text-stone-600 mt-1">
                Transaksi <strong x-text="'#' + (voidTargetOrder?.nomor_order || '')"></strong> akan di-void dan dikeluarkan dari laporan Keuangan.
            </p>
        </div>

        <template x-if="voidError">
            <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium" x-text="voidError"></div>
        </template>

        <div>
            <label for="void_reason_input" class="block text-xs font-bold text-stone-700 mb-1">
                Alasan Void <span class="text-rose-600">*Wajib</span>
            </label>
            <input
                id="void_reason_input"
                type="text"
                maxlength="255"
                x-model="voidReason"
                placeholder="misal: Salah input menu, dibatalkan atas persetujuan admin"
                class="w-full min-h-[44px] bg-[#FAF6F0] border border-stone-200 rounded-xl px-3.5 py-2 text-xs text-stone-900 focus:ring-2 focus:ring-rose-500/30 focus:border-rose-600"
            />
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                @click="voidModalOpen = false"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition"
            >
                Batal
            </button>
            <button
                type="button"
                @click="confirmVoidOrder()"
                :disabled="busyAction || !voidReason.trim()"
                class="flex-1 min-h-[44px] py-2.5 px-3 bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold rounded-xl transition disabled:opacity-50"
            >
                Konfirmasi Void
            </button>
        </div>
    </div>
</div>

{{-- Modal Perbesar Gambar QRIS Statis --}}
<div
    x-show="qrisModalOpen"
    x-cloak
    @keydown.escape.window="qrisModalOpen = false"
    class="fixed inset-0 z-[118] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-label="QRIS Pembayaran Warung"
>
    <div x-show="qrisModalOpen" @click="qrisModalOpen = false" class="fixed inset-0 bg-stone-900/70 backdrop-blur-xs"></div>

    <div x-show="qrisModalOpen" class="relative w-full max-w-sm bg-white rounded-3xl shadow-2xl border border-stone-200 p-5 space-y-4 z-10 text-center">
        <div class="flex items-center justify-between">
            <div class="text-left">
                <h3 class="text-base font-extrabold text-[#7B1113]">Scan QRIS untuk Membayar</h3>
                <p class="text-xs text-stone-500">
                    Nominal tagihan: <strong class="text-stone-900" x-text="formatRupiah(activeOrder?.total || 0)"></strong>
                </p>
            </div>
            <button
                type="button"
                @click="qrisModalOpen = false"
                class="min-w-[40px] min-h-[40px] flex items-center justify-center rounded-full bg-stone-100 text-stone-600 hover:bg-stone-200"
                aria-label="Tutup QRIS"
            >
                ✕
            </button>
        </div>

        <div class="bg-[#FAF6F0] p-3 rounded-2xl border border-[#EAE0D0]">
            <img :src="qrisUrl" alt="QRIS Pembayaran" class="w-full max-h-[60vh] object-contain mx-auto rounded-xl">
        </div>

        <p class="text-[11px] text-stone-500 leading-relaxed">
            Pelanggan memasukkan nominal secara manual. Setelah pembayaran masuk, tutup jendela ini lalu tekan <strong>PROSES BAYAR &amp; CETAK STRUK</strong>.
        </p>

        <button
            type="button"
            @click="qrisModalOpen = false"
            class="w-full min-h-[44px] py-2.5 px-4 bg-[#7B1113] hover:bg-[#630E10] text-white text-xs font-bold rounded-xl transition"
        >
            Tutup
        </button>
    </div>
</div>
