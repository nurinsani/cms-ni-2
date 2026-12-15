<?php

namespace App\Http\Controllers\Finance;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Admin\Pengajuan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\HistoryApprove;
use App\Models\TransaksiKp;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Milon\Barcode\Facades\DNS2DFacade as DNS2D;

class ApprovalPeralatanController extends Controller
{
    private const FPD_APPROVED_STATUSES = [
        'lpj-admin',
        'lpj-atasan-akunting',
        'lpj-admin-head',
        'lpj-akunting-it',
        'lpj-finance',
        'selesai',
    ];

    private const FPD_ACTIVE_CETAK_STATUSES = [
        'lpj-admin',
        'lpj-atasan-akunting',
    ];

    public function index()
    {
        $data['title'] = 'Approval Peralatan';
        $data['pengajuan'] = Pengajuan::with(['area', 'pengajuan_details.jenis_peralatan.param_peralatan'])
            ->whereIn('status_approve', ['finance', 'kp-finance'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get();
        return view('finance.approval.pengajuan-peralatan.index', $data);
    }

    public function detail($id)
    {
        $title = 'Detail Pengajuan';
        $pengajuan = Pengajuan::findOrFail($id);
        return view('finance.approval.pengajuan-peralatan.detail', compact('pengajuan', 'title'));
    }

    public function detail_cetak($id)
    {
        $pengajuan = Pengajuan::with([
            'area',
            'user',
            'approval1',
            'approval2',
            'approval3',
            'approval4',
            'approval5',
            'approval6',
            'pengajuan_details.ap',
            'pengajuan_details.area',
            'pengajuan_details.region',
            'pengajuan_details.rekening',
            'pengajuan_details.jenis_peralatan.param_peralatan',
        ])->findOrFail($id);

        $printData = $this->buildApprovalPrintData($pengajuan, false);

        return view('finance.approval.pengajuan-peralatan.detail-cetak', array_merge([
            'title' => 'Preview Cetak FPD',
            'pengajuan' => $pengajuan,
        ], $printData));
    }

    public function cetak_pdf($id)
    {
        $pengajuan = Pengajuan::with([
            'area',
            'user',
            'approval1',
            'approval2',
            'approval3',
            'approval4',
            'approval5',
            'approval6',
            'pengajuan_details.ap',
            'pengajuan_details.area',
            'pengajuan_details.region',
            'pengajuan_details.rekening',
            'pengajuan_details.jenis_peralatan.param_peralatan',
        ])->findOrFail($id);

        if (!in_array($pengajuan->status_approve, self::FPD_APPROVED_STATUSES, true)) {
            return redirect()->back()->with('error', 'Dokumen FPD ini belum disetujui Finance sehingga belum dapat dicetak.');
        }

        $printData = $this->buildApprovalPrintData($pengajuan, true);

        $logoPath = public_path('images/logo-ni-green.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('finance.approval.pengajuan-peralatan.pdf-fpd', array_merge([
            'title' => 'FPD Pembelian - ' . $pengajuan->nomor,
            'pengajuan' => $pengajuan,
            'logoBase64' => $logoBase64,
            'printedAt' => now()->format('d-M-Y H:i'),
        ], $printData))->setPaper('a4', 'portrait');

        $safeNomor = preg_replace('/[^A-Za-z0-9\-_]/', '-', $pengajuan->nomor ?? (string) $pengajuan->id);
        $filename = 'FPD-' . $safeNomor . '.pdf';

        return $pdf->stream($filename);
    }

