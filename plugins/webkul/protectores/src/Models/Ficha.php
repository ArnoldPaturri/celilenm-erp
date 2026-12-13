<?php

namespace Webkul\Protectores\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Product\Models\Product;

class Ficha extends Model
{
    public const BORRADOR = 'borrador';

    public const APROBADO = 'aprobado';

    protected $table = 'protectores_fichas';

    protected $fillable = [
        'product_id',
        'categoria',
        'marca',
        'atributos',
        'estado',
        'origen',
        'aprobado_por',
        'aprobado_at',
    ];

    protected function casts(): array
    {
        return [
            'atributos'   => 'array',
            'aprobado_at' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function estaAprobado(): bool
    {
        return $this->estado === self::APROBADO;
    }
}
