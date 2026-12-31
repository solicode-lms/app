<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationUa;

use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Models\RealisationUa;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

trait RealisationUaProgressionTrait
{
    public function calculerProgression(RealisationUa $realisationUa): void
    {
        $realisationUa->load([
            'realisationChapitres.etatRealisationChapitre',
            'realisationUaPrototypes.realisationTache.etatRealisationTache',
            'realisationUaProjets.realisationTache.etatRealisationTache',
        ]);

        $poidsPrototypes = $realisationUa->realisationChapitres->isEmpty() ? 50 : 30;

        $parts = [
            'chapitres' => [
                'items' => $realisationUa->realisationChapitres,
                'poids' => 20,
            ],
            'prototypes' => [
                'items' => $realisationUa->realisationUaPrototypes,
                'poids' => $poidsPrototypes,
            ],
            'projets' => [
                'items' => $realisationUa->realisationUaProjets,
                'poids' => 50,
            ],
        ];

        $totalNote = 0;
        $totalBareme = 0;
        $totalBaremeNonEvalue = 0;
        $progressionReelle = 0;
        $progressionIdeale = 0;
        $pourcentageNonValide = 0;

        foreach ($parts as $partName => $part) {
            $items = $part['items'];
            $poids = $part['poids'];

            if ($items->isEmpty()) {
                continue;
            }

            $hasImitationValide = false;
            if ($partName === 'chapitres') {
                $hasImitationValide = $items->contains(function ($rc) {
                    if ($rc->chapitre && $rc->chapitre->is_imitation_ua) {
                        return ($rc->etatRealisationChapitre && $rc->etatRealisationChapitre->code === 'DONE')
                            || (isset($rc->realisation_tache_id) && optional($rc->realisationTache?->etatRealisationTache?->workflowTache)->code === WorkflowTacheEnum::APPROVED->value);
                    }

                    return false;
                });
            }

            $countAll = $items->count();

            if ($hasImitationValide) {
                $progressionReelle += $poids;
                $progressionIdeale += $poids;
            } else {
                $actives = $items->filter(fn ($e) => $this->isActive($e));
                $countActif = $actives->count();

                $termines = $items->filter(fn ($e) => $this->isActiveProgress($e))->count();
                $progressionReelle += ($termines / $countAll) * $poids;

                if ($countActif > 0) {
                    $progressionIdeale += ($countActif / $countAll) * $poids;
                }

                $nonValides = $items->filter(fn ($e) => $this->isNonValide($e))->count();
                $pourcentageNonValide += ($nonValides / $countAll) * $poids;
            }

            $bareme = $items->sum(fn ($e) => $e->note !== null ? ($e->bareme ?? 0) : 0);
            $baremeNonEvalue = $items->sum(fn ($e) => $e->note === null ? ($e->bareme ?? 0) : 0);
            $note = $items->sum(fn ($e) => $e->note ?? 0);

            $totalNote += $note;
            $totalBareme += $bareme;
            $totalBaremeNonEvalue += $baremeNonEvalue;
        }

        $realisationUa->progression_cache = (float) number_format($progressionReelle, 2, '.', '');
        $realisationUa->progression_ideal_cache = (float) number_format($progressionIdeale, 2, '.', '');
        $realisationUa->pourcentage_non_valide_cache = (float) number_format($pourcentageNonValide, 2, '.', '');
        $realisationUa->note_cache = (float) number_format($totalNote, 2, '.', '');
        $realisationUa->bareme_cache = (float) number_format($totalBareme, 2, '.', '');
        $realisationUa->bareme_non_evalue_cache = (float) number_format($totalBaremeNonEvalue, 2, '.', '');

        $prototypesItems = $realisationUa->realisationUaPrototypes;
        $realisationUa->note_cc_cache = (float) number_format(
            $prototypesItems->sum(fn ($e) => $e->note ?? 0),
            2,
            '.',
            ''
        );
        $realisationUa->bareme_cc_cache = (float) number_format(
            $prototypesItems->sum(fn ($e) => $e->note !== null ? ($e->bareme ?? 0) : 0),
            2,
            '.',
            ''
        );

        $realisationUa->taux_rythme_cache = $realisationUa->progression_ideal_cache > 0
            ? $this->formatPourcentage(($progressionReelle / $realisationUa->progression_ideal_cache) * 100)
            : null;

        $nouvelEtatCode = $this->calculerEtat($realisationUa);
        if ($nouvelEtatCode) {
            $nouvelEtat = EtatRealisationUa::where('code', $nouvelEtatCode)->first();
            if ($nouvelEtat && $realisationUa->etat_realisation_ua_id !== $nouvelEtat->id) {
                $realisationUa->etat_realisation_ua_id = $nouvelEtat->id;
            }
        }

        $realisationUa->dernier_update = now();
        $realisationUa->saveQuietly();

        (new RealisationMicroCompetenceService())
            ->calculerProgression($realisationUa->realisationMicroCompetence);
    }

