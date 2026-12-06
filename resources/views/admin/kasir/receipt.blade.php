<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk #{{ $order->nomor_order }} — RM Padang Tiga Putri</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 16px;
            background: #f5f0e8;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            color: #1c1917;
            font-size: 12px;
            line-height: 1.45;
        }
        .toolbar {
            max-width: {{ $paperWidth === '58' ? '260px' : '340px' }};
            margin: 0 auto 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            border: 1px solid #d6d3d1;
            background: #ffffff;
            color: #1c1917;
            padding: 8px 12px;
            border-radius: 8px;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary {
            background: #7B1113;
            border-color: #7B1113;
            color: #ffffff;
        }
        .receipt-paper {
            width: 100%;
            max-width: {{ $paperWidth === '58' ? '58mm' : '80mm' }};
            margin: 0 auto;
            background: #ffffff;
            padding: 14px 12px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: 700; }
        .divider {
            border-top: 1px dashed #78716c;
            margin: 8px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        .badge {
            display: inline-block;
            border: 1px solid #1c1917;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            margin-top: 4px;
        }
        .badge-void {
            border-color: #991b1b;
            color: #991b1b;
        }
        .item-block {
            margin-bottom: 5px;
        }
        .note-box {
            background: #fafaf9;
            border: 1px dashed #a8a29e;
            padding: 5px 6px;
            font-size: 11px;
            margin: 6px 0;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt-paper {
                box-shadow: none;
                border-radius: 0;
                max-width: {{ $paperWidth === '58' ? '58mm' : '80mm' }};
                width: {{ $paperWidth === '58' ? '58mm' : '80mm' }};
                padding: 2mm;
            }
            @page {
                size: {{ $paperWidth === '58' ? '58mm' : '80mm' }} auto;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div style="display:flex; gap:6px;">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                Cetak Struk
            </button>
            <a href="{{ route('kasir.orders.receipt', ['posOrder' => $order->id_pos, 'copy' => $isCopy ? 1 : 0, 'width' => $paperWidth === '80' ? '58' : '80']) }}" class="btn">
                {{ $paperWidth === '80' ? '58mm' : '80mm' }}
            </a>
        </div>
        <a href="{{ route('kasir.index') }}" class="btn">
            Kembali ke Kasir
        </a>
    </div>

    @php
        $waktuWib = ($order->dibayar_at ?? $order->updated_at ?? $order->created_at)
            ?->copy()
            ->setTimezone('Asia/Jakarta')
            ->format('d/m/Y H:i') . ' WIB';
    @endphp

    <div class="receipt-paper">
        <div class="text-center">
            <div class="bold" style="font-size: 14px;">Rumah Makan Padang Tiga Putri</div>
            <div>Sukatani, Bekasi</div>
            @if ($isCopy)
                <div class="badge">SALINAN</div>
            @endif
            @if ($order->status === \App\Models\PosOrder::STATUS_VOID)
                <div class="badge badge-void">VOID / DIBATALKAN</div>
            @endif
        </div>

        <div class="divider"></div>

        <div class="row">
            <span>No. Order</span>
            <span class="bold">#{{ $order->nomor_order }}</span>
        </div>
        <div class="row">
            <span>Waktu</span>
            <span>{{ $waktuWib }}</span>
        </div>
        <div class="row">
            <span>Kasir</span>
            <span>{{ $order->kasir?->nama_lengkap ?? '-' }}</span>
        </div>
        <div class="row">
            <span>Terminal</span>
            <span>{{ $order->kode_terminal ?: 'POS #01' }}</span>
        </div>
        <div class="row">
            <span>Tipe</span>
            <span>
                {{ $order->tipe === \App\Models\PosOrder::TIPE_MAKAN_SINI ? 'Makan Sini' : 'Bungkus' }}
                @if ($order->tipe === \App\Models\PosOrder::TIPE_MAKAN_SINI && $order->no_meja)
                    (Meja {{ $order->no_meja }})
                @endif
            </span>
        </div>
        <div class="row">
            <span>Pelanggan</span>
            <span>{{ $order->nama_pelanggan ?: 'Umum' }}</span>
        </div>

        <div class="divider"></div>

        @foreach ($order->items as $item)
            <div class="item-block">
                <div class="bold">{{ $item->nama_snapshot }}</div>
                <div class="row">
                    <span>{{ $item->qty }} x Rp {{ number_format($item->harga_snapshot, 0, ',', '.') }}</span>
                    <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach

        @if ($order->catatan)
            <div class="note-box">
                <span class="bold">Catatan:</span> {{ $order->catatan }}
            </div>
        @endif

        <div class="divider"></div>

        <div class="row">
            <span>Subtotal</span>
            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
        </div>
        @if ((int) $order->diskon > 0)
            <div class="row">
                <span>Diskon</span>
                <span>-Rp {{ number_format($order->diskon, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="row bold" style="font-size: 13px; margin-top: 3px;">
            <span>TOTAL</span>
            <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
        </div>

        <div class="divider"></div>

        <div class="row">
            <span>Metode Bayar</span>
            <span class="bold">{{ ($order->metode_bayar ?? 'tunai') === 'qris' ? 'QRIS' : 'Tunai (Cash)' }}</span>
        </div>
        <div class="row">
            <span>{{ ($order->metode_bayar ?? 'tunai') === 'qris' ? 'Dibayar via QRIS' : 'Tunai (Diterima)' }}</span>
            <span>Rp {{ number_format((int) $order->uang_diterima, 0, ',', '.') }}</span>
        </div>
        <div class="row bold">
            <span>Kembalian</span>
            <span>Rp {{ number_format((int) $order->kembalian, 0, ',', '.') }}</span>
        </div>

        @if ($order->status === \App\Models\PosOrder::STATUS_VOID && $order->void_alasan)
            <div class="note-box" style="border-color: #991b1b; color: #991b1b;">
                <span class="bold">Alasan Void:</span> {{ $order->void_alasan }}
            </div>
        @endif

        <div class="divider"></div>

        <div class="text-center" style="margin-top: 6px;">
            <div class="bold">Terima kasih</div>
            <div style="font-size: 10px; color: #57534e;">Selamat menikmati hidangan kami</div>
        </div>
    </div>

    @if (! $isCopy)
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 250);
            });
        </script>
    @endif
</body>
</html>
