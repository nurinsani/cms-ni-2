<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengajuan;
use App\Models\PengajuanApproval;
use App\Services\WhatsAppService;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class klaimController extends Controller
{
    public function index()
    {
        $data['title'] = 'Klaim Pembelian';
        $data['pengajuan'] = Pengajuan::where('status_approve', 'klaim-pengurus')
        ->get();
        return view('pengurus.approval.klaim.index', $data);
    }

    public function detail($id)
    {
        $title = 'Detail Klaim';
        $pengajuan = Pengajuan::findOrFail($id);
        $branch = Branch::where('code_area', 'kode_area')->get();
        return view('pengurus.approval.klaim.detail', compact('title', 'pengajuan'));
    }

    public function approve(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $pengajuan = Pengajuan::findOrfail($id);
            $pengajuan->status_approve = 'klaim-finance';
            $pengajuan->approval_3 = auth()->user()->id;
            $pengajuan->save();

            $approvedBy = auth()->user()->name ?? (string) auth()->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $pengajuan->nomor,
                'klaim-pengurus',
                'approved',
                $approvedBy
            );
            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($pengajuan, 'klaim-pengurus', 'approved', $approvedBy);
            }

            return redirect()->back()->with('success', 'Data berhasil Approve');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error($th->getMessage());
            return redirect()->back()->with('error', 'Data gagal diapprove');
        }
    }

    public function tolak(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $pengajuan = Pengajuan::findOrfail($id);
            $pengajuan->status_approve = 'klaim-akunting-it';
            $pengajuan->approval_3 = auth()->user()->id;
            $pengajuan->save();

            $approvedBy = auth()->user()->name ?? (string) auth()->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $pengajuan->nomor,
                'klaim-pengurus',
                'rejected',
                $approvedBy
            );
            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($pengajuan, 'klaim-pengurus', 'rejected', $approvedBy);
            }

            return redirect()->back()->with('success', 'Data berhasil ditolak');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error($th->getMessage());
            return redirect()->back()->with('error', 'Data gagal ditolak');
        }
    }
}