    private function formatPourcentage(float $valeur): float
    {
        $valeur = (float) number_format($valeur, 2, '.', '');

        if ($valeur >= 99.95) {
            return 100.00;
        }

        return min(100.00, $valeur);
    }

    private function isNonValide($item): bool
    {
        $etatsInvalides = [WorkflowTacheEnum::NOT_VALIDATED->value];

        if (isset($item->realisation_tache_id)) {
            $etat = $item->realisationTache?->etatRealisationTache?->workflowTache?->code;

            return $etat !== null && in_array($etat, $etatsInvalides, true);
        }

        return false;
    }

    private function isActiveProgress($item): bool
    {
        $etatsTacheInProgress = [
            WorkflowTacheEnum::READY_FOR_LIVE_CODING->value,
            WorkflowTacheEnum::IN_LIVE_CODING->value,
            WorkflowTacheEnum::TO_APPROVE->value,
            WorkflowTacheEnum::APPROVED->value,
        ];

        if (isset($item->realisation_tache_id)) {
            $etat = $item->realisationTache?->etatRealisationTache?->workflowTache?->code;

            return $etat !== null && in_array($etat, $etatsTacheInProgress, true);
        }

        return false;
    }

    private function isActive($item): bool
    {
        $etatsInactifs = [
            WorkflowTacheEnum::TODO->value,
            WorkflowTacheEnum::IN_PROGRESS->value,
            WorkflowTacheEnum::REVISION_NECESSAIRE->value,
        ];

        if (isset($item->realisationTache)) {
            $etat = optional($item->realisationTache?->etatRealisationTache?->workflowTache)->code;

            return $etat !== null && !in_array($etat, $etatsInactifs, true);
        }

        return false;
    }

    private function calculerEtat(RealisationUa $ua): ?string
    {
        $ua->load([
            'realisationChapitres.etatRealisationChapitre',
            'realisationUaPrototypes.realisationTache.etatRealisationTache',
            'realisationUaProjets.realisationTache.etatRealisationTache',
        ]);

        $chapitres = $ua->realisationChapitres;
        $prototypes = $ua->realisationUaPrototypes;
        $projets = $ua->realisationUaProjets;

        if (
            $chapitres->count() > 0 &&
            $chapitres->every(fn ($c) => optional($c->etatRealisationChapitre)->code === 'TODO')
        ) {
            return 'TODO';
        }

        $allChapitresDone = $chapitres->every(fn ($c) => optional($c->etatRealisationChapitre)->code === 'DONE');
        $allPrototypesDone = $prototypes->isNotEmpty() && $prototypes->every(
            fn ($p) => $p->realisationTache?->etatRealisationTache?->workflowTache?->code === WorkflowTacheEnum::APPROVED->value
        );
        $allProjetsDone = $projets->isNotEmpty() && $projets->every(
            fn ($p) => $p->realisationTache?->etatRealisationTache?->workflowTache?->code === WorkflowTacheEnum::APPROVED->value
        );

        if ($allChapitresDone && $allPrototypesDone && $allProjetsDone) {
            return 'DONE';
        }

        if ($allChapitresDone && $allPrototypesDone) {
            return 'IN_PROGRESS_PROJET';
        }

        if ($allChapitresDone) {
            return 'IN_PROGRESS_PROTOTYPE';
        }

        if ($chapitres->contains(fn ($c) => optional($c->etatRealisationChapitre)->code === 'IN_PROGRESS')) {
            return 'IN_PROGRESS_CHAPITRE';
        }

        return 'IN_PROGRESS_CHAPITRE';
    }
}
