<?php

namespace Modules\PkgWidgets\App\Console\Commands;

use Illuminate\Console\Command;
use Modules\PkgWidgets\Services\SnapshotIndicateurRechercheService;

class SnapshotRechercheCommand extends Command
{
    protected $signature = 'widgets:snapshot-recherche {--periode= : Libellé de période (ex: 2026-12)}';

    protected $description = 'Capture automatiquement les instantanés mensuels Hist-N3/Hist-N4 des 9 indicateurs de recherche.';

    public function handle(SnapshotIndicateurRechercheService $snapshotService): int
    {
        $periode = $this->option('periode');
        $count = $snapshotService->capturerMensuelAutomatique($periode ? (string) $periode : null);

        $this->info("Capture terminée : {$count} instantané(s) enregistré(s).");

        return self::SUCCESS;
    }
}
