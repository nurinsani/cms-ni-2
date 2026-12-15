@extends('layouts.main')

@section('head-content')
    <div class="row mb-2 align-items-center">
        <div class="col-sm-6">
            <h1 class="m-0 font-weight-bold">{{ $title }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right bg-transparent p-0 m-0">
                <li class="breadcrumb-item"><a href="{{ route('finance.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('finance.approval-lpj.cetak') }}">Cetak LPJ</a></li>
                <li class="breadcrumb-item active">{{ $title }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    @php
        $totalUm = $lpj->subtotal();
        $totalBeli = $lpj->total_pembelian();
        $selisih = $totalUm - $totalBeli;
    @endphp

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <a href="{{ route('finance.approval-lpj.cetak') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
                @if ($lpj->status_cetak === 'sudah-cetak-lpj')
                    <span class="badge badge-success ml-2 px-2 py-1">
                        <i class="fas fa-check-circle mr-1"></i> Sudah Pernah Dicetak
                    </span>
                @else
                    <span class="badge badge-warning ml-2 px-2 py-1">
                        <i class="fas fa-clock mr-1"></i> Belum Cetak LPJ
                    </span>
                @endif
            </div>

            <div class="mt-2 mt-sm-0">
                <a href="{{ route('finance.approval-lpj.cetak-pdf', $lpj->id) }}" target="_blank"
                    class="btn btn-sm btn-danger font-weight-bold shadow-sm">
                    <i class="fas fa-file-pdf mr-1"></i> Cetak / Download PDF (LPJ)
                </a>
            </div>
        </div>

        <div class="card-body">
            {{-- Kop Preview --}}
            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                <img src="{{ asset('images/logo-ni-green.png') }}" alt="Logo Nur Insani" style="max-height: 55px;">
                <div class="text-center flex-grow-1 px-3">
                    <h4 class="font-weight-bold mb-0">LAPORAN PERTANGGUNGJAWABAN (LPJ) PEMBELIAN</h4>
                    <small class="text-muted">KSPPS NUR INSANI</small>
                </div>
                <div class="text-right small text-muted">
                    <div>No. Surat</div>
                    <div class="font-weight-bold text-dark">{{ $lpj->nomor }}</div>
                </div>
            </div>

            {{-- Informasi Umum --}}
            <div class="row mb-4">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td width="130" class="text-muted">Nomor</td>
                            <td width="15">:</td>
                            <td class="font-weight-bold">{{ $lpj->nomor }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kepada</td>
                            <td>:</td>
                            <td>Ketua dan Pengurus KSPPS Nur Insani</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Dari</td>
                            <td>:</td>
                            <td>{{ $lpj->user?->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal</td>
                            <td>:</td>
                            <td>{{ $lpj->tanggal_pengajuan ? $lpj->tanggal_pengajuan->format('d-M-Y') : '-' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <div class="bg-light border rounded p-3 h-100">
                        <div class="small text-uppercase font-weight-bold text-muted mb-1">
                            <i class="fas fa-file-invoice mr-1"></i> Bukti Pengembalian
                        </div>
                        @if (!empty($lpj->bukti_pengembalian))
                            <a href="{{ url('images/lpj/bukti_pengembalian/' . $lpj->bukti_pengembalian) }}"
                                target="_blank" class="btn btn-sm btn-outline-primary mt-1">
                                <i class="fas fa-paperclip mr-1"></i> {{ $lpj->bukti_pengembalian }}
                            </a>
                        @else
                            <div class="text-muted small">Tidak ada lampiran bukti pengembalian.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tabel Detail LPJ --}}
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th width="45" class="text-center">No</th>
                            <th>Nama AP / Area</th>
                            <th>COA</th>
                            <th>Nama Peralatan</th>
                            <th width="70" class="text-center">Qty</th>
                            <th class="text-right">Pengajuan (UM)</th>
                            <th class="text-right">Harga Pembelian</th>
                            <th>Struk Pembelian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lpj->pengajuan_details as $item)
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
                                    {{ number_format($item->harga * $item->kuantitas, 0, ',', '.') }}</td>
                                <td class="text-right align-middle font-weight-bold text-nowrap">Rp
                                    {{ number_format($item->harga_pembelian ?? 0, 0, ',', '.') }}</td>
                                <td class="align-middle">
                                    @if (empty($item->struk_pembelian))
                                        <span class="text-muted small">(tidak ada struk)</span>
                                    @else
                                        <a href="{{ url('images/lpj/struk_pembelian/' . $item->struk_pembelian) }}"
                                            target="_blank" class="btn btn-xs btn-outline-primary">
                                            <i class="fas fa-receipt mr-1"></i>
                                            {{ \Illuminate\Support\Str::limit($item->struk_pembelian, 24) }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">Tidak ada rincian item LPJ.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-light">
                        <tr>
                            <td colspan="6" class="text-right font-weight-bold">Total Uang Muka</td>
                            <td colspan="2" class="text-right font-weight-bold text-nowrap">Rp
                                {{ number_format($totalUm, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="6" class="text-right font-weight-bold">Total Pembelian</td>
                            <td colspan="2" class="text-right font-weight-bold text-nowrap">Rp
                                {{ number_format($totalBeli, 0, ',', '.') }}</td>
                        </tr>
                        @if ($selisih < 0)
                            <tr>
                                <td colspan="6" class="text-right font-weight-bold text-danger">Kekurangan</td>
                                <td colspan="2" class="text-right font-weight-bold text-danger text-nowrap">Rp
                                    {{ number_format(abs($selisih), 0, ',', '.') }}</td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="6" class="text-right font-weight-bold">Sisa / Pengembalian</td>
                                <td colspan="2" class="text-right font-weight-bold text-nowrap">Rp
                                    {{ number_format($selisih, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>

            {{-- Blok Tanda Tangan QR Code (Null-Safe) --}}
            <div class="mt-4 pt-3 border-top">
                <h6 class="font-weight-bold text-muted text-uppercase mb-3" style="font-size: 12px;">
                    <i class="fas fa-qrcode mr-1"></i> Lembar Pengesahan Digital
                </h6>

                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <p class="mb-2 text-muted small">Diajukan Oleh,</p>
                            <div class="my-2">
                                @if (!empty($qr_diajukan))
                                    <img src="{{ $qr_diajukan }}" alt="QR Diajukan" style="width: 80px; height: 80px;">
                                @endif
                            </div>
                            <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                {{ $lpj->user?->name ?? '-' }}</div>
                            <div class="small font-weight-bold text-muted mt-1">Admin</div>
                        </div>
                    </div>

                    @if ($lpj->approval1 || $lpj->approval6 || $lpj->approval5)
                        @php
                            if ($lpj->approval1) {
                                $diketahuiNama = $lpj->approval1->name;
                                $diketahuiJabatan = 'Admin Head';
                                $diketahuiQr = $qr_approve1 ?? null;
                            } elseif ($lpj->approval6) {
                                $diketahuiNama = $lpj->approval6->name;
                                $diketahuiJabatan = 'Head IT';
                                $diketahuiQr = $qr_approve6 ?? null;
                            } else {
                                $diketahuiNama = $lpj->approval5?->name ?? '-';
                                $diketahuiJabatan = 'Supervisor Akunting';
                                $diketahuiQr = $qr_approve5 ?? null;
                            }
                        @endphp
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3 h-100">
                                <p class="mb-2 text-muted small">Diketahui Oleh,</p>
                                <div class="my-2">
                                    @if ($diketahuiQr)
                                        <img src="{{ $diketahuiQr }}" alt="QR Diketahui"
                                            style="width: 80px; height: 80px;">
                                    @endif
                                </div>
                                <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">{{ $diketahuiNama }}
                                </div>
                                <div class="small font-weight-bold text-muted mt-1">{{ $diketahuiJabatan }}</div>
                            </div>
                        </div>
                    @endif

                    @if ($lpj->approval3)
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3 h-100">
                                <p class="mb-2 text-muted small">Disetujui Oleh,</p>
                                <div class="my-2">
                                    @if (!empty($qr_approve3))
                                        <img src="{{ $qr_approve3 }}" alt="QR Pengurus"
                                            style="width: 80px; height: 80px;">
                                    @endif
                                </div>
                                <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                    {{ $lpj->approval3->name }}</div>
                                <div class="small font-weight-bold text-muted mt-1">Pengurus</div>
                            </div>
                        </div>
                    @endif
                </div>

                @if ($lpj->approval2 || $lpj->approval4)
                    <div class="row mt-2">
                        @if ($lpj->approval2)
                            <div class="col-md-4 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <p class="mb-2 text-muted small">Disetujui Oleh,</p>
                                    <div class="my-2">
                                        @if (!empty($qr_approve2))
                                            <img src="{{ $qr_approve2 }}" alt="QR Akunting"
                                                style="width: 80px; height: 80px;">
                                        @endif
                                    </div>
                                    <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                        {{ $lpj->approval2->name }}</div>
                                    <div class="small font-weight-bold text-muted mt-1">Akunting</div>
                                </div>
                            </div>
                        @endif

                        @if ($lpj->approval4)
                            <div class="col-md-4 mb-3">
                                <div class="border rounded p-3 text-center h-100">
                                    <p class="mb-2 text-muted small">Disetujui Oleh,</p>
                                    <div class="my-2">
                                        @if (!empty($qr_approve4))
                                            <img src="{{ $qr_approve4 }}" alt="QR Finance"
                                                style="width: 80px; height: 80px;">
                                        @endif
                                    </div>
                                    <div class="font-weight-bold border-bottom pb-1 d-inline-block px-3">
                                        {{ $lpj->approval4->name }}</div>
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
