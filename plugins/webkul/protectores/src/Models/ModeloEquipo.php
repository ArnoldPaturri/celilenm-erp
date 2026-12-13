<?php

namespace Webkul\Protectores\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Webkul\Product\Models\Product;
use Webkul\Protectores\Support\TextoCatalogo;

class ModeloEquipo extends Model
{
    protected $table = 'protectores_modelos';

    protected $fillable = [
        'marca',
        'modelo',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->marca = TextoCatalogo::normalizar($model->marca);
            $model->modelo = TextoCatalogo::normalizar($model->modelo);
        });
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'protectores_compatibilidades',
            'modelo_id',
            'product_id'
        );
    }
}
