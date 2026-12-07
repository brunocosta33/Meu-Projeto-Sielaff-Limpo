<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'name',
        'description',
        'warehouse_stock',
        'minimum_stock',
        'is_active',
        'imagem_path',
        'imagem_thumb_path',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function temImagem(): bool
    {
        return (bool) $this->imagem_path;
    }

    public function technicianStocks()
    {
        return $this->hasMany(TechnicianItemStock::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
