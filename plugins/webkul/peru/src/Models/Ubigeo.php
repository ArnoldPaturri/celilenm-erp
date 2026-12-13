<?php

namespace Webkul\Peru\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ubigeo extends Model
{
    protected $table = 'peru_ubigeos';

    protected $fillable = [
        'code',
        'department',
        'province',
        'district',
    ];

    public function companyProfiles(): HasMany
    {
        return $this->hasMany(CompanyProfile::class, 'ubigeo_id');
    }
}
