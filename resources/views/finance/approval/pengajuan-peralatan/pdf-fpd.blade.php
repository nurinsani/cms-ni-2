<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 18mm 14mm 18mm 14mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #1f2937;
            line-height: 1.4;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .header-table {
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 8px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            color: #000000;
            letter-spacing: 0.4px;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 10px;
            color: #000000;
            margin-top: 2px;
        }
        .meta-table {
            margin-bottom: 12px;
        }
        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .meta-label {
            width: 85px;
            color: #000000;
        }
        .meta-colon {
            width: 10px;
        }
        .transfer-box {
            border: 1px solid #dee2e6;
            background-color: #f8f9fa;
            padding: 8px 10px;
            margin-bottom: 14px;
        }
        .transfer-title {
            font-size: 9px;
            font-weight: bold;
            color: #495057;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .items-table {
            margin-bottom: 16px;
        }
        .items-table th {
            background-color: #f8f9fa;
            color: #212529;
            border: 1px solid #dee2e6;
            padding: 7px 6px;
            font-size: 9.5px;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #dee2e6;
            padding: 7px 6px;
            vertical-align: top;
            color: #212529;
        }
        .items-table tfoot td {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            font-weight: bold;
            padding: 7px 6px;
            color: #212529;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .text-muted {
            color: #6c757d;
            font-size: 8.5px;
        }
        .font-bold {
            font-weight: bold;
        }
        .sign-section {
            margin-top: 14px;
            page-break-inside: avoid;
        }
        .sign-table {
            margin-bottom: 12px;
        }
        .sign-table td {
            text-align: center;
            vertical-align: top;
            padding: 6px 8px;
        }
        .sign-box-table {
            width: 68%;
            margin-top: 6px;
        }
        .sign-box-table th {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 6px;
            font-size: 9.5px;
            text-align: center;
            color: #212529;
        }
        .sign-box-table td {
            border: 1px solid #dee2e6;
            padding: 10px 8px;
            text-align: center;
            vertical-align: top;
        }
        .qr-img {
            width: 68px;
            height: 68px;
            margin: 6px 0;
        }
        .sign-name {
            font-weight: bold;
            border-bottom: 1px solid #334155;
            display: inline-block;
            padding: 0 10px 2px 10px;
            margin-top: 4px;
        }
        .sign-role {
            font-size: 9px;
            font-weight: bold;
            color: #475569;
            margin-top: 3px;
        }
        .footer-note {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 8px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    {{-- Kop Surat --}}
    <table class="header-table">
        <tr>
            <td style="width: 24%;">
                @if (!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" alt="Logo" style="height: 44px;">
                @endif
            </td>
            <td style="width: 52%;" class="text-center">
                <div class="doc-title">FORMULIR PENGAJUAN DANA (FPD) PEMBELIAN</div>
                <div class="doc-subtitle">KSPPS NUR INSANI</div>
            </td>
            <td style="width: 24%;" class="text-right">
                <div class="text-muted">No. Dokumen</div>
                <div class="font-bold">{{ $pengajuan->nomor }}</div>
                <div class="text-muted">Urut QR: #{{ $nomor_urut }}</div>
            </td>
        </tr>
    </table>

    {{-- Meta Info --}}
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nomor</td>
            <td class="meta-colon">:</td>
            <td class="font-bold">{{ $pengajuan->nomor }}</td>
            <td class="meta-label">Tanggal</td>
            <td class="meta-colon">:</td>
            <td>{{ $pengajuan->tanggal_pengajuan ? $pengajuan->tanggal_pengajuan->format('d-M-Y') : '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kepada</td>
            <td class="meta-colon">:</td>
            <td>Ketua dan Pengurus KSPPS Nur Insani</td>
            <td class="meta-label">Area / Unit</td>
            <td class="meta-colon">:</td>
            <td>{{ $pengajuan->area?->area ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Dari</td>
            <td class="meta-colon">:</td>
            <td colspan="4">{{ $pengajuan->user?->name ?? '-' }}</td>
        </tr>
    </table>

    {{-- Tabel Item Pengajuan --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 18%;">Nama AP / Area</th>
                <th style="width: 12%;">COA</th>
                <th style="width: 31%;">Keperluan</th>
                <th style="width: 7%;" class="text-center">Qty</th>
                <th style="width: 13%;" class="text-right">Harga Satuan</th>
                <th style="width: 14%;" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengajuan->pengajuan_details as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $item->ap?->unit ?? $item->area?->area ?? $item->region?->region ?? '-' }}</td>
                    <td>{{ $item->jenis_peralatan?->param_peralatan?->coa ?? '-' }}</td>
                    <td>
                        <div class="font-bold">{{ $item->jenis_peralatan?->nama_jenis ?? '-' }}</div>
                        @if ($item->merk || $item->type)
                            <div class="text-muted">{{ trim($item->merk . ' ' . $item->type) }}</div>
                        @endif
                        @if (!empty($item->moa))
                            <div class="text-muted">MOA: {{ $item->moa }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->kuantitas }}</td>
                    <td class="text-right">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($item->harga * $item->kuantitas, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted">Tidak ada rincian item.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right">Total Uang Muka</td>
                <td class="text-right">Rp {{ number_format($pengajuan->subtotal(), 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Informasi Transfer Rekening --}}
    <div class="transfer-box">
        <div class="transfer-title">Keterangan Tujuan Transfer</div>
        @if ($rekeningList->isNotEmpty())
            @foreach ($rekeningList as $rek)
                <div class="font-bold">Transfer ke: {{ $rek }}</div>
            @endforeach
        @else
            <div class="text-muted">Informasi rekening tujuan belum dicantumkan.</div>
        @endif
    </div>

    {{-- Lembar Pengesahan / Tanda Tangan QR Code --}}
    <div class="sign-section">
        @php
            $topSigners = [];
            $topSigners[] = [
                'header' => 'Diajukan Oleh,',
                'qr' => $qr_diajukan,
                'name' => $pengajuan->user?->name ?? '-',
                'role' => 'Admin',
            ];

            if ($pengajuan->status_approve === 'lpj-atasan-akunting' && $pengajuan->approval5) {
                $topSigners[] = [
                    'header' => 'Diketahui Oleh,',
                    'qr' => $qr_approve5,
                    'name' => $pengajuan->approval5->name,
                    'role' => 'Supervisor Akunting',
                ];
            } elseif ($pengajuan->approval1) {
                $topSigners[] = [
                    'header' => 'Diketahui Oleh,',
                    'qr' => $qr_approve1,
                    'name' => $pengajuan->approval1->name,
                    'role' => 'Admin Head',
                ];
            } elseif ($pengajuan->approval6) {
                $topSigners[] = [
                    'header' => 'Diketahui Oleh,',
                    'qr' => $qr_approve6,
                    'name' => $pengajuan->approval6->name,
                    'role' => 'Head IT',
                ];
            }

            if ($pengajuan->approval3) {
                $topSigners[] = [
                    'header' => 'Disetujui Oleh,',
                    'qr' => $qr_approve3,
                    'name' => $pengajuan->approval3->name,
                    'role' => 'Pengurus',
                ];
            }

            $bottomSigners = [];
            if ($pengajuan->approval2 && $pengajuan->status_approve !== 'lpj-atasan-akunting') {
                $bottomSigners[] = [
                    'header' => 'Disetujui Oleh,',
                    'qr' => $qr_approve2,
                    'name' => $pengajuan->approval2->name,
                    'role' => 'Akunting',
                ];
            }
            if ($pengajuan->approval4) {
                $bottomSigners[] = [
                    'header' => 'Disetujui Oleh,',
                    'qr' => $qr_approve4,
                    'name' => $pengajuan->approval4->name,
                    'role' => 'Finance',
                ];
            }
        @endphp

        <table class="sign-table">
            <tr>
                @foreach ($topSigners as $signer)
                    <td style="width: {{ round(100 / count($topSigners), 2) }}%;">
                        <div>{{ $signer['header'] }}</div>
                        @if (!empty($signer['qr']))
                            <div><img src="{{ $signer['qr'] }}" alt="QR" class="qr-img"></div>
                        @else
                            <div style="height: 80px;"></div>
                        @endif
                        <div><span class="sign-name">{{ $signer['name'] }}</span></div>
                        <div class="sign-role">{{ $signer['role'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>

        @if (count($bottomSigners) > 0)
            <table class="sign-box-table" style="width: {{ count($bottomSigners) === 1 ? '36%' : '68%' }};">
                <thead>
                    <tr>
                        @foreach ($bottomSigners as $signer)
                            <th style="width: {{ round(100 / count($bottomSigners), 2) }}%;">{{ $signer['header'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @foreach ($bottomSigners as $signer)
                            <td>
                                @if (!empty($signer['qr']))
                                    <div><img src="{{ $signer['qr'] }}" alt="QR" class="qr-img"></div>
                                @else
                                    <div style="height: 80px;"></div>
                                @endif
                                <div><span class="sign-name">{{ $signer['name'] }}</span></div>
                                <div class="sign-role">{{ $signer['role'] }}</div>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        @endif
    </div>

    <div class="footer-note">
        Dokumen ini dicetak secara elektronik melalui CMS Nur Insani pada {{ $printedAt }} WIB &bull; Pengesahan menggunakan QR Code digital.
    </div>
</body>
</html>
