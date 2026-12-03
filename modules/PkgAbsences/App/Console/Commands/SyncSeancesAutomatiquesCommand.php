<?php

namespace Modules\PkgAbsences\App\Console\Commands;

use Illuminate\Console\Command;
use Modules\PkgAbsences\Services\SeanceFormationService;

class SyncSeancesAutomatiquesCommand extends Command
{
    protected $signature = 'pkg-absences:sync-seances';

    protected $description = 'Clôture automatiquement les séances dépassées éligibles et crée les séances planifiées du créneau courant.';

    public function handle(SeanceFormationService $seanceFormationService): int
    {
        $result = $seanceFormationService->synchroniserSeancesAutomatiques();

        $this->info(sprintf(
            'Synchronisation terminée : %d séance(s) clôturée(s), %d séance(s) créée(s).',
            $result['closed_count'],
            $result['created_count']
        ));

        return self::SUCCESS;
    }
}