    private function buildApprovalPrintData(Pengajuan $pengajuan, bool $persist): array
    {
        $existingHistory = HistoryApprove::where('pengajuan_id', $pengajuan->id)->first();

        if ($existingHistory && !empty($existingHistory->barcode)) {
            $barcodeParts = explode('/', $existingHistory->barcode);
            $nomor_urut = end($barcodeParts) ?: '0001';
            $timestamp = $barcodeParts[1] ?? ($pengajuan->updated_at ?? $pengajuan->created_at ?? now())->format('Y-m-d-Hid');
        } else {
            $latestHistory = HistoryApprove::latest('id')->first();
            if ($latestHistory === null || empty($latestHistory->barcode)) {
                $nomor_urut = '0001';
            } else {
                $barcodeParts = explode('/', $latestHistory->barcode);
                $lastPart = end($barcodeParts);
                $lastNumber = is_numeric($lastPart) ? (int) $lastPart : 0;
                $nomor_urut = str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
            }
            $timestamp = ($pengajuan->updated_at ?? $pengajuan->created_at ?? now())->format('Y-m-d-Hid');
        }

        $makeCode = function ($userModel) use ($pengajuan, $timestamp, $nomor_urut): ?string {
            if (!$userModel) {
                return null;
            }
            return $pengajuan->id . '/' . $timestamp . '/' . $userModel->id . '/' . $nomor_urut;
        };

        $diajukan = $makeCode($pengajuan->user) ?? ($pengajuan->id . '/' . $timestamp . '/0/' . $nomor_urut);
        $kode_approve1 = $makeCode($pengajuan->approval1);
        $kode_approve2 = $makeCode($pengajuan->approval2);
        $kode_approve3 = $makeCode($pengajuan->approval3);
        $kode_approve4 = $makeCode($pengajuan->approval4);
        $kode_approve5 = $makeCode($pengajuan->approval5);
        $kode_approve6 = $makeCode($pengajuan->approval6);

        if ($persist) {
            if (!$existingHistory) {
                HistoryApprove::create([
                    'pengajuan_id' => $pengajuan->id,
                    'user_id' => $pengajuan->user_id,
                    'barcode' => $kode_approve4 ?? $kode_approve3 ?? $diajukan,
                ]);
            }

            if (!in_array($pengajuan->status_cetak, ['sudah-cetak-fpd', 'sudah-cetak-lpj'], true)) {
                // Update status_cetak tanpa mengubah updated_at agar timestamp QR Code tetap konsisten saat cetak ulang
                Pengajuan::where('id', $pengajuan->id)->update([
                    'status_cetak' => 'sudah-cetak-fpd',
                ]);
                $pengajuan->status_cetak = 'sudah-cetak-fpd';
            }
        }

        $makeQr = function (?string $code): ?string {
            if (empty($code)) {
                return null;
            }
            return 'data:image/png;base64,' . DNS2D::getBarcodePNG($code, 'QRCODE', 4, 4);
        };

        // Kumpulkan informasi rekening transfer secara unik & aman
        $rekeningList = collect();
        foreach ($pengajuan->pengajuan_details as $detail) {
            if ($detail->rekening) {
                $label = trim(($detail->rekening->nama_bank ?? '') . ' ' . ($detail->rekening->no_rek ?? '') . ' A/N ' . ($detail->rekening->atas_nama ?? ''));
            } elseif ($pengajuan->user) {
                $label = trim(($pengajuan->user->nama_bank ?? '') . ' ' . ($pengajuan->user->no_rek ?? '') . ' A/N ' . ($pengajuan->user->atas_nama ?? ''));
            } else {
                $label = '';
            }
            if ($label !== '' && $label !== 'A/N') {
                $rekeningList->push($label);
            }
        }
        $rekeningList = $rekeningList->unique()->values();

        return [
            'nomor_urut' => $nomor_urut,
            'diajukan' => $diajukan,
            'kode_approve1' => $kode_approve1,
            'kode_approve2' => $kode_approve2,
            'kode_approve3' => $kode_approve3,
            'kode_approve4' => $kode_approve4,
            'kode_approve5' => $kode_approve5,
            'kode_approve6' => $kode_approve6,
            'qr_diajukan' => $makeQr($diajukan),
            'qr_approve1' => $makeQr($kode_approve1),
            'qr_approve2' => $makeQr($kode_approve2),
            'qr_approve3' => $makeQr($kode_approve3),
            'qr_approve4' => $makeQr($kode_approve4),
            'qr_approve5' => $makeQr($kode_approve5),
            'qr_approve6' => $makeQr($kode_approve6),
            'rekeningList' => $rekeningList,
        ];
    }

