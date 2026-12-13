<?php

namespace Webkul\Peru\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Account\Models\Move;
use Webkul\Peru\Enums\CpeStatus;
use Webkul\Peru\Enums\CpeType;
use Webkul\Support\Models\Company;

class SunatDocument extends Model
{
    protected $table = 'peru_sunat_documents';

    protected $fillable = [
        'company_id',
        'move_id',
        'cpe_type',
        'serie',
        'correlativo',
        'status',
        'ubl_xml',
        'cdr_xml',
        'ticket',
        'response_code',
        'response_description',
        'attempts',
        'sent_at',
        'accepted_at',
    ];

    protected $casts = [
        'cpe_type'     => CpeType::class,
        'status'       => CpeStatus::class,
        'attempts'     => 'integer',
        'sent_at'      => 'datetime',
        'accepted_at'  => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class, 'move_id');
    }
}
