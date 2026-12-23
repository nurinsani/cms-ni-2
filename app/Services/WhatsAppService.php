<?php

namespace App\Services;

use App\Models\Admin\Pengajuan;
use App\Models\PengajuanApproval;
use App\Models\User;
use App\Models\WaSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;

class WhatsAppService
{
    protected string $baseUrl;
    protected ?string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.whatsapp.url'), '/');
        $this->apiKey = config('services.whatsapp.api_key');
    }

    /**
     * Kirim pesan teks ke WhatsApp Gateway.
     * Mengembalikan ['sent' => bool, 'message_id' => ?string].
     */
    public function sendMessage(string $to, string $message): array
    {
        if (empty($this->baseUrl) || empty($to)) {
            return ['sent' => false, 'message_id' => null];
        }

        try {
            $headers = ['Accept' => 'application/json'];
            if (! empty($this->apiKey)) {
                $headers['x-api-key'] = $this->apiKey;
            }

            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($this->baseUrl . '/send-message', [
                    'to' => $to,
                    'message' => $message,
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $messageId = is_array($body)
                    ? ($body['messageId'] ?? ($body['data']['messageId'] ?? null))
                    : null;

                Log::info('WA send-message berhasil', ['to' => $to, 'response' => $body ?? $response->body()]);
                return ['sent' => true, 'message_id' => $messageId];
            }

            Log::error('WA send-message gagal', [
                'to' => $to,
                'status' => $response->status(),
                'response' => $response->json() ?? $response->body(),
            ]);
            return ['sent' => false, 'message_id' => null];
        } catch (\Throwable $th) {
            Log::error('WA send-message exception: ' . $th->getMessage());
            return ['sent' => false, 'message_id' => null];
        }
    }

    /**
     * Kirim pesan beserta lampiran file (Base64) ke WhatsApp Gateway.
     * Mengembalikan ['sent' => bool, 'message_id' => ?string].
     */
    public function sendAttachment(string $to, string $filePath, string $caption = '', ?string $fileName = null): array
    {
        if (empty($this->baseUrl) || empty($to) || ! is_file($filePath)) {
            return ['sent' => false, 'message_id' => null];
        }

        try {
            $binary = file_get_contents($filePath);
            if ($binary === false) {
                return ['sent' => false, 'message_id' => null];
            }

            $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';
            $fileName = $fileName ?: basename($filePath);

            $headers = ['Accept' => 'application/json'];
            if (! empty($this->apiKey)) {
                $headers['x-api-key'] = $this->apiKey;
            }

            $response = Http::timeout(90)
                ->withHeaders($headers)
                ->post($this->baseUrl . '/send-message-attach', [
                    'to' => $to,
                    'fileBase64' => base64_encode($binary),
                    'fileName' => $fileName,
                    'mimetype' => $mimeType,
                    'caption' => $caption,
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $messageId = is_array($body)
                    ? ($body['messageId'] ?? ($body['data']['messageId'] ?? null))
                    : null;

                Log::info('WA send-message-attach berhasil', ['to' => $to, 'file' => $fileName, 'messageId' => $messageId]);
                return ['sent' => true, 'message_id' => $messageId];
            }

            Log::error('WA send-message-attach gagal', [
                'to' => $to,
                'file' => $fileName,
                'status' => $response->status(),
                'response' => $response->json() ?? $response->body(),
            ]);
            return ['sent' => false, 'message_id' => null];
        } catch (\Throwable $th) {
            Log::error('WA send-message-attach exception: ' . $th->getMessage());
            return ['sent' => false, 'message_id' => null];
        }
    }

    /**
     * Kirim notifikasi approval pengurus beserta lampiran dokumen (MOA/Struk) dan instruksi balas YA/TOLAK.
     */
    public function notifyPengurusApproval(Pengajuan $pengajuan, string $jenisPengajuan = 'um'): void
    {
        $setting = WaSetting::current();
        if ($setting && ! $setting->is_active) {
            Log::info('Notifikasi WA Pengurus dinonaktifkan melalui menu Setting WA.');
            return;
        }

        $to = $setting?->pengurus_to ?: (string) config('services.whatsapp.pengurus_to');
        if (empty($to)) {
            Log::warning('Nomor WA pengurus belum dikonfigurasi (Setting WA / .env), notifikasi WA dilewati.');
            return;
        }

        $pengajuan->loadMissing([
            'area',
            'user',
            'pengajuan_details.jenis_peralatan.param_peralatan',
            'pengajuan_details.ap',
            'pengajuan_details.area',
        ]);

        $judulMap = [
            'um' => '*APPROVAL PENGAJUAN UM / PERALATAN (PENGURUS)*',
            'lpj-pengurus' => '*APPROVAL LPJ PEMBELIAN (PENGURUS)*',
            'klaim-pengurus' => '*APPROVAL KLAIM PEMBELIAN (PENGURUS)*',
        ];
        $judul = $judulMap[$jenisPengajuan] ?? '*APPROVAL PENGAJUAN (PENGURUS)*';

        $lines = [
            $judul,
            'Nomor: ' . $pengajuan->nomor,
            'Area: ' . ($pengajuan->area?->area ?? $pengajuan->code_area ?? '-'),
            'Pemohon: ' . ($pengajuan->user?->name ?? '-'),
            'Tanggal: ' . ($pengajuan->tanggal_pengajuan ? $pengajuan->tanggal_pengajuan->format('d-m-Y') : '-'),
            '',
            '*Rincian Barang:*',
        ];

        $attachmentPaths = [];
        foreach ($pengajuan->pengajuan_details as $idx => $item) {
            $branch = $item->ap?->unit ?? $item->area?->area ?? '-';
            $namaJenis = $item->jenis_peralatan?->nama_jenis ?? '-';
            $qty = (int) $item->kuantitas;

            if ($jenisPengajuan === 'lpj-pengurus') {
                $nominalUangMuka = number_format((int) $item->harga * $qty, 0, ',', '.');
                $nominalBeli = number_format((int) $item->harga_pembelian, 0, ',', '.');
                $lines[] = ($idx + 1) . ". {$namaJenis} ({$item->merk} {$item->type}) - {$branch} | UM: Rp {$nominalUangMuka} | Beli: Rp {$nominalBeli}";

                if (! empty($item->struk_pembelian)) {
                    $strukPath = $this->resolveFilePath($item->struk_pembelian, ['images/lpj/struk_pembelian', 'files/struk_pembelian']);
                    if ($strukPath && ! in_array($strukPath, $attachmentPaths, true)) {
                        $attachmentPaths[] = $strukPath;
                    }
                }
            } else {
                $totalItem = number_format((int) $item->harga * $qty, 0, ',', '.');
                $lines[] = ($idx + 1) . ". {$namaJenis} ({$item->merk} {$item->type}) - {$branch} | Qty: {$qty} | Rp {$totalItem}";

                if (! empty($item->moa)) {
                    $moaPath = $this->resolveFilePath($item->moa, ['files/moa']);
                    if ($moaPath && ! in_array($moaPath, $attachmentPaths, true)) {
                        $attachmentPaths[] = $moaPath;
                    }
                }

                if ($jenisPengajuan === 'klaim-pengurus' && ! empty($item->struk_pembelian)) {
                    $strukPath = $this->resolveFilePath($item->struk_pembelian, ['files/struk_pembelian']);
                    if ($strukPath && ! in_array($strukPath, $attachmentPaths, true)) {
                        $attachmentPaths[] = $strukPath;
                    }
                }
            }
        }

        if ($jenisPengajuan === 'lpj-pengurus' && ! empty($pengajuan->bukti_pengembalian)) {
            $buktiPath = $this->resolveFilePath($pengajuan->bukti_pengembalian, ['images/lpj/bukti_pengembalian', 'files/bukti_pengembalian']);
            if ($buktiPath && ! in_array($buktiPath, $attachmentPaths, true)) {
                $attachmentPaths[] = $buktiPath;
            }
        }

        $lines[] = '';
        if ($jenisPengajuan === 'lpj-pengurus') {
            $uangMuka = $pengajuan->subtotal();
            $pembelian = $pengajuan->total_pembelian();
            $lines[] = '*Total Uang Muka:* Rp ' . number_format($uangMuka, 0, ',', '.');
            $lines[] = '*Total Pembelian:* Rp ' . number_format($pembelian, 0, ',', '.');
            if ($pembelian > $uangMuka) {
                $lines[] = '*Kekurangan:* Rp ' . number_format($pembelian - $uangMuka, 0, ',', '.');
            } else {
                $lines[] = '*Sisa/Pengembalian:* Rp ' . number_format($uangMuka - $pembelian, 0, ',', '.');
            }
        } else {
            $lines[] = '*Total Nominal:* Rp ' . number_format($pengajuan->subtotal(), 0, ',', '.');
        }

        $lines[] = '';
        $lines[] = 'Balas pesan ini dengan ketik:';
        $lines[] = '- *YA* untuk Menyetujui';
        $lines[] = '- *TOLAK* untuk Menolak';

        $message = implode("\n", $lines);

        $result = ['sent' => false, 'message_id' => null];
        if (count($attachmentPaths) === 1 && strtolower(pathinfo($attachmentPaths[0], PATHINFO_EXTENSION)) === 'pdf') {
            $result = $this->sendAttachment($to, $attachmentPaths[0], $message);
            if (! $result['sent']) {
                $result = $this->sendMessage($to, $message);
            }
        } elseif (count($attachmentPaths) > 0) {
            $mergedPdf = $this->mergeAttachmentsToPdf($attachmentPaths, $pengajuan->nomor);
            if ($mergedPdf) {
                $safeNomor = preg_replace('/[^A-Za-z0-9_-]/', '_', $pengajuan->nomor);
                $result = $this->sendAttachment($to, $mergedPdf, $message, "lampiran_{$safeNomor}.pdf");
                @unlink($mergedPdf);

                if (! $result['sent']) {
                    $result = $this->sendMessage($to, $message);
                }
            } else {
                // Fallback jika ada PDF terkompresi yang tidak didukung parser gratis FPDI
                $firstPath = array_shift($attachmentPaths);
                $result = $this->sendAttachment($to, $firstPath, $message);

                if (! $result['sent']) {
                    $result = $this->sendMessage($to, $message);
                } else {
                    foreach ($attachmentPaths as $extraPath) {
                        $this->sendAttachment($to, $extraPath, 'Lampiran tambahan - ' . $pengajuan->nomor);
                    }
                }
            }
        } else {
            $result = $this->sendMessage($to, $message);
        }

        if ($result['sent']) {
            $pengurusUserId = $setting?->pengurus_user_id
                ?: (config('services.whatsapp.pengurus_user_id')
                    ?: User::role('pengurus')->value('id'));

            PengajuanApproval::create([
                'id_approval' => $pengajuan->nomor,
                'jenis_pengajuan' => $jenisPengajuan,
                'user_id' => $pengurusUserId ?: null,
                'whatsapp_message_id' => $result['message_id'],
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Kirim informasi ke WA Pengurus bahwa pengajuan sudah disetujui/ditolak lewat Web/Mobile.
     */
    public function notifyPengurusAlreadyProcessed(
        Pengajuan $pengajuan,
        string $jenisPengajuan,
        string $status,
        string $approvedBy
    ): void {
        $setting = WaSetting::current();
        if ($setting && ! $setting->is_active) {
            return;
        }

        $to = $setting?->pengurus_to ?: (string) config('services.whatsapp.pengurus_to');
        if (empty($to)) {
            return;
        }

        $pengajuan->loadMissing(['area', 'user']);

        $jenisLabelMap = [
            'um' => 'UM (Uang Muka)',
            'lpj-pengurus' => 'LPJ (Pertanggungjawaban)',
            'klaim-pengurus' => 'Klaim Pembelian',
        ];
        $jenisLabel = $jenisLabelMap[$jenisPengajuan] ?? 'Pengajuan';
        $pemohon = $pengajuan->user?->name ?? '-';
        $area = $pengajuan->area?->area ?? $pengajuan->code_area ?? '-';
        $nominal = $jenisPengajuan === 'lpj-pengurus'
            ? $pengajuan->total_pembelian()
            : $pengajuan->subtotal();
        $nominalText = 'Rp ' . number_format((int) $nominal, 0, ',', '.');
        $aksi = $status === 'approved' ? 'disetujui' : 'ditolak';
        $aksiLabel = $status === 'approved' ? 'Disetujui oleh' : 'Ditolak oleh';
        $waktu = now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB';

        $message = implode("\n", [
            'ℹ️ *INFO APPROVAL*',
            "Pengajuan *{$jenisLabel}* dari *{$pemohon}* ({$area}) sudah *{$aksi}* di Web.",
            '',
            "Jenis: {$jenisLabel}",
            "Pemohon: {$pemohon}",
            "Area: {$area}",
            "Nominal: {$nominalText}",
            "{$aksiLabel}: {$approvedBy}",
            "Waktu: {$waktu}",
        ]);

        $this->sendMessage($to, $message);
    }

    /**
     * Gabungkan banyak file lampiran (PDF / JPG / PNG) menjadi 1 file PDF sementara.
     */
    protected function mergeAttachmentsToPdf(array $paths, string $nomor): ?string
    {
        $tempFiles = [];

        try {
            $pdf = new Fpdi();

            foreach ($paths as $path) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if ($ext === 'pdf') {
                    $sourcePath = $path;

                    try {
                        $pageCount = $pdf->setSourceFile($sourcePath);
                    } catch (\Throwable $e) {
                        // Jika PDF terkompresi (v1.5+), normalkan ke PDF v1.4 dengan Ghostscript jika tersedia
                        $normalized = $this->normalizePdfWithGhostscript($sourcePath);
                        if (! $normalized) {
                            throw $e;
                        }
                        $tempFiles[] = $normalized;
                        $sourcePath = $normalized;
                        $pageCount = $pdf->setSourceFile($sourcePath);
                    }

                    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                        $templateId = $pdf->importPage($pageNo);
                        $size = $pdf->getTemplateSize($templateId);
                        $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                        $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                        $pdf->useTemplate($templateId);
                    }
                } elseif (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                    $imgInfo = @getimagesize($path);
                    if (! $imgInfo) {
                        continue;
                    }

                    $pdf->AddPage('P', 'A4');
                    $maxW = 190; // mm (A4 210mm - 20mm margin)
                    $maxH = 277; // mm (A4 297mm - 20mm margin)
                    $ratio = min($maxW / $imgInfo[0], $maxH / $imgInfo[1]);
                    $w = $imgInfo[0] * $ratio;
                    $h = $imgInfo[1] * $ratio;
                    $x = (210 - $w) / 2;
                    $y = (297 - $h) / 2;

                    $pdf->Image($path, $x, $y, $w, $h);
                }
            }

            $tempPath = storage_path('app/wa_merged_' . uniqid() . '.pdf');
            $pdf->Output('F', $tempPath);

            if (! is_file($tempPath)) {
                return null;
            }

            // Kompres ukuran PDF gabungan agar upload ke WA cepat & tidak timeout
            $compressed = $this->compressPdfWithGhostscript($tempPath);
            if ($compressed) {
                @unlink($tempPath);
                return $compressed;
            }

            return $tempPath;
        } catch (\Throwable $th) {
            Log::warning('Gagal menggabungkan lampiran menjadi 1 PDF untuk ' . $nomor . ': ' . $th->getMessage());
            return null;
        } finally {
            foreach ($tempFiles as $tmp) {
                @unlink($tmp);
            }
        }
    }

    /**
     * Konversi PDF versi 1.5+ ke PDF 1.4 menggunakan Ghostscript (gs) agar terbaca oleh FPDI gratis.
     */
    protected function normalizePdfWithGhostscript(string $inputPath): ?string
    {
        $gsBin = trim((string) @shell_exec('command -v gs 2>/dev/null'));
        if (empty($gsBin)) {
            return null;
        }

        $outputPath = storage_path('app/wa_norm_' . uniqid() . '.pdf');
        $cmd = escapeshellcmd($gsBin)
            . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dQUIET -dBATCH'
            . ' -sOutputFile=' . escapeshellarg($outputPath)
            . ' ' . escapeshellarg($inputPath)
            . ' 2>/dev/null';

        @exec($cmd, $out, $exitCode);

        if ($exitCode === 0 && is_file($outputPath) && filesize($outputPath) > 0) {
            return $outputPath;
        }

        @unlink($outputPath);
        return null;
    }

    /**
     * Kompres ukuran file PDF menggunakan Ghostscript (-dPDFSETTINGS=/ebook, 150 dpi) agar tidak timeout saat upload WA.
     */
    protected function compressPdfWithGhostscript(string $inputPath): ?string
    {
        $gsBin = trim((string) @shell_exec('command -v gs 2>/dev/null'));
        if (empty($gsBin)) {
            return null;
        }

        $outputPath = storage_path('app/wa_comp_' . uniqid() . '.pdf');
        $cmd = escapeshellcmd($gsBin)
            . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH'
            . ' -sOutputFile=' . escapeshellarg($outputPath)
            . ' ' . escapeshellarg($inputPath)
            . ' 2>/dev/null';

        @exec($cmd, $out, $exitCode);

        if ($exitCode === 0 && is_file($outputPath) && filesize($outputPath) > 0 && filesize($outputPath) < filesize($inputPath)) {
            return $outputPath;
        }

        @unlink($outputPath);
        return null;
    }

    protected function resolveFilePath(string $filename, array $folders): ?string
    {
        foreach ($folders as $folder) {
            $publicPath = public_path($folder . '/' . $filename);
            if (is_file($publicPath)) {
                return $publicPath;
            }

            $basePath = base_path($folder . '/' . $filename);
            if (is_file($basePath)) {
                return $basePath;
            }
        }

        return null;
    }
}
