<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WaSetting extends Model
{
    use HasFactory;

    protected $table = 'wa_settings';
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function current(): ?self
    {
        return self::first();
    }

    public function pengurusUser()
    {
        return $this->belongsTo(User::class, 'pengurus_user_id');
    }
}
