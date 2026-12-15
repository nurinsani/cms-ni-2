<?php

namespace App\Services;

use App\Models\Admin\Pengajuan;
use App\Models\HistoryApprove;
use Milon\Barcode\Facades\DNS2DFacade as DNS2D;

class FinancePrintService
{
    public const PRINT_RELATIONS = [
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
    ];

    /**
     * Siapkan data QR Code, rekening, logo, dan (opsional) simpan HistoryApprove & status_cetak.
     */
    public function buildPrintData(
        Pengajuan $pengajuan,
        bool $persist = false,
        string $cetakStatusValue = 'sudah-cetak-fpd',
        array $preserveStatuses = []
    ): array {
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

            $shouldPreserve = in_array($pengajuan->status_cetak, $preserveStatuses, true);
            if (!$shouldPreserve && $pengajuan->status_cetak !== $cetakStatusValue) {
                // Update langsung tanpa mengubah updated_at agar timestamp QR Code tetap permanen
                Pengajuan::where('id', $pengajuan->id)->update([
                    'status_cetak' => $cetakStatusValue,
                ]);
                $pengajuan->status_cetak = $cetakStatusValue;
            }
        }

        $makeQr = function (?string $code): ?string {
            if (empty($code)) {
                return null;
            }
            return 'data:image/png;base64,' . DNS2D::getBarcodePNG($code, 'QRCODE', 4, 4);
        };

        // Kumpulkan rekening tujuan transfer secara unik & null-safe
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

        $logoPath = public_path('images/logo-ni-green.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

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
            'logoBase64' => $logoBase64,
            'printedAt' => now()->format('d-M-Y H:i'),
        ];
    }

    public function safeFilename(string $prefix, Pengajuan $pengajuan): string
    {
        $safeNomor = preg_replace('/[^A-Za-z0-9\-_]/', '-', $pengajuan->nomor ?? (string) $pengajuan->id);
        return $prefix . '-' . $safeNomor . '.pdf';
    }
}
