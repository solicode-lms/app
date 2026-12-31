<?php

namespace Modules\PkgRealisationTache\App\Enums;

/**
 * Source unique de vérité des 15 codes canoniques de workflow de réalisation de tâche.
 * Remplace progressivement la table SQL `workflow_taches` et toutes les chaînes en dur.
 */
enum WorkflowTacheEnum: string
{
    case TODO = 'TODO';
    case PAUSED = 'PAUSED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case REVISION_NECESSAIRE = 'REVISION_NECESSAIRE';
    case READY_FOR_LIVE_CODING = 'READY_FOR_LIVE_CODING';
    case IN_LIVE_CODING = 'IN_LIVE_CODING';
    case TO_APPROVE = 'TO_APPROVE';
    case LATE = 'LATE';
    case NOT_VALIDATED = 'NOT_VALIDATED';
    case APPROVED = 'APPROVED';
    case BESOIN_AIDE = 'BESOIN_AIDE';
    case A_VALIDER_LIVE_CODING = 'A_VALIDER_LIVE_CODING';
    case VALIDE_INTERMEDIAIRE = 'VALIDE_INTERMEDIAIRE';
    case ABSENT = 'ABSENT';
    case EN_EVALUATION = 'EN_EVALUATION';
    case EN_RATTRAPAGE = 'EN_RATTRAPAGE';

    public function label(): string
    {
        return match ($this) {
            self::TODO => 'À faire',
            self::PAUSED => 'En pause',
            self::IN_PROGRESS => 'En cours',
            self::REVISION_NECESSAIRE => 'Révision nécessaire',
            self::READY_FOR_LIVE_CODING => 'Prêt pour Live Coding',
            self::IN_LIVE_CODING => 'En Live Coding',
            self::TO_APPROVE => 'À valider',
            self::LATE => 'En retard',
            self::NOT_VALIDATED => 'Non validée',
            self::APPROVED => 'Validée',
            self::BESOIN_AIDE => "Besoin d'aide",
            self::A_VALIDER_LIVE_CODING => 'À valider Live coding',
            self::VALIDE_INTERMEDIAIRE => 'Validé intermédiaire',
            self::ABSENT => 'Absent',
            self::EN_EVALUATION => 'En évaluation',
            self::EN_RATTRAPAGE => 'En rattrapage',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TODO => 'La tâche est prévue mais pas encore commencée.',
            self::PAUSED => 'La tâche est temporairement suspendue',
            self::IN_PROGRESS => 'La tâche est en cours de réalisation',
            self::REVISION_NECESSAIRE => 'La tâche nécessite une révision ou correction',
            self::READY_FOR_LIVE_CODING => 'La tâche est terminée et prête à être testée en live coding',
            self::IN_LIVE_CODING => 'La tâche est en phase de validation via une séance de live coding',
            self::TO_APPROVE => 'La tâche est en attente de validation finale par le formateur',
            self::LATE => 'La tâche n’a pas été rendue dans les délais impartis',
            self::NOT_VALIDATED => "La tâche a été revue mais n'est pas conforme aux attentes pédagogiques",
            self::APPROVED => 'La tâche a été approuvée après validation pédagogique',
            self::BESOIN_AIDE => "L'apprenant a besoin d'aide ou d'un accompagnement sur cette tâche.",
            self::A_VALIDER_LIVE_CODING => 'La démonstration collective de Live Coding est terminée, en attente de validation finale par le formateur.',
            self::VALIDE_INTERMEDIAIRE => 'La tâche a franchi une étape de validation intermédiaire avant sa validation finale.',
            self::ABSENT => "L'apprenant était absent lors de la séance consacrée à cette tâche.",
            self::EN_EVALUATION => "La tâche soumise est actuellement en cours d'évaluation par le formateur.",
            self::EN_RATTRAPAGE => 'La tâche Prototype est en rattrapage suite à une première tentative non validée.',
        };
    }

    public function defaultOrdre(): int
    {
        return match ($this) {
            self::TODO => 1,
            self::PAUSED => 2,
            self::IN_PROGRESS => 3,
            self::REVISION_NECESSAIRE => 4,
            self::READY_FOR_LIVE_CODING => 5,
            self::IN_LIVE_CODING => 6,
            self::TO_APPROVE => 7,
            self::LATE => 8,
            self::NOT_VALIDATED => 9,
            self::APPROVED => 10,
            self::BESOIN_AIDE => 11,
            self::A_VALIDER_LIVE_CODING => 12,
            self::VALIDE_INTERMEDIAIRE => 13,
            self::ABSENT => 14,
            self::EN_EVALUATION => 15,
            self::EN_RATTRAPAGE => 16,
        };
    }