    public function approve(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $pengajuan = Pengajuan::findOrfail($id);
            $pengajuan->status_approve = 'lpj-admin';
            $pengajuan->approval_4 = auth()->user()->id;
            $pengajuan->save();

            $uniqueKodeArea = $pengajuan->pengajuan_details->pluck('kode_branch')->unique()->count();


            foreach ($pengajuan->pengajuan_details as $item) {
                if ($uniqueKodeArea == 1) {
                    $keterangan = strtoupper('UM PEMBELIAN' . ' ' . $item->jenis_peralatan->nama_jenis . ' ' . 'WILAYAH' . ' ' . $pengajuan->area->area);
                } elseif ($item->kode_branch == '1010') {
                    $keterangan = strtoupper('UM PEMBELIAN' . ' ' . $item->jenis_peralatan->nama_jenis . ' ' . 'KANTOR PUSAT');
                } elseif ($uniqueKodeArea > 1 ) {
                    $keterangan = strtoupper('UM PEMBELIAN' . ' ' . $item->jenis_peralatan->nama_jenis . ' ' . 'AP' . ' ' . $item->ap->unit);
                }
                
                // $url_api = 'http://127.0.0.1:8000/api/transaksi'; // URL API lokal
                // $url_api = 'http://36.64.7.130:7117/nurinsani/api/transaksi_cms.php?function=insert_transaksi'; // URL API test
                // $url_api = 'http://192.168.88.4/nurinsani/api/transaksi_cms.php?function=insert_transaksi';// URL API production
                
                $url_api = 'http://192.168.88.4/nurinsani/api/transaksi_cms.php?function=insert_transaksi'; // URL API production
    
    
                $kode_transaksi = date('m').random_int(100000, 999999);
                $transaksiKp = TransaksiKp::create([
                    'kode_branch' => 1010,
                    'kode_transaksi' => 'BU'.'/'.'1010'.'/'.$kode_transaksi,
                    'kode_rekening' => '1010-1929000',
                    'tanggal_transaksi' => Carbon::now(),
                    'jenis_transaksi' => 'Bukti SYSTEM',
                    'keterangan' => $keterangan,
                    'debet' => $item->harga * $item->kuantitas,
                    'kredit' => 0
                ]);
    
                $transaksiApi = [
                    'unit' => $transaksiKp->kode_branch,
                    'kode_transaksi' => $transaksiKp->kode_transaksi,
                    'kode_rekening' => $transaksiKp->kode_rekening,
                    'tanggal_transaksi' => $transaksiKp->tanggal_transaksi->toDateString(),
                    'jenis_transaksi' => $transaksiKp->jenis_transaksi,
                    'keterangan_transaksi' => $transaksiKp->keterangan,
                    'debet' => $transaksiKp->debet,
                    'kredit' => $transaksiKp->kredit,
                    'tanggal_posting' => now()->toDateString(),
                    'keterangan_posting' => 'Post',
                    'id_admin' => auth()->id() ?? 1,
                ];
    
                $response = Http::timeout(30)
                ->asForm()
                ->withHeaders([
                    'Accept' => 'application/json',
                ])
                ->post($url_api, $transaksiApi);
    
                if ($response->successful()) {
                    Log::info("Transaksi berhasil", $response->json());
                } else {
                    Log::error("Error API", [
                        'status' => $response->status(),
                        'response' => $response->json()
                    ]);
                }
    
                $transaksiKp = TransaksiKp::create([
                    'kode_branch' => 1010,
                    'kode_transaksi' => 'BU'.'/'.'1010'.'/'.$kode_transaksi,
                    'kode_rekening' => '1010-1312000',
                    'tanggal_transaksi' => Carbon::now(),
                    'jenis_transaksi' => 'Bukti SYSTEM',
                    'keterangan' => $keterangan,
                    'debet' => 0,
                    'kredit' => $item->harga * $item->kuantitas,
                ]);
    
                $transaksiApi = [
                    'unit' => $transaksiKp->kode_branch,
                    'kode_transaksi' => $transaksiKp->kode_transaksi,
                    'kode_rekening' => $transaksiKp->kode_rekening,
                    'tanggal_transaksi' => $transaksiKp->tanggal_transaksi->toDateString(),
                    'jenis_transaksi' => $transaksiKp->jenis_transaksi,
                    'keterangan_transaksi' => $transaksiKp->keterangan,
                    'debet' => $transaksiKp->debet,
                    'kredit' => $transaksiKp->kredit,
                    'tanggal_posting' => now()->toDateString(),
                    'keterangan_posting' => 'Post',
                    'id_admin' => auth()->id() ?? 1,
                ];
    
                $response = Http::timeout(30)
                ->asForm()
                ->withHeaders([
                    'Accept' => 'application/json',
                ])
                ->post($url_api, $transaksiApi);
    
                if ($response->successful()) {
                    Log::info("Transaksi berhasil", $response->json());
                } else {
                    Log::error("Error API", [
                        'status' => $response->status(),
                        'response' => $response->json()
                    ]);
                }
            }



            DB::commit();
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
            $pengajuan->status_approve = 'pengurus';
            $pengajuan->approval_4 = auth()->user()->id;
            $pengajuan->save();
            DB::commit();
            return redirect()->back()->with('success', 'Data berhasil ditolak');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error($th->getMessage());
            return redirect()->back()->with('error', 'Data gagal ditolak');
        }
    }

    public function approve_peralatan(Request $request)
    {
        $filter = $request->get('filter', 'aktif');
        if (!in_array($filter, ['aktif', 'belum_cetak', 'semua'], true)) {
            $filter = 'aktif';
        }

        $baseQuery = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
            'pengajuan_details.area',
            'pengajuan_details.ap',
        ])->whereIn('status_approve', self::FPD_APPROVED_STATUSES);

        $aktifQuery = (clone $baseQuery)->where(function ($q) {
            $q->whereIn('status_approve', self::FPD_ACTIVE_CETAK_STATUSES)
                ->orWhereNull('status_cetak');
        });

        $belumCetakQuery = (clone $baseQuery)->where(function ($q) {
            $q->whereNull('status_cetak')
                ->orWhereNotIn('status_cetak', ['sudah-cetak-fpd', 'sudah-cetak-lpj']);
        });

        $countAktif = (clone $aktifQuery)->count();
        $countBelumCetak = (clone $belumCetakQuery)->count();
        $countSemua = (clone $baseQuery)->count();

        $query = match ($filter) {
            'belum_cetak' => $belumCetakQuery,
            'semua' => $baseQuery,
            default => $aktifQuery,
        };

        $data['title'] = 'Cetak FPD';
        $data['filter'] = $filter;
        $data['countAktif'] = $countAktif;
        $data['countBelumCetak'] = $countBelumCetak;
        $data['countSemua'] = $countSemua;
        $data['pengajuan'] = $query->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get();

        return view('finance.approval.pengajuan-peralatan.cetak-index', $data);
    }
}
