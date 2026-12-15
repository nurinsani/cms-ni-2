@php
    $isCetakFpd = request()->is('finance/approval-peralatan/approve*')
        || request()->is('finance/approval-peralatan/detail-cetak*')
        || request()->is('finance/approval-peralatan/cetak-pdf*');
    $isCetakLpj = request()->is('finance/approval-lpj/approve*')
        || request()->is('finance/approval-lpj/detail-cetak*')
        || request()->is('finance/approval-lpj/cetak-pdf*');
    $isCetakKlaim = request()->is('finance/approval-klaim/approve*')
        || request()->is('finance/approval-klaim/detail-cetak*')
        || request()->is('finance/approval-klaim/cetak-pdf*');
    $isFinanceCetakActive = $isCetakFpd || $isCetakLpj || $isCetakKlaim;

    $isApprovalFpd = (request()->is('finance/approval-peralatan') || request()->is('finance/approval-peralatan/*')) && !$isCetakFpd;
    $isApprovalLpj = (request()->is('finance/approval-lpj') || request()->is('finance/approval-lpj/*')) && !$isCetakLpj;
    $isApprovalKlaim = request()->is('finance/klaim-pembelian*') || request()->is('finance/klaim*') || (request()->is('finance/approval-klaim/*') && !$isCetakKlaim);
    $isFinanceApprovalActive = $isApprovalFpd || $isApprovalLpj || $isApprovalKlaim;
@endphp

<li class="nav-item">
    <a href="{{ route('finance.dashboard') }}" class="nav-link {{ request()->is('finance/dashboard*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-tachometer-alt"></i>
        <p>
            Dashboard
        </p>
    </a>
</li>

<li class="nav-item has-treeview {{ $isFinanceApprovalActive ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ $isFinanceApprovalActive ? 'active' : '' }}">
        <i class="nav-icon fas fa-check-double"></i>
        <p>
            Approval <i class="fas fa-angle-left right"></i>
        </p>
    </a>
    <ul class="nav nav-treeview">
        <li class="nav-item">
            <a href="{{ url('finance/approval-peralatan') }}"
                class="nav-link {{ $isApprovalFpd ? 'active' : '' }}">
                <i class="nav-icon far fa-circle"></i>
                <p>
                    Pengajuan FPD
                </p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ url('finance/approval-lpj') }}"
                class="nav-link {{ $isApprovalLpj ? 'active' : '' }}">
                <i class="nav-icon far fa-circle"></i>
                <p>
                    Pengajuan LPJ
                </p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ url('finance/klaim-pembelian') }}"
                class="nav-link {{ $isApprovalKlaim ? 'active' : '' }}">
                <i class="nav-icon far fa-circle"></i>
                <p>
                    Pengajuan Klaim
                </p>
            </a>
        </li>
    </ul>
</li>

<li class="nav-item has-treeview {{ $isFinanceCetakActive ? 'menu-open' : '' }}">
    <a href="#" class="nav-link {{ $isFinanceCetakActive ? 'active' : '' }}">
        <i class="nav-icon fas fa-print"></i>
        <p>
            Cetak <i class="fas fa-angle-left right"></i>
        </p>
    </a>
    <ul class="nav nav-treeview">
        <li class="nav-item">
            <a href="{{ url('finance/approval-peralatan/approve') }}"
                class="nav-link {{ $isCetakFpd ? 'active' : '' }}">
                <i class="nav-icon far fa-circle"></i>
                <p>
                    FPD
                </p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ url('finance/approval-lpj/approve') }}"
                class="nav-link {{ $isCetakLpj ? 'active' : '' }}">
                <i class="nav-icon far fa-circle"></i>
                <p>
                    LPJ
                </p>
            </a>
        </li>

        <li class="nav-item">
            <a href="{{ url('finance/approval-klaim/approve') }}"
                class="nav-link {{ $isCetakKlaim ? 'active' : '' }}">
                <i class="nav-icon far fa-circle"></i>
                <p>
                    Klaim
                </p>
            </a>
        </li>
    </ul>
</li>

<li class="nav-item">
    <a href="{{ url('/update-password') }}" class="nav-link {{ request()->is('update-password*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-lock"></i>
        <p>
            Ganti Password
        </p>
    </a>
</li>