    public function defaultColorReference(): string
    {
        return match ($this) {
            self::TODO => 'secondary',
            self::PAUSED => 'danger',
            self::IN_PROGRESS => 'info',
            self::REVISION_NECESSAIRE => 'info',
            self::READY_FOR_LIVE_CODING => 'primary',
            self::IN_LIVE_CODING => 'indigo',
            self::TO_APPROVE => 'warning',
            self::LATE => 'dark',
            self::NOT_VALIDATED => 'orange',
            self::APPROVED => 'success',
            self::BESOIN_AIDE => 'warning',
            self::A_VALIDER_LIVE_CODING => 'warning',
            self::VALIDE_INTERMEDIAIRE => 'teal',
            self::ABSENT => 'secondary',
            self::EN_EVALUATION => 'info',
            self::EN_RATTRAPAGE => 'orange',
        };
    }

    public function isEditableOnlyByFormateur(): bool
    {
        return match ($this) {
            self::LATE,
            self::NOT_VALIDATED,
            self::APPROVED,
            self::VALIDE_INTERMEDIAIRE,
            self::EN_EVALUATION,
            self::EN_RATTRAPAGE => true,
            default => false,
        };
    }

    public function isValidated(): bool
    {
        return in_array($this, [self::APPROVED, self::VALIDE_INTERMEDIAIRE], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::APPROVED, self::NOT_VALIDATED, self::VALIDE_INTERMEDIAIRE], true);
    }

    public function isLiveCoding(): bool
    {
        return in_array($this, [self::READY_FOR_LIVE_CODING, self::IN_LIVE_CODING, self::A_VALIDER_LIVE_CODING], true);
    }

    public function isActiveWork(): bool
    {
        return in_array($this, [self::IN_PROGRESS, self::IN_LIVE_CODING], true);
    }

    public function isValidationQueue(): bool
    {
        return in_array($this, [self::TO_APPROVE, self::EN_EVALUATION], true);
    }

    /**
     * Résolution tolérante d'un code texte vers l'Enum.
     */
    public static function fromCode(?string $code): ?self
    {
        if ($code === null) {
            return null;
        }

        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        return self::tryFrom($normalized);
    }

    /**
     * Tous les codes string officiels.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * Options code => libellé français triées par ordre par défaut (pour formulaires et Gapp).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $cases = self::cases();
        usort($cases, static fn (self $a, self $b): int => $a->defaultOrdre() <=> $b->defaultOrdre());

        $options = [];
        foreach ($cases as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * Liste blanche des codes manipulables directement par un apprenant.
     *
     * @return array<int, string>
     */
    public static function apprenantSelectableValues(): array
    {
        return [
            self::TODO->value,
            self::IN_PROGRESS->value,
            self::PAUSED->value,
            self::IN_LIVE_CODING->value,
            self::TO_APPROVE->value,
            self::BESOIN_AIDE->value,
        ];
    }

    /**
     * Transitions autorisées pour un apprenant depuis un état verrouillé spécifique.
     * Retourne `null` lorsque la liste standard s'applique.
     *
     * @return array<int, string>|null
     */
    public static function apprenantAllowedTransitionsFrom(?self $current): ?array
    {
        if ($current === self::EN_RATTRAPAGE) {
            return [
                self::EN_RATTRAPAGE->value,
                self::READY_FOR_LIVE_CODING->value,
            ];
        }

        return null;
    }

    /**
     * États de travail actif sur une tâche.
     *
     * @return array<int, string>
     */
    public static function activeWorkValues(): array
    {
        return [
            self::IN_PROGRESS->value,
            self::IN_LIVE_CODING->value,
        ];
    }

    /**
     * Tous les états liés au flux Live Coding.
     *
     * @return array<int, string>
     */
    public static function liveCodingValues(): array
    {
        return [
            self::READY_FOR_LIVE_CODING->value,
            self::IN_LIVE_CODING->value,
            self::A_VALIDER_LIVE_CODING->value,
        ];
    }

    /**
     * États Live Coding actifs (prêt ou en cours de démonstration).
     *
     * @return array<int, string>
     */
    public static function liveCodingActiveValues(): array
    {
        return [
            self::READY_FOR_LIVE_CODING->value,
            self::IN_LIVE_CODING->value,
        ];
    }

    /**
     * File d'évaluation formateur (`TachesAEvaluerWidget`, sans `VALIDE_INTERMEDIAIRE`).
     *
     * @return array<int, string>
     */
    public static function validationQueueValues(): array
    {
        return [
            self::TO_APPROVE->value,
            self::EN_EVALUATION->value,
        ];
    }

    /**
     * États d'une tâche de phase Présentation en attente de passage.
     *
     * @return array<int, string>
     */
    public static function presentationPendingValues(): array
    {
        return [
            self::READY_FOR_LIVE_CODING->value,
            self::TO_APPROVE->value,
            self::EN_EVALUATION->value,
        ];
    }

    /**
     * États considérés comme validés (final ou intermédiaire).
     *
     * @return array<int, string>
     */
    public static function validatedValues(): array
    {
        return [
            self::APPROVED->value,
            self::VALIDE_INTERMEDIAIRE->value,
        ];
    }

    /**
     * États finaux (validée, validée intermédiaire ou non validée).
     *
     * @return array<int, string>
     */
    public static function finalValues(): array
    {
        return [
            self::APPROVED->value,
            self::NOT_VALIDATED->value,
            self::VALIDE_INTERMEDIAIRE->value,
        ];
    }

    /**
     * États de rattrapage / reprise demandée par le formateur.
     *
     * @return array<int, string>
     */
    public static function rattrapageValues(): array
    {
        return [
            self::EN_RATTRAPAGE->value,
            self::NOT_VALIDATED->value,
            self::REVISION_NECESSAIRE->value,
        ];
    }

    /**
     * États de blocage pédagogique nécessitant un suivi.
     *
     * @return array<int, string>
     */
    public static function blockingValues(): array
    {
        return [
            self::BESOIN_AIDE->value,
            self::REVISION_NECESSAIRE->value,
            self::EN_RATTRAPAGE->value,
            self::NOT_VALIDATED->value,
        ];
    }

    /**
     * États exclus du calcul de seuil d'avancement collectif.
     *
     * @return array<int, string>
     */
    public static function excludedFromThresholdValues(): array
    {
        return [
            self::ABSENT->value,
        ];
    }

    /**
     * États exclus du dénominateur de progression collective d'une tâche (`TacheAffectation`).
     *
     * @return array<int, string>
     */
    public static function excludedFromProgressionValues(): array
    {
        return [
            self::PAUSED->value,
            self::NOT_VALIDATED->value,
            self::ABSENT->value,
        ];
    }

    /**
     * États comptabilisés comme réalisés dans la progression collective d'une tâche (`TacheAffectation`).
     *
     * @return array<int, string>
     */
    public static function completedForProgressionValues(): array
    {
        return [
            self::TO_APPROVE->value,
            self::EN_EVALUATION->value,
            self::APPROVED->value,
            self::READY_FOR_LIVE_CODING->value,
            self::IN_LIVE_CODING->value,
            self::A_VALIDER_LIVE_CODING->value,
            self::VALIDE_INTERMEDIAIRE->value,
        ];
    }

    /**
     * États actifs suivis dans le widget d'encadrement collectif.
     *
     * @return array<int, string>
     */
    public static function encadrementActiveValues(): array
    {
        return [
            self::IN_LIVE_CODING->value,
            self::READY_FOR_LIVE_CODING->value,
            self::A_VALIDER_LIVE_CODING->value,
            self::IN_PROGRESS->value,
            self::PAUSED->value,
        ];
    }

    /**
     * États d'attente Live Coding N2 / Prototype.
     *
     * @return array<int, string>
     */
    public static function liveCodingN2PendingValues(): array
    {
        return [
            self::READY_FOR_LIVE_CODING->value,
            self::TO_APPROVE->value,
            self::EN_EVALUATION->value,
            self::A_VALIDER_LIVE_CODING->value,
        ];
    }

    /**
     * Formate une liste de cas Enum pour clause SQL `IN (...)` sans chaîne en dur.
     *
     * @param  array<int, self>  $cases
     */
    public static function toSqlInList(array $cases): string
    {
        return implode(', ', array_map(
            static fn (self $case): string => "'" . $case->value . "'",
            $cases
        ));
    }
}
