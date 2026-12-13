<?php

namespace Webkul\Protectores\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Product\Models\Product;

class Compatibilidad extends Model
{
    protected $table = 'protectores_compatibilidades';

    protected $fillable = [
        'product_id',
        'modelo_id',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(ModeloEquipo::class, 'modelo_id');
    }
}
