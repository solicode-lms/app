<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Trait dédié à la répartition et à l'arrondi mathématique des notes sur les prototypes et projets (N2/N3).
 */
trait RealisationTacheNoteTrait
{
    protected static bool $suppressNoteRedistribution = false;

    /**
     * Exécute un bloc sans relancer la redistribution inverse depuis RealisationTache vers les UA.
     */
    public static function withoutNoteRedistribution(callable $callback): mixed
    {
        $previous = self::$suppressNoteRedistribution;
        self::$suppressNoteRedistribution = true;

        try {
            return $callback();
        } finally {
            self::$suppressNoteRedistribution = $previous;
        }
    }

    public static function isNoteRedistributionSuppressed(): bool
    {
        return self::$suppressNoteRedistribution;
    }

    /**
     * Recalcule immédiatement la note globale de la tâche depuis ses UA (sans boucle inverse).
     */
    public function syncGlobalNoteFromUaUnits(int $realisationTacheId, string $uaType, bool $quiet = false): ?float
    {
        $rt = RealisationTache::find($realisationTacheId);
        if (!$rt) {
            return null;
        }

        $items = $uaType === 'projet'
            ? $rt->realisationUaProjets()->get(['id', 'note', 'bareme'])
            : $rt->realisationUaPrototypes()->get(['id', 'note', 'bareme']);

        $hasAnyNote = $items->contains(static fn ($item) => $item->note !== null);
        $noteTotale = $hasAnyNote
            ? round((float) $items->sum(static function ($item) {
                if ($item->note === null) {
                    return 0;
                }
                $note = max(0.0, (float) $item->note);
                $bareme = (float) ($item->bareme ?? 0);

                return $bareme > 0 ? min($note, $bareme) : $note;
            }), 2)
            : null;

        self::withoutNoteRedistribution(static function () use ($rt, $noteTotale, $quiet): void {
            $currentNormalized = $rt->note !== null ? round((float) $rt->note, 2) : null;
            if ($currentNormalized !== $noteTotale) {
                $rt->note = $noteTotale;
                if ($quiet) {
                    $rt->saveQuietly();
                } else {
                    $rt->save();
                }
            }
        });

        return $noteTotale;
    }

    /**
     * Répartit la note globale sur les prototypes associés (N2 / Live Coding).
     *
     * @param RealisationTache $tache
     * @return void
     */
    public function repartirNoteDansRealisationUaPrototypes(RealisationTache $tache): void
    {
        $tache->loadMissing('realisationUaPrototypes');
        $this->repartirNoteDansElements($tache->realisationUaPrototypes, $tache->note !== null ? (float) $tache->note : null);
    }

    /**
     * Répartit la note globale sur les projets associés (N3).
     *
     * @param RealisationTache $tache
     * @return void
     */
    public function repartirNoteDansRealisationUaProjets(RealisationTache $tache): void
    {
        $tache->loadMissing('realisationUaProjets');
        $this->repartirNoteDansElements($tache->realisationUaProjets, $tache->note !== null ? (float) $tache->note : null);
    }

