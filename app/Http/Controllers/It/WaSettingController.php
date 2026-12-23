<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WaSetting;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WaSettingController extends Controller
{
    public function index()
    {
        $title = 'Pengaturan WhatsApp Pengurus';
        $setting = WaSetting::current();
        $pengurusUsers = User::role('pengurus')->orderBy('name')->get();
        $defaultTo = config('services.whatsapp.pengurus_to');
        $defaultUserId = config('services.whatsapp.pengurus_user_id');

        return view('it.wa-setting.index', compact(
            'title',
            'setting',
            'pengurusUsers',
            'defaultTo',
            'defaultUserId'
        ));
    }

    public function update(Request $request)
    {
        $request->validate([
            'pengurus_to' => ['required', 'string', 'max:100'],
            'pengurus_user_id' => ['nullable', 'exists:users,id'],
        ], [
            'pengurus_to.required' => 'Nomor WA / ID Grup Pengurus wajib diisi.',
        ]);

        $normalizedTo = $this->normalizeWaTarget($request->input('pengurus_to'));
        if (empty($normalizedTo)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format nomor WA tidak valid.');
        }

        $setting = WaSetting::current() ?? new WaSetting();
        $setting->pengurus_to = $normalizedTo;
        $setting->pengurus_user_id = $request->input('pengurus_user_id') ?: null;
        $setting->is_active = $request->boolean('is_active');
        $setting->save();

        return redirect()->route('it.wa-setting.index')
            ->with('success', 'Pengaturan WhatsApp berhasil disimpan.');
    }

    public function testSend(Request $request)
    {
        $targetInput = $request->input('pengurus_to')
            ?: (WaSetting::current()?->pengurus_to ?? config('services.whatsapp.pengurus_to'));

        $to = $this->normalizeWaTarget((string) $targetInput);
        if (empty($to)) {
            return redirect()->back()->with('error', 'Nomor WA tujuan belum diisi atau tidak valid.');
        }

        $message = "*TES NOTIFIKASI WA CMS NI*\nPengiriman WhatsApp ke {$to} berhasil pada " . now()->format('d-m-Y H:i:s');
        $result = app(WhatsAppService::class)->sendMessage($to, $message);

        if ($result['sent']) {
            return redirect()->back()->with('success', "Pesan tes berhasil dikirim ke {$to}.");
        }

        return redirect()->back()->with('error', "Gagal mengirim pesan tes ke {$to}. Cek storage/logs/laravel.log.");
    }

    /**
     * Normalisasi input nomor HP (08xxx / 628xxx) menjadi JID WhatsApp,
     * atau pertahankan jika sudah berformat @s.whatsapp.net / @g.us.
     */
    protected function normalizeWaTarget(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            return '';
        }

        if (str_contains($input, '@')) {
            return $input;
        }

        $digits = preg_replace('/[^0-9]/', '', $input);
        if (empty($digits)) {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits . '@s.whatsapp.net';
    }
}
