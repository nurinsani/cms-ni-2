@extends('layouts.main')

@section('head-content')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ $title }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('it.dashboard') }}">Home</a></li>
                <li class="breadcrumb-item active">{{ $title }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold mb-0">Pengaturan Nomor WA Approval Pengurus</h3>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0 pl-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <form action="{{ route('it.wa-setting.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label for="pengurus_to" class="form-label font-weight-bold">Nomor WA Pengurus</label>
                            <input type="text" name="pengurus_to" id="pengurus_to" class="form-control"
                                value="{{ old('pengurus_to', $setting->pengurus_to ?? $defaultTo) }}"
                                placeholder="Contoh: 08xxxxxxxxx atau 628xxxxxxxxx@s.whatsapp.net" required>
                            {{-- <small class="text-muted">
                                Bisa ketik langsung <code>0812...</code> / <code>62812...</code> (otomatis diubah ke format
                                <code>@s.whatsapp.net</code>), atau masukkan ID Grup <code>120363...@g.us</code>.
                            </small> --}}
                        </div>

                        <div class="form-group">
                            <label for="pengurus_user_id" class="form-label font-weight-bold">Akun Pengurus</label>
                            @php
                                $selectedUserId = old('pengurus_user_id', $setting->pengurus_user_id ?? $defaultUserId);
                            @endphp
                            <select name="pengurus_user_id" id="pengurus_user_id" class="form-control">
                                <option value="">-- Otomatis (User Role Pengurus Pertama) --</option>
                                @foreach ($pengurusUsers as $user)
                                    <option value="{{ $user->id }}"
                                        {{ (string) $selectedUserId === (string) $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} ({{ $user->email }})
                                    </option>
                                @endforeach
                            </select>
                            {{-- <small class="text-muted">
                                Opsional. Jika dikosongkan, sistem otomatis memakai user pertama yang memiliki role
                                <code>pengurus</code>.
                            </small> --}}
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                @php
                                    $isActive = old('is_active', $setting ? $setting->is_active : true);
                                @endphp
                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active"
                                    value="1" {{ $isActive ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="is_active">Aktifkan Notifikasi WA
                                    Approval Pengurus</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                            </button>

                            <button type="submit" form="form-test-wa" class="btn btn-outline-success"
                                onclick="document.getElementById('test_pengurus_to').value = document.getElementById('pengurus_to').value;">
                                <i class="fab fa-whatsapp mr-1"></i> Tes Kirim WA
                            </button>
                        </div>
                    </form>

                    <form id="form-test-wa" action="{{ route('it.wa-setting.test') }}" method="POST" class="d-none">
                        @csrf
                        <input type="hidden" name="pengurus_to" id="test_pengurus_to">
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