    /**
     * Répartit la note de la tâche sur les éléments liés (prototypes ou projets),
     * en fonction du taux de remplissage (note / barème),
     * tout en respectant les barèmes et en arrondissant à 0.25.
     *
     * @param \Illuminate\Database\Eloquent\Collection $elements
     * @param float|null $noteTotale
     * @param bool $quiet En mode lot, évite les cascades d'observers synchrones N^2 et synchronise en lot.
     * @return array<int, int> IDs des tâches N3 impactées par la propagation
     */
    public function repartirNoteDansElements(\Illuminate\Database\Eloquent\Collection $elements, ?float $noteTotale, bool $quiet = false): array
    {
        if (self::$suppressNoteRedistribution || $elements->isEmpty()) {
            return [];
        }

        $protoService = app(\Modules\PkgApprentissage\Services\RealisationUaPrototypeService::class);

        if ($noteTotale === null) {
            foreach ($elements as $el) {
                if ($el->note !== null) {
                    $el->note = null;
                    if ($quiet) {
                        $el->saveQuietly();
                    } else {
                        $el->save();
                    }
                }
            }
            return $protoService->syncManyNotesToRealisationUaProjet($elements, null, $quiet);
        }

        $STEP_ROUNDING = 0.25;

        // Ne garder que les éléments avec un barème > 0
        $elements = $elements->filter(fn($p) => (float) ($p->bareme ?? 0) > 0);
        if ($elements->isEmpty()) {
            return [];
        }

        $roundToStep = fn($value) => round($value / $STEP_ROUNDING) * $STEP_ROUNDING;

        // Étape 1 : calcul du total des taux de remplissage
        $totalRemplissage = $elements->sum(function ($p) {
            $note = $p->note ?? 0;
            return $note / $p->bareme;
        });

        $useBareme = false;
        if ($totalRemplissage <= 0) {
            $totalRemplissage = $elements->sum(fn($p) => $p->bareme);
            $useBareme = true;
        }

        $repartitions = [];

        // 1️⃣ Répartition initiale avec arrondi à 0.25
        $totalAttribue = 0;
        foreach ($elements as $p) {
            $note = $p->note ?? 0;
            $remplissage = $note / $p->bareme;
            $ratio = $useBareme ? $p->bareme / $totalRemplissage : $remplissage / $totalRemplissage;
            $noteProposee = $roundToStep($noteTotale * $ratio);
            $noteAppliquee = min($noteProposee, $p->bareme);
            $noteAppliquee = $roundToStep($noteAppliquee);

            $repartitions[] = [
                'proto' => $p,
                'note_appliquee' => $noteAppliquee,
                'reste_possible' => max($p->bareme - $noteAppliquee, 0),
            ];

            $totalAttribue += $noteAppliquee;
        }

        // 2️⃣ Correction finale : forcer la somme exacte = note de la tâche
        $ecart = round($noteTotale - $totalAttribue, 2);
        $step = 0.25;
        if (abs($ecart) >= 0.01) {
            $maxIterations = 1000;
            $i = 0;

            while (abs($ecart) >= 0.01 && $i < $maxIterations) {
                usort($repartitions, function ($a, $b) use ($ecart) {
                    return $ecart > 0
                        ? $b['reste_possible'] <=> $a['reste_possible']
                        : $b['note_appliquee'] <=> $a['note_appliquee'];
                });

                $modification = false;

                foreach ($repartitions as &$entry) {
                    $proto = $entry['proto'];
                    $note = $entry['note_appliquee'];

                    if ($ecart > 0 && $note + $step <= $proto->bareme) {
                        $entry['note_appliquee'] += $step;
                        $ecart = round($ecart - $step, 2);
                        $modification = true;
                        break;
                    }

                    if ($ecart < 0 && $note - $step >= 0) {
                        $entry['note_appliquee'] -= $step;
                        $ecart = round($ecart + $step, 2);
                        $modification = true;
                        break;
                    }
                }

                unset($entry);

                if (!$modification) {
                    break;
                }
                $i++;
            }

            // Si l'écart résiduel est exactement ±0.25
            if (abs($ecart) === 0.25) {
                foreach ($repartitions as &$entry) {
                    $proto = $entry['proto'];
                    $note = $entry['note_appliquee'];

                    if ($ecart > 0 && $note + 0.25 <= $proto->bareme) {
                        $entry['note_appliquee'] += 0.25;
                        break;
                    }

                    if ($ecart < 0 && $note - 0.25 >= 0) {
                        $entry['note_appliquee'] -= 0.25;
                        break;
                    }
                }
                unset($entry);
            }
        }

        // 3️⃣ Application finale sans déclencher N observers en boucle
        foreach ($repartitions as $entry) {
            $currentNote = $entry['proto']->note !== null ? round((float) $entry['proto']->note, 2) : null;
            $nextNote = round((float) $entry['note_appliquee'], 2);
            if ($currentNote !== $nextNote) {
                $entry['proto']->note = $entry['note_appliquee'];
                if ($quiet) {
                    $entry['proto']->saveQuietly();
                } else {
                    $entry['proto']->save();
                }
            }
        }

        return $protoService->syncManyNotesToRealisationUaProjet($elements, null, $quiet);
    }
}
