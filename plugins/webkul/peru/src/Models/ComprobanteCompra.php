<?php

namespace Webkul\Peru\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobanteCompra extends Model
{
    public const PENDIENTE = 'pendiente_lectura';

    public const LEIDO = 'leido';

    public const MANUAL = 'manual';

    public const CONFIRMADO = 'confirmado';

    protected $table = 'peru_comprobantes_compra';

    protected $fillable = [
        'company_id',
        'creator_id',
        'file_path',
        'original_name',
        'mime_type',
        'status',
        'ingresa_stock',
        'extraido',
        'error',
        'move_id',
    ];

    protected function casts(): array
    {
        return [
            'extraido'      => 'array',
            'ingresa_stock' => 'boolean',
        ];
    }
}
