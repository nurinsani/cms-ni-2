<?php

namespace App\Http\Controllers\Api\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengajuan;
use App\Models\PengajuanApproval;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApprovalKlaimController extends Controller
{
    /**
     * Daftar klaim pembelian yang menunggu approval pengurus.
     */
    public function index()
    {
        $klaim = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
        ])
            ->where('status_approve', 'klaim-pengurus')
            ->latest('tanggal_pengajuan')
            ->get();

        $data = $klaim->map(function ($row) {
            $coas = $row->pengajuan_details
                ->map(fn ($item) => $item->jenis_peralatan?->param_peralatan?->coa)
                ->filter()
                ->values();

            $jenisList = $row->pengajuan_details
                ->map(fn ($item) => $item->jenis_peralatan?->nama_jenis)
                ->filter()
                ->values();

            $moas = $row->pengajuan_details
                ->filter(fn ($item) => ! empty($item->moa))
                ->map(fn ($item) => [
                    'file' => $item->moa,
                    'url' => url('files/moa/' . $item->moa),
                ])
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
                'moa' => $moas,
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
     * Detail klaim pembelian beserta item, MOA, dan bukti pembelian.
     */
    public function detail($id)
    {
        $klaim = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
            'pengajuan_details.ap',
            'pengajuan_details.area',
            'pengajuan_details.rekening',
        ])->find($id);

        if (! $klaim) {
            return response()->json([
                'success' => false,
                'message' => 'Data klaim tidak ditemukan.',
            ], 404);
        }

        $items = $klaim->pengajuan_details->map(function ($item) use ($klaim) {
            $rekeningTransfer = $item->rekening_id === null
                ? [
                    'nama_bank' => $klaim->user?->nama_bank,
                    'no_rek' => $klaim->user?->no_rek,
                    'atas_nama' => $klaim->user?->atas_nama,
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
                'struk_pembelian_file' => $item->struk_pembelian,
                'struk_pembelian_url' => $item->struk_pembelian
                    ? url('files/struk_pembelian/' . $item->struk_pembelian)
                    : null,
                'keterangan' => $item->keterangan,
                'rekening_transfer' => $rekeningTransfer,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $klaim->id,
                'nomor' => $klaim->nomor,
                'kepada' => 'Ketua dan Pengurus KSPPS Nur Insani',
                'dari' => $klaim->user?->name,
                'area' => $klaim->area?->area,
                'tanggal_pengajuan' => $klaim->tanggal_pengajuan?->format('Y-m-d'),
                'status_approve' => $klaim->status_approve,
                'subtotal' => $klaim->subtotal(),
                'items' => $items,
            ],
        ]);
    }

    /**
     * Setujui klaim pembelian (status_approve -> klaim-finance).
     */
    public function approve(Request $request, $id)
    {
        $klaim = Pengajuan::find($id);

        if (! $klaim) {
            return response()->json([
                'success' => false,
                'message' => 'Data klaim tidak ditemukan.',
            ], 404);
        }

        if ($klaim->status_approve !== 'klaim-pengurus') {
            return response()->json([
                'success' => false,
                'message' => 'Klaim ini tidak dalam status menunggu approval pengurus.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $klaim->status_approve = 'klaim-finance';
            $klaim->approval_3 = $request->user()->id;
            $klaim->save();

            $approvedBy = $request->user()->name ?? (string) $request->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $klaim->nomor,
                'klaim-pengurus',
                'approved',
                $approvedBy
            );

            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($klaim, 'klaim-pengurus', 'approved', $approvedBy);
            }

            return response()->json([
                'success' => true,
                'message' => 'Klaim berhasil diapprove.',
                'data' => [
                    'id' => $klaim->id,
                    'nomor' => $klaim->nomor,
                    'status_approve' => $klaim->status_approve,
                    'approval_3' => $klaim->approval_3,
                ],
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('API Pengurus Approve Klaim Error: ' . $th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Data gagal diapprove.',
            ], 500);
        }
    }

    /**
     * Tolak klaim pembelian (status_approve -> klaim-akunting-it).
     */
    public function tolak(Request $request, $id)
    {
        $klaim = Pengajuan::find($id);

        if (! $klaim) {
            return response()->json([
                'success' => false,
                'message' => 'Data klaim tidak ditemukan.',
            ], 404);
        }

        if ($klaim->status_approve !== 'klaim-pengurus') {
            return response()->json([
                'success' => false,
                'message' => 'Klaim ini tidak dalam status menunggu approval pengurus.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $klaim->status_approve = 'klaim-akunting-it';
            $klaim->approval_3 = $request->user()->id;
            $klaim->save();

            $approvedBy = $request->user()->name ?? (string) $request->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $klaim->nomor,
                'klaim-pengurus',
                'rejected',
                $approvedBy
            );

            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($klaim, 'klaim-pengurus', 'rejected', $approvedBy);
            }

            return response()->json([
                'success' => true,
                'message' => 'Klaim berhasil ditolak.',
                'data' => [
                    'id' => $klaim->id,
                    'nomor' => $klaim->nomor,
                    'status_approve' => $klaim->status_approve,
                    'approval_3' => $klaim->approval_3,
                ],
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('API Pengurus Tolak Klaim Error: ' . $th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Data gagal ditolak.',
            ], 500);
        }
    }
}
