<?php

namespace App\Models;

use App\Models\Admin\Pengajuan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajuanApproval extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_approval';
    protected $guarded = ['id'];

    public function pengajuan()
    {
        return $this->belongsTo(Pengajuan::class, 'id_approval', 'nomor');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Sinkronkan status approval WA yang masih pending ketika pengajuan diproses lewat Web/Mobile.
     */
    public static function syncPendingStatus(string $nomor, string $jenisPengajuan, string $status, ?string $approvedBy = null): int
    {
        return static::where('id_approval', $nomor)
            ->where('jenis_pengajuan', $jenisPengajuan)
            ->where('status', 'pending')
            ->update([
                'status' => $status,
                'approved_by' => $approvedBy,
                'approved_at' => now(),
            ]);
    }
}
