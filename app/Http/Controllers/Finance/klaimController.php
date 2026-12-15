<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Admin\Pengajuan;
use App\Models\Branch;
use App\Models\HistoryApprove;
use App\Models\TransaksiAp;
use App\Models\TransaksiKp;
use App\Services\FinancePrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class klaimController extends Controller
{
    public function index()
    {
        $data['title'] = 'Klaim Pembelian';
        $data['pengajuan'] = Pengajuan::where('status_approve', 'klaim-finance')
        ->get();
        return view('finance.approval.klaim.index', $data);
    }

    public function detail($id)
    {
        $title = 'Detail Klaim';
        $pengajuan = Pengajuan::findOrFail($id);
        // $pengajuan = Pengajuan::findOrFail($id);~

        $branch = Branch::where('code_area', 'kode_area')->get();
        return view('finance.approval.klaim.detail', compact('title', 'pengajuan', 'branch'));
    }

    public function approve_klaim(Request $request)
    {
        $filter = $request->get('filter', 'semua');
        if (!in_array($filter, ['semua', 'belum_cetak', 'sudah_cetak'], true)) {
            $filter = 'semua';
        }

        $baseQuery = Pengajuan::with([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
            'pengajuan_details.area',
            'pengajuan_details.ap',
        ])->where('status_approve', 'klaim-selesai');

        $belumCetakQuery = (clone $baseQuery)->where(function ($q) {
            $q->whereNull('status_cetak')
                ->orWhereNotIn('status_cetak', ['sudah-cetak-klaim', 'sudah-cetak-fpd']);
        });

        $sudahCetakQuery = (clone $baseQuery)->whereIn('status_cetak', ['sudah-cetak-klaim', 'sudah-cetak-fpd']);

        $countSemua = (clone $baseQuery)->count();
        $countBelumCetak = (clone $belumCetakQuery)->count();
        $countSudahCetak = (clone $sudahCetakQuery)->count();

        $query = match ($filter) {
            'belum_cetak' => $belumCetakQuery,
            'sudah_cetak' => $sudahCetakQuery,
            default => $baseQuery,
        };

        $data['title'] = 'Cetak Klaim';
        $data['filter'] = $filter;
        $data['countSemua'] = $countSemua;
        $data['countBelumCetak'] = $countBelumCetak;
        $data['countSudahCetak'] = $countSudahCetak;
        $data['pengajuan'] = $query->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get();

        return view('finance.approval.klaim.cetak-index', $data);
    }

    public function detail_cetak($id, FinancePrintService $printService)
    {
        $pengajuan = Pengajuan::with(FinancePrintService::PRINT_RELATIONS)->findOrFail($id);
        $printData = $printService->buildPrintData($pengajuan, false);

        return view('finance.approval.klaim.detail-cetak', array_merge([
            'title' => 'Preview Cetak Klaim',
            'pengajuan' => $pengajuan,
        ], $printData));
    }

    public function cetak_pdf($id, FinancePrintService $printService)
    {
        $pengajuan = Pengajuan::with(FinancePrintService::PRINT_RELATIONS)->findOrFail($id);

        if ($pengajuan->status_approve !== 'klaim-selesai') {
            return redirect()->back()->with('error', 'Dokumen Klaim ini belum selesai disetujui Finance sehingga belum dapat dicetak.');
        }

        $printData = $printService->buildPrintData($pengajuan, true, 'sudah-cetak-klaim');

        $pdf = Pdf::loadView('finance.approval.klaim.pdf-klaim', array_merge([
            'title' => 'Klaim Pembelian - ' . $pengajuan->nomor,
            'pengajuan' => $pengajuan,
        ], $printData))->setPaper('a4', 'portrait');

        return $pdf->stream($printService->safeFilename('KLAIM', $pengajuan));
    }

    public function approve(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $pengajuan = Pengajuan::findOrfail($id);
            $pengajuan->status_approve = 'klaim-selesai';
            $pengajuan->approval_4 = auth()->user()->id;
            $pengajuan->save();
            
            
            foreach ($pengajuan->pengajuan_details as $item) {

            } // jurnal klaim untuk cabang

            if ($item->kode_area == true) {
                $keterangan = strtoupper('KLAIM PEMBELIAN' . ' ' . $item->jenis_peralatan->nama_jenis . ' ' . 'WILAYAH' . ' ' . $item->area->area);
            } elseif ($item->kode_branch == '1010') {
                $keterangan = strtoupper('KLAIM PEMBELIAN' . ' ' . $item->jenis_peralatan->nama_jenis . ' ' . 'KANTOR PUSAT');
            } else {
                $keterangan = strtoupper('KLAIM PEMBELIAN' . ' ' . $item->jenis_peralatan->nama_jenis . ' ' . 'AP' . ' ' .  $item->ap->unit);
            }

            // $url_api = 'http://192.168.1.11:8080/api/transaksi'; // URL API lokal
            // $url_api = 'http://36.64.7.130:7117/nurinsani/api/transaksi_cms.php?function=insert_transaksi'; // URL API test
            $url_api = 'http://192.168.88.4/nurinsani/api/transaksi_cms.php?function=insert_transaksi';// URL API production


            // TODO buat foreach pada kp juga
            if ($item->kode_branch == '1010') {
                foreach ($pengajuan->pengajuan_details as $item) {
                    $kode_transaksi = date('m').random_int(100000, 999999);
                    $transaksiKp = TransaksiKp::create([
                        'kode_branch' => 1010,
                        'kode_transaksi' => 'BU'.'/'.'1010'.'/'.$kode_transaksi,
                        'kode_rekening' => '1010-'.$item->jenis_peralatan->param_peralatan->coa,
                        'tanggal_transaksi' => Carbon::now(),
                        'jenis_transaksi' => 'Bukti SYSTEM',
                        'keterangan' => $keterangan,
                        'debet' => $item->harga_pembelian * $item->kuantitas,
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
                        'kredit' => $item->harga_pembelian * $item->kuantitas,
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
            } else {
                if ($item->kode_branch == NULL) {
                    foreach ($pengajuan->pengajuan_details as $key => $cabang) {
                        $subtotal = 0;
                        $total = $cabang->harga * $cabang->kuantitas;
                        $subtotal = $subtotal + $total;
                        // Jurnal LPJ Pembelian Peralatan Cabang
                        $branch = Branch::where('code_area', $cabang->kode_area)
                        ->where('status_aktif', 'aktif')
                        ->get();
                        $total_branch = $branch->count();
    
                        // jurnal LPJ pembelian untuk cabang di KP
                        $kode_transaksi = date('m').random_int(100000, 999999);
                        foreach ($branch as $key => $data) {
                            $transaksiKp = TransaksiKp::create([
                                'kode_branch' => 1010,
                                'kode_transaksi' => 'BU'.'/'.'1010'.'/'.$kode_transaksi,
                                'kode_rekening' => '1010'.'-'.$data->GL,
                                'tanggal_transaksi' => Carbon::now(),
                                'jenis_transaksi' => 'Bukti SYSTEM',
                                'keterangan' => $keterangan,
                                'debet' => ($cabang->harga_pembelian * $cabang->kuantitas) / $total_branch,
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
                        }
            
                        $transaksiKp = TransaksiKp::create([
                            'kode_branch' => 1010,
                            'kode_transaksi' => 'BU'.'/'.'1010'.'/'.$kode_transaksi,
                            'kode_rekening' => '1010-1312000',
                            'tanggal_transaksi' => Carbon::now(),
                            'jenis_transaksi' => 'Bukti SYSTEM',
                            'keterangan' => $keterangan,
                            'debet' => 0,
                            'kredit' => $cabang->harga_pembelian * $cabang->kuantitas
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
                        // end jurnal LPJ pembelian untuk cabang di KP
    
                        // jurnal LPJ   pembelian untuk cabang di AP
                        $kode_transaksi = date('m').random_int(100000, 999999);
                        foreach ($branch as $key => $data) {
                            $transaksiAp = TransaksiAp::create([
                                'kode_branch' => $data->kode_branch,
                                'kode_transaksi' => 'BU'.'/'.$data->kode_branch.'/'.$kode_transaksi,
                                'kode_rekening' => $cabang->jenis_peralatan->param_peralatan->coa,
                                'tanggal_transaksi' => Carbon::now(),
                                'jenis_transaksi' => 'Bukti SYSTEM',
                                'keterangan' => $keterangan,
                                'debet' => ($cabang->harga_pembelian * $cabang->kuantitas) / $total_branch,
                                'kredit' => 0
                            ]);

                            $transaksiApi = [
                                'unit' => $transaksiAp->kode_branch,
                                'kode_transaksi' => $transaksiAp->kode_transaksi,
                                'kode_rekening' => $transaksiAp->kode_rekening,
                                'tanggal_transaksi' => $transaksiAp->tanggal_transaksi->toDateString(),
                                'jenis_transaksi' => $transaksiAp->jenis_transaksi,
                                'keterangan_transaksi' => $transaksiAp->keterangan,
                                'debet' => $transaksiAp->debet,
                                'kredit' => $transaksiAp->kredit,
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
    
                            $transaksiAp = TransaksiAp::create([
                                'kode_branch' => $data->kode_branch,
                                'kode_transaksi' => 'BU'.'/'.$data->kode_branch.'/'.$kode_transaksi,
                                'kode_rekening' => '2500000',
                                'tanggal_transaksi' => Carbon::now(),
                                'jenis_transaksi' => 'Bukti SYSTEM',
                                'keterangan' => $keterangan,
                                'debet' => 0,
                                'kredit' => ($cabang->harga_pembelian * $cabang->kuantitas) / $total_branch
                            ]);

                            $transaksiApi = [
                                'unit' => $transaksiAp->kode_branch,
                                'kode_transaksi' => $transaksiAp->kode_transaksi,
                                'kode_rekening' => $transaksiAp->kode_rekening,
                                'tanggal_transaksi' => $transaksiAp->tanggal_transaksi->toDateString(),
                                'jenis_transaksi' => $transaksiAp->jenis_transaksi,
                                'keterangan_transaksi' => $transaksiAp->keterangan,
                                'debet' => $transaksiAp->debet,
                                'kredit' => $transaksiAp->kredit,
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
                    }
                } else {
                    foreach ($pengajuan->pengajuan_details as $item) {
                        $kode_transaksi = date('m').random_int(100000, 999999);
                        $transaksiAp = TransaksiAp::create([
                            'kode_branch' => $item->kode_branch,
                            'kode_transaksi' => 'BU'.'/'.$item->kode_branch.'/'.$kode_transaksi,
                            'kode_rekening' => $item->jenis_peralatan->param_peralatan->coa,
                            'tanggal_transaksi' => Carbon::now(),
                            'jenis_transaksi' => 'Bukti SYSTEM',
                            'keterangan' => $keterangan,
                            'debet' => $item->harga_pembelian * $item->kuantitas,
                            'kredit' => 0
                        ]);

                        $transaksiApi = [
                            'unit' => $transaksiAp->kode_branch,
                            'kode_transaksi' => $transaksiAp->kode_transaksi,
                            'kode_rekening' => $transaksiAp->kode_rekening,
                            'tanggal_transaksi' => $transaksiAp->tanggal_transaksi->toDateString(),
                            'jenis_transaksi' => $transaksiAp->jenis_transaksi,
                            'keterangan_transaksi' => $transaksiAp->keterangan,
                            'debet' => $transaksiAp->debet,
                            'kredit' => $transaksiAp->kredit,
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
        
                        $transaksiAp = TransaksiAp::create([
                            'kode_branch' => $item->kode_branch,
                            'kode_transaksi' => 'BU'.'/'.$item->kode_branch.'/'.$kode_transaksi,
                            'kode_rekening' => '2500000',
                            'tanggal_transaksi' => Carbon::now(),
                            'jenis_transaksi' => 'Bukti SYSTEM',
                            'keterangan' => $keterangan,
                            'debet' => 0,
                            'kredit' => $item->harga_pembelian * $item->kuantitas,
                        ]);

                        $transaksiApi = [
                            'unit' => $transaksiAp->kode_branch,
                            'kode_transaksi' => $transaksiAp->kode_transaksi,
                            'kode_rekening' => $transaksiAp->kode_rekening,
                            'tanggal_transaksi' => $transaksiAp->tanggal_transaksi->toDateString(),
                            'jenis_transaksi' => $transaksiAp->jenis_transaksi,
                            'keterangan_transaksi' => $transaksiAp->keterangan,
                            'debet' => $transaksiAp->debet,
                            'kredit' => $transaksiAp->kredit,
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
                            'kode_rekening' => '1010'.'-'.$item->ap->GL,
                            'tanggal_transaksi' => Carbon::now(),
                            'jenis_transaksi' => 'Bukti SYSTEM',
                            'keterangan' => $keterangan,
                            'debet' => $item->harga_pembelian * $item->kuantitas,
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
                            'kredit' => $item->harga_pembelian * $item->kuantitas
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
                    } // jurnal klaim untuk cabang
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
            $pengajuan->status_approve = 'klaim-pengurus';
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
}