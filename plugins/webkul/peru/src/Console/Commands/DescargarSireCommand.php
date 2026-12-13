<?php

namespace Webkul\Peru\Console\Commands;

use Illuminate\Console\Command;
use Webkul\Peru\Models\CompanyProfile;
use Webkul\Peru\Services\SireService;

class DescargarSireCommand extends Command
{
    protected $signature = 'peru:sire-descargar {--period= : Periodo AAAAMM. Por defecto, mes anterior} {--company_id= : ID de empresa ERP}';

    protected $description = 'Descarga RVIE y RCE desde SUNAT SIRE para un periodo';

    public function handle(SireService $sire): int
    {
        $period = (string) ($this->option('period') ?: now()->subMonth()->format('Ym'));
        $companyId = $this->option('company_id');

        $query = CompanyProfile::query();
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $profiles = $query->get();

        if ($profiles->isEmpty()) {
            $this->error('No hay perfiles de empresa configurados.');

            return self::FAILURE;
        }

        foreach ($profiles as $profile) {
            $this->info("Empresa {$profile->ruc} - periodo {$period}");

            foreach ([
                'RVIE propuesta' => fn () => $sire->exportRvieProposal($profile, $period),
                'RCE propuesta'  => fn () => $sire->exportRceProposal($profile, $period),
            ] as $label => $callback) {
                try {
                    $result = $callback();
                    $this->line(($result['ok'] ? '[OK] ' : '[ERROR] ').$label.': '.($result['message'] ?? ''));
                    if (! empty($result['path'])) {
                        $this->line('  Archivo: storage/app/private/'.$result['path']);
                    }
                    if (! empty($result['ticket'])) {
                        $this->line('  Ticket: '.$result['ticket']);
                    }
                } catch (\Throwable $e) {
                    $this->error('[ERROR] '.$label.': '.$e->getMessage());
                }
            }
        }

        return self::SUCCESS;
    }
}
