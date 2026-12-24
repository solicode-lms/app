<?php

namespace Modules\PkgRealisationProjets\Services\Traits\AffectationProjet;

use Illuminate\Database\Eloquent\Builder;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\TacheAffectation;

/**
 * Trait dédié aux requêtes widgets sur AffectationProjet (ProjetsActifsFormateurWidget).
 */
trait AffectationProjetWidgetTrait
{
    /**
     * Retourne les AffectationProjet actives pour un formateur (ou global si $formateurId === null).
     * Un projet est actif s'il possède au moins une RealisationProjet dont l'état n'est pas 'DONE',
     * indépendamment de date_fin.
     *
     * @param array<string, mixed> $scopeFilters
     * @return array<int, array<string, mixed>>
     */
    public function getProjetsActifsPourFormateur(?int $formateurId, array $scopeFilters = []): array
    {
        $query = AffectationProjet::query()
            ->with([
                'projet',
                'groupe',
                'realisationProjets.etatsRealisationProjet',
            ])
            ->whereHas('realisationProjets', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereNull('etats_realisation_projet_id')
                        ->orWhereHas('etatsRealisationProjet', fn (Builder $eq) => $eq->where('code', '!=', 'DONE'));
                });
            })
            ->orderByDesc('id');

        if ($formateurId !== null) {
            $query->whereHas('projet', fn (Builder $q) => $q->where('formateur_id', $formateurId));
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $query->whereIn('groupe_id', $scopeFilters['groupe_ids']);
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $query->whereIn('projet_id', $scopeFilters['projet_ids']);
        }

        $affectations = $query->get();
        if ($affectations->isEmpty()) {
            return [];
        }

        $liveCodingsByAffectation = TacheAffectation::query()
            ->with(['tache'])
            ->whereIn('affectation_projet_id', $affectations->pluck('id'))
            ->whereHas('tache', fn (Builder $q) => $q->where('is_live_coding_task', true))
            ->orderByDesc('id')
            ->get()
            ->groupBy('affectation_projet_id');

        $items = [];
        foreach ($affectations as $affectation) {
            $effectifActif = $affectation->realisationProjets
                ->filter(fn ($rp) => optional($rp->etatsRealisationProjet)->code !== 'DONE')
                ->count();

            $tacheEnCours = $liveCodingsByAffectation->get($affectation->id)?->first()?->tache?->titre;

            $items[] = [
                'id' => $affectation->id,
                'projet_id' => $affectation->projet_id,
                'projet_titre' => $affectation->projet?->titre ?? 'Projet',
                'groupe_id' => $affectation->groupe_id,
                'groupe_code' => $affectation->groupe?->code ?? '-',
                'groupe_nom' => $affectation->groupe?->nom ?? '-',
                'effectif_actif' => $effectifActif,
                'tache_en_cours_titre' => $tacheEnCours,
                'date_fin' => $affectation->date_fin,
            ];
        }

        return $items;
    }
}
