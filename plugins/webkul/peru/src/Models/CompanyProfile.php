<?php

namespace Webkul\Peru\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Support\Models\Company;

class CompanyProfile extends Model
{
    protected $table = 'peru_company_profiles';

    protected $fillable = [
        'company_id',
        'ruc',
        'legal_name',
        'trade_name',
        'address',
        'ubigeo_id',
        'urbanizacion',
        'departamento',
        'provincia',
        'distrito',
        'certificate_path',
        'certificate_password',
        'ose_endpoint',
        'ose_username',
        'ose_password',
        'sol_user',
        'sol_password',
        'sire_client_id',
        'sire_client_secret',
        'gemini_api_key',
        'sunat_mode',
        'default_series_factura',
        'default_series_boleta',
    ];

    protected $hidden = [
        'certificate_password',
        'ose_password',
        'sol_password',
        'sire_client_secret',
        'gemini_api_key',
    ];

    protected function casts(): array
    {
        return [
            'certificate_password' => 'encrypted',
            'ose_password'         => 'encrypted',
            'sol_password'         => 'encrypted',
            'sire_client_secret'   => 'encrypted',
            'gemini_api_key'       => 'encrypted',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function ubigeo(): BelongsTo
    {
        return $this->belongsTo(Ubigeo::class, 'ubigeo_id');
    }
}
