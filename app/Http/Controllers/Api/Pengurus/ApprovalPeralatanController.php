<?php

namespace App\Http\Controllers\Api\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengajuan;
use App\Models\PengajuanApproval;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApprovalPeralatanController extends Controller
{
    /**
     * Daftar pengajuan peralatan yang menunggu approval pengurus.
     */
    public function index()
    {
        $pengajuan = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
        ])
            ->where('status_approve', 'pengurus')
            ->latest('tanggal_pengajuan')
            ->get();

        $data = $pengajuan->map(function ($row) {
            $coas = $row->pengajuan_details
                ->map(fn ($item) => $item->jenis_peralatan?->param_peralatan?->coa)
                ->filter()
                ->values();

            $jenisList = $row->pengajuan_details
                ->map(fn ($item) => $item->jenis_peralatan?->nama_jenis)
                ->filter()
                ->values();

            return [
                'id' => $row->id,
                'nomor' => $row->nomor,
                'area' => $row->area?->area,
                'pemohon' => $row->user?->name,
                'tanggal_pengajuan' => $row->tanggal_pengajuan?->format('Y-m-d'),
                'status_approve' => $row->status_approve,
                'coa' => $coas,
                'keterangan_jenis' => $jenisList,
                'total_nominal' => $row->subtotal(),
                'jumlah_item' => $row->pengajuan_details->count(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Detail pengajuan peralatan beserta item dan informasi rekening.
     */
    public function detail($id)
    {
        $pengajuan = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
            'pengajuan_details.ap',
            'pengajuan_details.area',
            'pengajuan_details.rekening',
        ])->find($id);

        if (! $pengajuan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);
        }

        $items = $pengajuan->pengajuan_details->map(function ($item) use ($pengajuan) {
            $rekeningTransfer = $item->rekening_id === null
                ? [
                    'nama_bank' => $pengajuan->user?->nama_bank,
                    'no_rek' => $pengajuan->user?->no_rek,
                    'atas_nama' => $pengajuan->user?->atas_nama,
                ]
                : [
                    'nama_bank' => $item->rekening?->nama_bank,
                    'no_rek' => $item->rekening?->no_rek,
                    'atas_nama' => $item->rekening?->atas_nama,
                ];

            return [
                'id' => $item->id,
                'branch' => $item->ap?->unit ?? $item->area?->area,
                'coa' => $item->jenis_peralatan?->param_peralatan?->coa,
                'nama_jenis' => $item->jenis_peralatan?->nama_jenis,
                'merk' => $item->merk,
                'type' => $item->type,
                'kuantitas' => (int) $item->kuantitas,
                'harga' => (int) $item->harga,
                'total' => (int) $item->harga * (int) $item->kuantitas,
                'moa_file' => $item->moa,
                'moa_url' => $item->moa ? url('files/moa/' . $item->moa) : null,
                'keterangan' => $item->keterangan,
                'rekening_transfer' => $rekeningTransfer,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $pengajuan->id,
                'nomor' => $pengajuan->nomor,
                'kepada' => 'Ketua dan Pengurus KSPPS Nur Insani',
                'dari' => $pengajuan->user?->name,
                'area' => $pengajuan->area?->area,
                'tanggal_pengajuan' => $pengajuan->tanggal_pengajuan?->format('Y-m-d'),
                'status_approve' => $pengajuan->status_approve,
                'subtotal' => $pengajuan->subtotal(),
                'items' => $items,
            ],
        ]);
    }

    /**
     * Setujui pengajuan peralatan (status_approve -> finance).
     */
    public function approve(Request $request, $id)
    {
        $pengajuan = Pengajuan::find($id);

        if (! $pengajuan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);
        }

        if ($pengajuan->status_approve !== 'pengurus') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan ini tidak dalam status menunggu approval pengurus.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $pengajuan->status_approve = 'finance';
            $pengajuan->approval_3 = $request->user()->id;
            $pengajuan->save();

            $approvedBy = $request->user()->name ?? (string) $request->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $pengajuan->nomor,
                'um',
                'approved',
                $approvedBy
            );

            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($pengajuan, 'um', 'approved', $approvedBy);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diapprove.',
                'data' => [
                    'id' => $pengajuan->id,
                    'nomor' => $pengajuan->nomor,
                    'status_approve' => $pengajuan->status_approve,
                    'approval_3' => $pengajuan->approval_3,
                ],
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('API Pengurus Approve Error: ' . $th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Data gagal diapprove.',
            ], 500);
        }
    }

    /**
     * Tolak pengajuan peralatan (status_approve -> akunting-it).
     */
    public function tolak(Request $request, $id)
    {
        $pengajuan = Pengajuan::find($id);

        if (! $pengajuan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.',
            ], 404);
        }

        if ($pengajuan->status_approve !== 'pengurus') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan ini tidak dalam status menunggu approval pengurus.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $pengajuan->status_approve = 'akunting-it';
            $pengajuan->approval_3 = $request->user()->id;
            $pengajuan->save();

            $approvedBy = $request->user()->name ?? (string) $request->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $pengajuan->nomor,
                'um',
                'rejected',
                $approvedBy
            );

            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($pengajuan, 'um', 'rejected', $approvedBy);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil ditolak.',
                'data' => [
                    'id' => $pengajuan->id,
                    'nomor' => $pengajuan->nomor,
                    'status_approve' => $pengajuan->status_approve,
                    'approval_3' => $pengajuan->approval_3,
                ],
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('API Pengurus Tolak Error: ' . $th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Data gagal ditolak.',
            ], 500);
        }
    }
}
