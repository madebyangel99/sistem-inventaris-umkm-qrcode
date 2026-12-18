<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    use HasFactory;

    public const JENIS_MASUK = 'masuk';
    public const JENIS_KELUAR = 'keluar';
    public const JENIS_PENYESUAIAN = 'penyesuaian';

    protected $fillable = [
        'barang_id',
        'user_id',
        'jenis',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'catatan',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'stok_sebelum' => 'integer',
        'stok_sesudah' => 'integer',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            self::JENIS_KELUAR => 'Keluar',
            self::JENIS_PENYESUAIAN => 'Penyesuaian',
            default => 'Masuk',
        };
    }
}
