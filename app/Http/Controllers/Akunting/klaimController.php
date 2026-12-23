<?php

namespace App\Http\Controllers\Akunting;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengajuan;
use App\Models\Admin\Peralatan;
use App\Models\Branch;
use App\Models\Inventaris;
use App\Models\RencanaPenyusutan;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class klaimController extends Controller
{
    public function index()
    {
        $data['title'] = 'Klaim Pembelian';
        $data['pengajuan'] = Pengajuan::with(['area', 'pengajuan_details.jenis_peralatan.param_peralatan', 'pengajuan_details.ap', 'pengajuan_details.area', 'user'])
            ->where('status_approve', 'klaim-akunting-it')
            ->orderBy('tanggal_pengajuan', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        return view('akunting.approval.klaim.index', $data);
    }

    public function detail($id)
    {
        $title = 'Detail Klaim';
        $pengajuan = Pengajuan::with(['area', 'pengajuan_details.jenis_peralatan.param_peralatan', 'pengajuan_details.ap', 'pengajuan_details.area', 'user'])
            ->findOrFail($id);
        return view('akunting.approval.klaim.detail', compact('title', 'pengajuan'));
    }

    public function approve(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $pengajuan = Pengajuan::findOrfail($id);
            $pengajuan->status_approve = 'klaim-pengurus';
            $pengajuan->approval_2 = auth()->user()->id;

            foreach ($pengajuan->pengajuan_details as $item) {
                if (($item->harga_pembelian / $item->kuantitas) >= 500000) {
                    if ($item->kode_branch == NULL) {
                        Inventaris::create([
                            'user_id' => auth()->user()->id,
                            'kode_branch' => $item->kode_area,
                            'status_branch' => $item->kode_user ?? 'AP',
                            'kode_peralatan' => 'INV-NI-'.$pengajuan->nomor,
                            'jenis' => strtoupper($item->jenis_peralatan->nama_jenis),
                            'merk' => strtoupper($item->merk),
                            'type' => strtoupper($item->type),
                            'tanggal_perolehan' => $item->updated_at,
                            'jumlah' => $item->kuantitas,
                            'harga_perolehan' => $item->harga_pembelian,
                            'umur' => 48,
                            'keterangan' => strtoupper($item->jenis_peralatan->nama_jenis . ' ' . $item->type . ' ' . $item->pengguna),
                            'pengguna' => strtoupper($item->pengguna)
                        ]);
                    } else {
                        Inventaris::create([
                            'user_id' => auth()->user()->id,
                            'kode_branch' => $item->kode_branch,
                            'status_branch' => $item->kode_user ?? 'AP',
                            'kode_peralatan' => 'INV-NI-'.$pengajuan->nomor,
                            'jenis' => strtoupper($item->jenis_peralatan->nama_jenis),
                            'merk' => strtoupper($item->merk),
                            'type' => strtoupper($item->type),
                            'tanggal_perolehan' => $item->updated_at,
                            'jumlah' => $item->kuantitas,
                            'harga_perolehan' => $item->harga_pembelian,
                            'umur' => 48,
                            'keterangan' => strtoupper($item->jenis_peralatan->nama_jenis . ' ' . $item->type . ' ' . $item->pengguna),
                            'pengguna' => strtoupper($item->pengguna)
                        ]);
                    }
                } else {
                    if ($item->kode_branch == NULL) {
                        Peralatan::create([
                            'user_id' => auth()->user()->id,
                            'kode_branch' => $item->kode_area,
                            'status_branch' => 'AP',
                            'kode_peralatan' => $pengajuan->nomor,
                            'jenis' => $item->jenis_peralatan->nama_jenis,
                            'merk' => $item->merk,
                            'type' => $item->type,
                            'tanggal_perolehan' => $item->updated_at,
                            'jumlah' => $item->kuantitas,
                            'harga_perolehan' => $item->harga_pembelian,
                            'keterangan' => $item->jenis_peralatan->nama_jenis . ' ' . $item->type
                        ]);
                    } else {
                        Peralatan::create([
                            'user_id' => auth()->user()->id,
                            'kode_branch' => $item->kode_branch,
                            'status_branch' => 'AP',
                            'kode_peralatan' => $pengajuan->nomor,
                            'jenis' => $item->jenis_peralatan->nama_jenis,
                            'merk' => $item->merk,
                            'type' => $item->type,
                            'tanggal_perolehan' => $item->updated_at,
                            'jumlah' => $item->kuantitas,
                            'harga_perolehan' => $item->harga_pembelian,
                            'keterangan' => $item->jenis_peralatan->nama_jenis . ' ' . $item->type
                        ]);
                    }
                }
            }

            $pengajuan->save();
            DB::commit();

            app(WhatsAppService::class)->notifyPengurusApproval($pengajuan, 'klaim-pengurus');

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
            $pengajuan->status_approve = 'admin';
            $pengajuan->approval_1 = auth()->user()->id;
            $pengajuan->save();
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil Tolak');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error($th->getMessage());
            return redirect()->back()->with('error', 'Data gagal ditolak');
        }
    }
}
