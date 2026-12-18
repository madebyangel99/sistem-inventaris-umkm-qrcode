<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barangs';

    protected $fillable = [
        'category_id',
        'kode',
        'nama',
        'satuan',
        'stok',
        'stok_minimum',
        'stok_ideal',
        'harga_beli',
    ];

    protected $casts = [
        'stok' => 'integer',
        'stok_minimum' => 'integer',
        'stok_ideal' => 'integer',
        'harga_beli' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'barang_id');
    }

    public function scopeNeedRestock(Builder $query): Builder
    {
        return $query->whereColumn('stok', '<=', 'stok_minimum');
    }

    public function getStatusAttribute(): string
    {
        if ($this->stok <= 0) {
            return 'habis';
        }

        if ($this->stok <= $this->stok_minimum) {
            return 'menipis';
        }

        return 'aman';
    }

    public function getKategoriNamaAttribute(): string
    {
        return $this->category?->nama ?? 'Lainnya';
    }

    public function getTargetIdealAttribute(): int
    {
        return max((int) $this->stok_ideal, (int) $this->stok_minimum * 2, (int) $this->stok_minimum + 1);
    }

    public function getRekomendasiBeliAttribute(): int
    {
        return max(1, $this->target_ideal - (int) $this->stok);
    }
}
