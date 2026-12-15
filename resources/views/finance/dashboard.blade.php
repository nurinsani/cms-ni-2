@extends('layouts.main')

@section('head-content')
    <div class="row mb-2 align-items-center">
        <div class="col-sm-6">
            <h1 class="m-0 font-weight-bold">{{ $title }}</h1>
        </div><!-- /.col -->
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right bg-transparent p-0 m-0">
                <li class="breadcrumb-item"><a href="{{ route('finance.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">Dashboard</li>
            </ol>
        </div><!-- /.col -->
    </div><!-- /.row -->
@endsection

@section('content')
    @push('css')
        <style>
            @media (max-width: 767.98px) {
                .small-box,
                .small-box .inner {
                    text-align: left !important;
                }

                .small-box .inner {
                    padding: 15px 18px !important;
                }
            }

            .info-box-link {
                color: inherit;
                text-decoration: none !important;
                display: block;
            }

            .info-box-link:hover .info-box {
                transform: translateY(-2px);
                box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .12) !important;
                transition: all .2s ease;
            }
        </style>
    @endpush

    {{-- Welcome Banner --}}
    <div class="card bg-gradient-primary shadow-sm mb-4 border-0">
        <div class="card-body d-flex justify-content-between align-items-center py-4 px-4">
            <div>
                <h4 class="font-weight-bold mb-1 text-white">Selamat Datang, {{ Auth::user()->name }}!</h4>
                <p class="mb-0 text-white-50">
                    Panel Finance &mdash; Kelola persetujuan pengajuan FPD (Uang Muka), laporan pertanggungjawaban (LPJ),
                    klaim pembelian, serta pencetakan dokumen.
                </p>
            </div>
        </div>
    </div>

    {{-- Small Boxes Summary (Approval) --}}
    <div class="row">
        {{-- Approval Pengajuan FPD --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="small-box bg-info shadow-sm">
                <div class="inner">
                    <h3>{{ $approval_um_count ?? 0 }}</h3>
                    <p class="font-weight-bold mb-1">Approval Pengajuan FPD</p>
                    <small>Menunggu persetujuan uang muka / FPD</small>
                </div>
                <div class="icon">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <a href="{{ url('finance/approval-peralatan') }}" class="small-box-footer">
                    Periksa FPD <i class="fas fa-arrow-circle-right ml-1"></i>
                </a>
            </div>
        </div>

        {{-- Approval Pengajuan LPJ --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="small-box bg-success shadow-sm">
                <div class="inner">
                    <h3>{{ $approval_lpj_count ?? 0 }}</h3>
                    <p class="font-weight-bold mb-1">Approval Pengajuan LPJ</p>
                    <small>Menunggu verifikasi laporan LPJ</small>
                </div>
                <div class="icon">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <a href="{{ url('finance/approval-lpj') }}" class="small-box-footer">
                    Periksa LPJ <i class="fas fa-arrow-circle-right ml-1"></i>
                </a>
            </div>
        </div>

        {{-- Approval Pengajuan Klaim --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="small-box bg-warning shadow-sm">
                <div class="inner">
                    <h3>{{ $approval_klaim_count ?? 0 }}</h3>
                    <p class="font-weight-bold mb-1">Approval Pengajuan Klaim</p>
                    <small>Menunggu persetujuan klaim pembelian</small>
                </div>
                <div class="icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <a href="{{ url('finance/klaim-pembelian') }}" class="small-box-footer">
                    Periksa Klaim <i class="fas fa-arrow-circle-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Ringkasan Dokumen Cetak --}}
    <div class="row mt-2">
        <div class="col-lg-4 col-md-6 col-12">
            <a href="{{ url('finance/approval-peralatan/approve') }}" class="info-box-link">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-print"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted font-weight-bold">Cetak Dokumen FPD</span>
                        <span class="info-box-number">{{ $cetak_fpd_count ?? 0 }} <small class="text-muted font-weight-normal">dokumen</small></span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <a href="{{ url('finance/approval-lpj/approve') }}" class="info-box-link">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-print"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted font-weight-bold">Cetak Dokumen LPJ</span>
                        <span class="info-box-number">{{ $cetak_lpj_count ?? 0 }} <small class="text-muted font-weight-normal">dokumen</small></span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <a href="{{ url('finance/approval-klaim/approve') }}" class="info-box-link">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-print text-white"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text text-muted font-weight-bold">Cetak Dokumen Klaim</span>
                        <span class="info-box-number">{{ $cetak_klaim_count ?? 0 }} <small class="text-muted font-weight-normal">dokumen</small></span>
                    </div>
                </div>
            </a>
        </div>
    </div>
@endsection
