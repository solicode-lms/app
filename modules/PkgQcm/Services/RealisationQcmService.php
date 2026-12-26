<?php

namespace Modules\PkgQcm\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Services\Base\BaseRealisationQcmService;
use Modules\PkgQcm\Services\Traits\RealisationQcm\RealisationQcmPassationTrait;
use Modules\PkgQcm\Services\Traits\RealisationQcm\RealisationQcmScoringTrait;
use Modules\PkgRealisationProjets\Models\RealisationProjet;

/**
 * Service métier RealisationQcm — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationQcmService extends BaseRealisationQcmService
{
    use RealisationQcmPassationTrait;
    use RealisationQcmScoringTrait;

    protected array $index_with_relations = [
        'affectationQcmProjet.affectationProjet.projet:id,titre',
        'affectationQcmProjet.affectationProjet.groupe:id,code',
        'qcm.questions:id,qcm_id,bareme',
        'apprenant',
        'etatRealisationQcm.sysColor',
    ];

    /** @var array<int, float> */
    private array $qcmBaremeCache = [];

    /** @var array<string, array<string, mixed>|null> */
    private array $autoNoteDetailsCache = [];

    /**
     * Applique le périmètre `OwnedByUser` ainsi que le filtre de publication pour l'apprenant.
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        $query = parent::applyOwnershipScope($query);

        if (Auth::check() && Auth::user()->hasRole(Role::APPRENANT_ROLE)) {
            $query->whereHas('qcm', static function (Builder $q): void {
                $q->where('is_publie', true);
            })->whereHas('affectationQcmProjet', static function (Builder $q): void {
                $q->where('date_affectation', '<=', now())
                    ->orWhereNull('date_affectation');
            });
        }

        return $query;
    }

    /**
     * Requête stateless pour les appels externes ou tests conservant `allQuery()`.
     *
     * @param array<string, mixed> $params
     */
    public function allQuery(array $params = [], $query = null): Builder
    {
        $baseQuery = $query instanceof Builder ? $query : $this->model->newQuery();

        return $this->applyOwnershipScope($baseQuery);
    }

    /**
     * Enrichit la sérialisation JSON V3 avec le barème QCM et les notes auto-calculées Prototype/Projet.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        if (!$item instanceof RealisationQcm) {
            return $data;
        }

        $etatRef = $item->etatRealisationQcm?->reference;
        $data['etat_realisation_qcm_reference'] = $etatRef;
        $data['can_passer_qcm'] = empty($item->date_soumission) && $etatRef !== 'SOUMIS';
        $data['note_bareme'] = $this->resolveQcmBareme($item);
        $data['auto_note_details'] = $this->resolveAutoNoteDetails($item);
        $nomComplet = trim(($item->apprenant?->nom ?? '') . ' ' . ($item->apprenant?->prenom ?? ''));
        $data['apprenant_nom_complet'] = $nomComplet !== '' ? $nomComplet : ($data['apprenant_nom'] ?? null);
        $affectationProjet = $item->affectationQcmProjet?->affectationProjet;
        $data['affectation_label'] = implode(' — ', array_filter([
            $affectationProjet?->projet?->titre,
            $affectationProjet?->groupe?->code,
        ])) ?: null;

        return $data;
    }

    private function resolveQcmBareme(RealisationQcm $item): float
    {
        $qcmId = (int) ($item->qcm_id ?? 0);
        if ($qcmId <= 0) {
            return 0.0;
        }

        if (!array_key_exists($qcmId, $this->qcmBaremeCache)) {
            $questions = $item->qcm?->relationLoaded('questions')
                ? $item->qcm->questions
                : $item->qcm?->questions()->get(['id', 'bareme']);
            $this->qcmBaremeCache[$qcmId] = (float) ($questions?->sum('bareme') ?? 0);
        }

        return $this->qcmBaremeCache[$qcmId];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveAutoNoteDetails(RealisationQcm $item): ?array
    {
        $affectationQcmProjet = $item->affectationQcmProjet;
        if (
            $item->note_obtenu === null
            || !$affectationQcmProjet
            || !(bool) $affectationQcmProjet->saise_automatique_note_qcm
            || !$affectationQcmProjet->affectation_projet_id
            || !$item->apprenant_id
        ) {
            return null;
        }

        $cacheKey = $affectationQcmProjet->affectation_projet_id . ':' . $item->apprenant_id;
        if (!array_key_exists($cacheKey, $this->autoNoteDetailsCache)) {
            $realisationProjet = RealisationProjet::where('affectation_projet_id', $affectationQcmProjet->affectation_projet_id)
                ->where('apprenant_id', $item->apprenant_id)
                ->first();

            if (!$realisationProjet) {
                $this->autoNoteDetailsCache[$cacheKey] = null;
            } else {
                $realisationTaches = $realisationProjet->realisationTaches()->with('tache.phaseEvaluation')->get();
                $protoTache = $realisationTaches->first(
                    static fn ($rt) => $rt->tache?->phaseEvaluation?->reference === 'N2'
                );
                $projetTache = $realisationTaches->first(
                    static fn ($rt) => $rt->tache?->phaseEvaluation?->reference === 'N3'
                );

                if (!$protoTache && !$projetTache) {
                    $this->autoNoteDetailsCache[$cacheKey] = null;
                } else {
                    $this->autoNoteDetailsCache[$cacheKey] = [
                        'prototype' => $protoTache ? [
                            'titre' => $protoTache->tache->titre ?? 'Prototype',
                            'note' => $protoTache->note,
                            'bareme' => $protoTache->tache->note ?? 20,
                        ] : null,
                        'projet' => $projetTache ? [
                            'titre' => $projetTache->tache->titre ?? 'Projet',
                            'note' => $projetTache->note,
                            'bareme' => $projetTache->tache->note ?? 20,
                        ] : null,
                    ];
                }
            }
        }

        return $this->autoNoteDetailsCache[$cacheKey];
    }
}
