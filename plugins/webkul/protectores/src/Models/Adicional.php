<?php

namespace Webkul\Protectores\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Support\TextoCatalogo;

class Adicional extends Model
{
    protected $table = 'protectores_adicionales';

    protected $fillable = [
        'nombre',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->nombre = TextoCatalogo::normalizar($model->nombre);
        });
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'protectores_producto_adicional',
            'adicional_id',
            'product_id'
        );
    }
}
