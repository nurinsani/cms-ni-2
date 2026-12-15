@extends('layouts.main')

@section('head-content')
    <div class="row mb-2 align-items-center">
        <div class="col-sm-6">
            <h1 class="m-0 font-weight-bold">{{ $title }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right bg-transparent p-0 m-0">
                <li class="breadcrumb-item"><a href="{{ route('finance.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item">Cetak</li>
                <li class="breadcrumb-item active">{{ $title }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title font-weight-bold mb-2 mb-md-0">Daftar Dokumen Cetak FPD</h3>

            <div class="btn-group btn-group-sm ml-md-auto" role="group" aria-label="Filter Cetak FPD">
                <a href="{{ route('finance.approval-peralatan.cetak', ['filter' => 'aktif']) }}"
                    class="btn {{ $filter === 'aktif' ? 'btn-primary' : 'btn-outline-primary' }}">
                    Siap Cetak
                    <span class="badge {{ $filter === 'aktif' ? 'badge-light text-primary' : 'badge-primary' }} ml-1">{{ $countAktif }}</span>
                </a>
                <a href="{{ route('finance.approval-peralatan.cetak', ['filter' => 'belum_cetak']) }}"
                    class="btn {{ $filter === 'belum_cetak' ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-warning text-dark' }}">
                    Belum Dicetak
                    <span class="badge {{ $filter === 'belum_cetak' ? 'badge-dark' : 'badge-warning' }} ml-1">{{ $countBelumCetak }}</span>
                </a>
                <a href="{{ route('finance.approval-peralatan.cetak', ['filter' => 'semua']) }}"
                    class="btn {{ $filter === 'semua' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                    Semua Riwayat
                    <span class="badge {{ $filter === 'semua' ? 'badge-light text-dark' : 'badge-secondary' }} ml-1">{{ $countSemua }}</span>
                </a>
            </div>
        </div>

        <div class="card-body table-responsive">
            <table id="example2" class="table table-bordered table-striped table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th width="45" class="text-center">No</th>
                        <th>Nomor FPD</th>
                        <th>Cabang / Area</th>
                        <th>COA</th>
                        <th>Keperluan</th>
                        <th class="text-right">Total Nominal</th>
                        <th class="text-center">Tgl Pengajuan</th>
                        <th class="text-center">Status Cetak</th>
                        <th width="195" class="text-center no-export">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuan as $data)
                        @php
                            $sudahCetak = in_array($data->status_cetak, ['sudah-cetak-fpd', 'sudah-cetak-lpj'], true);
                            $detailAreas = $data->pengajuan_details->map(fn($item) => $item->ap?->unit ?? $item->area?->area)->filter()->unique();
                        @endphp
                        <tr>
                            <td class="text-center align-middle">{{ $loop->iteration }}</td>
                            <td class="align-middle font-weight-bold text-dark">
                                {{ $data->nomor }}
                            </td>
                            <td class="align-middle">
                                {{ $detailAreas->isNotEmpty() ? $detailAreas->implode(', ') : ($data->area?->area ?? '-') }}
                            </td>
                            <td class="align-middle">
                                @forelse ($data->pengajuan_details as $item)
                                    <div>{{ $item->jenis_peralatan?->param_peralatan?->coa ?? '-' }}</div>
                                @empty
                                    <span class="text-muted">-</span>
                                @endforelse
                            </td>
                            <td class="align-middle">
                                @forelse ($data->pengajuan_details as $item)
                                    <div class="font-weight-bold">{{ $item->jenis_peralatan?->nama_jenis ?? '-' }}</div>
                                    @if ($item->merk || $item->type)
                                        <small class="text-muted d-block">{{ trim($item->merk . ' ' . $item->type) }}</small>
                                    @endif
                                @empty
                                    <span class="text-muted">-</span>
                                @endforelse
                            </td>
                            <td class="text-right align-middle font-weight-bold text-nowrap">
                                Rp {{ number_format($data->subtotal(), 0, ',', '.') }}
                            </td>
                            <td class="text-center align-middle text-nowrap">
                                {{ $data->tanggal_pengajuan ? $data->tanggal_pengajuan->format('d-M-Y') : '-' }}
                            </td>
                            <td class="text-center align-middle text-nowrap">
                                @if ($sudahCetak)
                                    <span class="badge badge-success px-2 py-1">
                                        <i class="fas fa-check-circle mr-1"></i> Sudah Dicetak
                                    </span>
                                @else
                                    <span class="badge badge-warning px-2 py-1">
                                        <i class="fas fa-clock mr-1"></i> Belum Dicetak
                                    </span>
                                @endif
                            </td>
                            <td class="text-center align-middle text-nowrap">
                                <a href="{{ route('finance.approval-peralatan.detail-cetak', $data->id) }}"
                                    class="btn btn-sm btn-outline-info mr-1" title="Preview Dokumen FPD">
                                    <i class="fas fa-eye mr-1"></i> Preview
                                </a>
                                <a href="{{ route('finance.approval-peralatan.cetak-pdf', $data->id) }}"
                                    target="_blank"
                                    class="btn btn-sm {{ $sudahCetak ? 'btn-outline-danger' : 'btn-danger' }}"
                                    title="{{ $sudahCetak ? 'Cetak Ulang PDF' : 'Cetak PDF FPD' }}">
                                    <i class="fas fa-file-pdf mr-1"></i> {{ $sudahCetak ? 'Cetak Ulang' : 'Cetak PDF' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="fas fa-folder-open fa-2x mb-2 d-block text-secondary"></i>
                                Tidak ada data FPD pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
