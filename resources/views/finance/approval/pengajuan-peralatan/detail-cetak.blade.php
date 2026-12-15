@extends('layouts.main')

@section('head-content')
    <div class="row mb-2 align-items-center">
        <div class="col-sm-6">
            <h1 class="m-0 font-weight-bold">{{ $title }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right bg-transparent p-0 m-0">
                <li class="breadcrumb-item"><a href="{{ route('finance.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item">
                    @if ($pengajuan->status_approve === 'klaim-selesai')
                        <a href="{{ url('finance/approval-klaim/approve') }}">Cetak Klaim</a>
                    @else
                        <a href="{{ route('finance.approval-peralatan.cetak') }}">Cetak FPD</a>
                    @endif
                </li>
                <li class="breadcrumb-item active">{{ $title }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    @php
        $isKlaim = $pengajuan->status_approve === 'klaim-selesai';
        $backUrl = match ($pengajuan->status_approve) {
            'finance', 'kp-finance' => url('finance/approval-peralatan'),
            'klaim-selesai' => url('finance/approval-klaim/approve'),
            default => route('finance.approval-peralatan.cetak'),
        };
    @endphp

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
                @if ($pengajuan->status_cetak === 'sudah-cetak-fpd')
                    <span class="badge badge-success ml-2 px-2 py-1">
                        <i class="fas fa-check-circle mr-1"></i> Sudah Pernah Dicetak
                    </span>
                @else
                    <span class="badge badge-warning ml-2 px-2 py-1">
                        <i class="fas fa-clock mr-1"></i> Belum Dicetak
                    </span>
                @endif
            </div>

            <div class="mt-2 mt-sm-0">
                @if ($isKlaim)
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-primary">
                        <i class="fas fa-print mr-1"></i> Print
                    </button>
                @else
                    <a href="{{ route('finance.approval-peralatan.cetak-pdf', $pengajuan->id) }}" target="_blank"
                        class="btn btn-sm btn-danger font-weight-bold shadow-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Cetak / Download PDF (FPD)
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            {{-- Kop Preview --}}
            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                <img src="{{ asset('images/logo-ni-green.png') }}" alt="Logo Nur Insani" style="max-height: 55px;">
                <div class="text-center flex-grow-1 px-3">
                    <h4 class="font-weight-bold mb-0">
                        {{ $isKlaim ? 'CETAK KLAIM PEMBELIAN' : 'FORMULIR PENGAJUAN DANA (FPD) PEMBELIAN' }}</h4>
                    <small class="text-muted">KSPPS NUR INSANI</small>
                </div>
                <div class="text-right small text-muted">
                    <div>No. Surat</div>
                    <div class="font-weight-bold text-dark">{{ $pengajuan->nomor }}</div>
                </div>
            </div>

            {{-- Informasi Umum --}}
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td width="130" class="text-muted">Nomor</td>
                            <td width="15">:</td>
                            <td class="font-weight-bold">{{ $pengajuan->nomor }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kepada</td>
                            <td>:</td>
                            <td>Ketua dan Pengurus KSPPS Nur Insani</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Dari</td>
                            <td>:</td>
                            <td>{{ $pengajuan->user?->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal</td>
                            <td>:</td>
                            <td>{{ $pengajuan->tanggal_pengajuan ? $pengajuan->tanggal_pengajuan->format('d-M-Y') : '-' }}
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <div class="bg-light border rounded p-3 h-100">
                        <div class="small text-uppercase font-weight-bold text-muted mb-1">
                            <i class="fas fa-university mr-1"></i> Tujuan Transfer Rekening
                        </div>
                        @if (isset($rekeningList) && $rekeningList->isNotEmpty())
                            @foreach ($rekeningList as $rek)
                                <div class="font-weight-bold text-dark">{{ $rek }}</div>
                            @endforeach
                        @else
                            <div class="text-muted small">Informasi rekening belum tersedia.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tabel Item Pengajuan (1 item = 1 baris agar selalu sejajar) --}}
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th width="45" class="text-center">No</th>
                            <th>Nama AP / Area</th>
                            <th>COA</th>
                            <th>Keperluan</th>
                            <th width="70" class="text-center">Qty</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Total</th>
                            <th>Berkas MOA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pengajuan->pengajuan_details as $item)
                            <tr>
                                <td class="text-center align-middle">{{ $loop->iteration }}</td>
                                <td class="align-middle">
                                    {{ $item->ap?->unit ?? ($item->area?->area ?? ($item->region?->region ?? '-')) }}</td>
                                <td class="align-middle">{{ $item->jenis_peralatan?->param_peralatan?->coa ?? '-' }}</td>
                                <td class="align-middle">
                                    <div class="font-weight-bold">{{ $item->jenis_peralatan?->nama_jenis ?? '-' }}</div>
                                    @if ($item->merk || $item->type)
                                        <small class="text-muted">{{ trim($item->merk . ' ' . $item->type) }}</small>
                                    @endif
                                </td>
                                <td class="text-center align-middle">{{ $item->kuantitas }}</td>
                                <td class="text-right align-middle text-nowrap">Rp
                                    {{ number_format($item->harga, 0, ',', '.') }}</td>
                                <td class="text-right align-middle font-weight-bold text-nowrap">Rp
                                    {{ number_format($item->harga * $item->kuantitas, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    @if (empty($item->moa))
                                        <span class="text-muted small">(tidak ada berkas)</span>
                                    @else
                                        <a href="{{ url('files/moa/' . $item->moa) }}" target="_blank"
                                            class="btn btn-xs btn-outline-primary">
                                            <i class="fas fa-paperclip mr-1"></i>
                                            {{ \Illuminate\Support\Str::limit($item->moa, 24) }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">Tidak ada rincian item pengajuan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-light">
                        <tr>
                            <td colspan="6" class="text-right font-weight-bold">Total Uang Muka</td>
                            <td colspan="2" class="text-right font-weight-bold" style="font-size: 1.05rem;">
                                Rp {{ number_format($pengajuan->subtotal(), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Blok Tanda Tangan QR Code (Null-Safe) --}}
            <div class="mt-4 pt-3 border-top">
                <h6 class="font-weight-bold text-muted text-uppercase mb-3" style="font-size: 12px;">
                    <i class="fas fa-qrcode mr-1"></i> Lembar Pengesahan Digital
                </h6>

                {{-- Baris 1: Diajukan, Diketahui, Disetujui Pengurus --}}
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <p class="mb-2 text-muted small">Diajukan Oleh,</p>
                            <div class="my-2">
                                @if (!empty($qr_diajukan))
                                    <img src="{{ $qr_diajukan }}" alt="QR Diajukan" style="width: 80px; height: 80px;">
                                @elseif (!empty($diajukan))
                                    {!! DNS2D::getBarcodeSVG($diajukan, 'QRCODE', 2, 2) !!}
                                @endif
                            </div>
                            <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                {{ $pengajuan->user?->name ?? '-' }}</div>
                            <div class="small font-weight-bold text-muted mt-1">Admin</div>
                        </div>
                    </div>

                    @if ($pengajuan->approval1 || $pengajuan->approval6 || $pengajuan->approval5)
                        @php
                            if ($pengajuan->status_approve === 'lpj-atasan-akunting' && $pengajuan->approval5) {
                                $diketahuiNama = $pengajuan->approval5->name;
                                $diketahuiJabatan = 'Supervisor Akunting';
                                $diketahuiQr = $qr_approve5 ?? null;
                                $diketahuiCode = $kode_approve5 ?? null;
                            } elseif ($pengajuan->approval1) {
                                $diketahuiNama = $pengajuan->approval1->name;
                                $diketahuiJabatan = 'Admin Head';
                                $diketahuiQr = $qr_approve1 ?? null;
                                $diketahuiCode = $kode_approve1 ?? null;
                            } else {
                                $diketahuiNama = $pengajuan->approval6?->name ?? '-';
                                $diketahuiJabatan = 'Head IT';
                                $diketahuiQr = $qr_approve6 ?? null;
                                $diketahuiCode = $kode_approve6 ?? null;
                            }
                        @endphp
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3 h-100">
                                <p class="mb-2 text-muted small">Diketahui Oleh,</p>
                                <div class="my-2">
                                    @if ($diketahuiQr)
                                        <img src="{{ $diketahuiQr }}" alt="QR Diketahui"
                                            style="width: 80px; height: 80px;">
                                    @elseif ($diketahuiCode)
                                        {!! DNS2D::getBarcodeSVG($diketahuiCode, 'QRCODE', 2, 2) !!}
                                    @endif
                                </div>
                                <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">{{ $diketahuiNama }}
                                </div>
                                <div class="small font-weight-bold text-muted mt-1">{{ $diketahuiJabatan }}</div>
                            </div>
                        </div>
                    @endif

                    @if ($pengajuan->approval3)
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3 h-100">
                                <p class="mb-2 text-muted small">Disetujui Oleh,</p>
                                <div class="my-2">
                                    @if (!empty($qr_approve3))
                                        <img src="{{ $qr_approve3 }}" alt="QR Pengurus"
                                            style="width: 80px; height: 80px;">
                                    @elseif (!empty($kode_approve3))
                                        {!! DNS2D::getBarcodeSVG($kode_approve3, 'QRCODE', 2, 2) !!}
                                    @endif
                                </div>
                                <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                    {{ $pengajuan->approval3->name }}</div>
                                <div class="small font-weight-bold text-muted mt-1">Pengurus</div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Baris 2: Akunting & Finance --}}
                @if ($pengajuan->approval2 || $pengajuan->approval4)
                    <div class="row mt-2">
                        @if ($pengajuan->approval2 && $pengajuan->status_approve !== 'lpj-atasan-akunting')
                            <div class="col-md-4 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <p class="mb-2 text-muted small">Disetujui Oleh,</p>
                                    <div class="my-2">
                                        @if (!empty($qr_approve2))
                                            <img src="{{ $qr_approve2 }}" alt="QR Akunting"
                                                style="width: 80px; height: 80px;">
                                        @elseif (!empty($kode_approve2))
                                            {!! DNS2D::getBarcodeSVG($kode_approve2, 'QRCODE', 2, 2) !!}
                                        @endif
                                    </div>
                                    <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                        {{ $pengajuan->approval2->name }}</div>
                                    <div class="small font-weight-bold text-muted mt-1">Akunting</div>
                                </div>
                            </div>
                        @endif

                        @if ($pengajuan->approval4)
                            <div class="col-md-4 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <p class="mb-2 text-muted small">Disetujui Oleh,</p>
                                    <div class="my-2">
                                        @if (!empty($qr_approve4))
                                            <img src="{{ $qr_approve4 }}" alt="QR Finance"
                                                style="width: 80px; height: 80px;">
                                        @elseif (!empty($kode_approve4))
                                            {!! DNS2D::getBarcodeSVG($kode_approve4, 'QRCODE', 2, 2) !!}
                                        @endif
                                    </div>
                                    <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                        {{ $pengajuan->approval4->name }}</div>
                                    <div class="small font-weight-bold text-muted mt-1">Finance</div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
