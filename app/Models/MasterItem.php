<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'kode',
        'nama',
        'harga_beli',
        'laba',
        'supplier',
        'jenis',
        'foto',
    ];

    public function kategoris()
    {
        return $this->belongsToMany(KategoriItem::class, 'kategori_item_master_item');
    }

    public function getHargaJualAttribute()
    {
        return (int) round($this->harga_beli + ($this->harga_beli * $this->laba / 100));
    }

    public function getFotoUrlAttribute()
    {
        if (empty($this->foto)) {
            return null;
        }

        return asset('uploads/master_items/' . $this->foto);
    }
}
