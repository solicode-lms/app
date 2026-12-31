<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Trait de requêtes agrégées `RealisationProjet` consommées par `PkgStatistiques`.
 */
trait RealisationProjetStatsTrait
{
    /**
     * Retourne le titre et la date d'échéance du projet actif d'un apprenant.
     *
     * @param  array<int, int>  $projetIds
     * @return array{projet_titre: string, projet_deadline: ?string}
     */
    public function getProjetActifResumeApprenant(int $apprenantId, array $projetIds = []): array
    {
        $query = DB::table('realisation_projets as rp')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('projets as p', 'p.id', '=', 'ap.projet_id')
            ->where('rp.apprenant_id', $apprenantId);

        if (!empty($projetIds)) {
            $query->whereIn('ap.projet_id', $projetIds);
        }

        $row = $query->orderByDesc('ap.id')
            ->select(['p.titre', 'ap.date_fin'])
            ->first();

        return [
            'projet_titre' => $row ? (string) ($row->titre ?? '—') : '—',
            'projet_deadline' => ($row && !empty($row->date_fin))
                ? Carbon::parse($row->date_fin)->format('d/m/Y')
                : null,
        ];
    }
}
