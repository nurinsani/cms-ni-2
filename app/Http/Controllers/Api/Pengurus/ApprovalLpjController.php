<?php

namespace App\Http\Controllers\Api\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengajuan;
use App\Models\PengajuanApproval;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApprovalLpjController extends Controller
{
    /**
     * Daftar LPJ yang menunggu approval pengurus.
     */
    public function index()
    {
        $lpj = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
        ])
            ->where('status_approve', 'lpj-pengurus')
            ->latest('tanggal_pengajuan')
            ->get();

        $data = $lpj->map(function ($row) {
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
                'total_uang_muka' => $row->subtotal(),
                'total_pembelian' => $row->total_pembelian(),
                'jumlah_item' => $row->pengajuan_details->count(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Detail LPJ beserta item pembelian dan bukti.
     */
    public function detail($id)
    {
        $lpj = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
            'pengajuan_details.ap',
            'pengajuan_details.area',
        ])->find($id);

        if (! $lpj) {
            return response()->json([
                'success' => false,
                'message' => 'Data LPJ tidak ditemukan.',
            ], 404);
        }

        $totalUangMuka = $lpj->subtotal();
        $totalPembelian = $lpj->total_pembelian();

        $items = $lpj->pengajuan_details->map(function ($item) {
            return [
                'id' => $item->id,
                'branch' => $item->ap?->unit ?? $item->area?->area,
                'coa' => $item->jenis_peralatan?->param_peralatan?->coa,
                'nama_jenis' => $item->jenis_peralatan?->nama_jenis,
                'merk' => $item->merk,
                'type' => $item->type,
                'kuantitas' => (int) $item->kuantitas,
                'nominal_pengajuan' => (int) $item->harga * (int) $item->kuantitas,
                'harga_pembelian' => (int) $item->harga_pembelian,
                'struk_pembelian_file' => $item->struk_pembelian,
                'struk_pembelian_url' => $item->struk_pembelian
                    ? url('images/lpj/struk_pembelian/' . $item->struk_pembelian)
                    : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $lpj->id,
                'nomor' => $lpj->nomor,
                'kepada' => 'Ketua dan Pengurus KSPPS Nur Insani',
                'dari' => $lpj->user?->name,
                'area' => $lpj->area?->area,
                'tanggal_pengajuan' => $lpj->tanggal_pengajuan?->format('Y-m-d'),
                'status_approve' => $lpj->status_approve,
                'total_uang_muka' => $totalUangMuka,
                'total_pembelian' => $totalPembelian,
                'kekurangan' => $totalPembelian > $totalUangMuka ? $totalPembelian - $totalUangMuka : 0,
                'sisa_pengembalian' => $totalUangMuka >= $totalPembelian ? $totalUangMuka - $totalPembelian : 0,
                'bukti_pengembalian_file' => $lpj->bukti_pengembalian,
                'bukti_pengembalian_url' => $lpj->bukti_pengembalian
                    ? url('images/lpj/bukti_pengembalian/' . $lpj->bukti_pengembalian)
                    : null,
                'items' => $items,
            ],
        ]);
    }

    /**
     * Setujui LPJ (status_approve -> lpj-finance).
     */
    public function approve(Request $request, $id)
    {
        $lpj = Pengajuan::find($id);

        if (! $lpj) {
            return response()->json([
                'success' => false,
                'message' => 'Data LPJ tidak ditemukan.',
            ], 404);
        }

        if ($lpj->status_approve !== 'lpj-pengurus') {
            return response()->json([
                'success' => false,
                'message' => 'LPJ ini tidak dalam status menunggu approval pengurus.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $lpj->status_approve = 'lpj-finance';
            $lpj->approval_3 = $request->user()->id;
            $lpj->save();

            $approvedBy = $request->user()->name ?? (string) $request->user()->id;
            $synced = PengajuanApproval::syncPendingStatus(
                $lpj->nomor,
                'lpj-pengurus',
                'approved',
                $approvedBy
            );

            DB::commit();

            if ($synced > 0) {
                app(WhatsAppService::class)->notifyPengurusAlreadyProcessed($lpj, 'lpj-pengurus', 'approved', $approvedBy);
            }

            return response()->json([
                'success' => true,
                'message' => 'LPJ berhasil diapprove.',
                'data' => [
                    'id' => $lpj->id,
                    'nomor' => $lpj->nomor,
                    'status_approve' => $lpj->status_approve,
                    'approval_3' => $lpj->approval_3,
                ],
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('API Pengurus Approve LPJ Error: ' . $th->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Data gagal diapprove.',
            ], 500);
        }
    }
}
