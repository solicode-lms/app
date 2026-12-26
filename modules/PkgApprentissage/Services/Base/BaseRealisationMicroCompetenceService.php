<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Services\EtatRealisationMicroCompetenceService;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Services\MicroCompetenceService;

/**
 * Service de base généré par Gapp pour l'entité RealisationMicroCompetence.
 *
 * @gapp-version V3
 */
class BaseRealisationMicroCompetenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationMicroCompetence.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'micro_competence_id',
        'apprenant_id',
        'progression_cache',
        'note_cache',
        'etat_realisation_micro_competence_id',
        'bareme_cache',
        'bareme_non_evalue_cache',
        'commentaire_formateur',
        'date_debut',
        'date_fin',
        'dernier_update',
        'realisation_competence_id',
        'reference',
        'lien_livrable',
        'progression_ideal_cache',
        'taux_rythme_cache',
        'pourcentage_non_valide_cache',
    ];

    protected array $index_with_relations = ['microCompetence', 'apprenant', 'etatRealisationMicroCompetence.sysColor', 'realisationCompetence'];
    protected array $dateTimeFields = ['date_debut', 'date_fin', 'dernier_update'];
    protected array $manyToOneMeta = ['microCompetence' => 'titre', 'apprenant' => 'nom', 'etatRealisationMicroCompetence' => 'nom', 'realisationCompetence' => 'id'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'micro_competence_id',
        'lien_livrable',
    ];

    protected array $inlineFieldTypes = [
        'micro_competence_id' => 'select',
        'lien_livrable' => 'string',
    ];

    /**
     * Constructeur de BaseRealisationMicroCompetenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationMicroCompetence());
        $this->title = __('PkgApprentissage::realisationMicroCompetence.plural');
    }

    /**
     * Définit la matrice des champs éditables restreints par rôle.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return [
            'micro_competence_id' => ['root'],
            'apprenant_id' => ['root'],
            'progression_cache' => ['root'],
            'note_cache' => ['root'],
            'etat_realisation_micro_competence_id' => ['root'],
            'bareme_cache' => ['root'],
            'RealisationUa' => ['root'],
            'commentaire_formateur' => ['root'],
            'date_debut' => ['root'],
            'date_fin' => ['root'],
            'dernier_update' => ['root'],
            'realisation_competence_id' => ['root'],
            'progression_ideal_cache' => ['root'],
            'taux_rythme_cache' => ['root'],
        ];
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $microCompetenceService = new MicroCompetenceService();
        $microCompetenceIds = $this->getAvailableFilterValues('micro_competence_id');
        $microCompetences = $microCompetenceService->getByIds($microCompetenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::microCompetence.plural'),
            'micro_competence_id',
            MicroCompetence::class,
            'titre',
            $microCompetences
        );

        if (!$this->shouldScopeByOwnership()) {
            $apprenantService = new ApprenantService();
            $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
            $apprenants = $apprenantService->getByIds($apprenantIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::apprenant.plural'),
                'apprenant_id',
                Apprenant::class,
                'nom',
                $apprenants
            );
        }

        $etatRealisationMicroCompetenceService = new EtatRealisationMicroCompetenceService();
        $etatRealisationMicroCompetenceIds = $this->getAvailableFilterValues('etat_realisation_micro_competence_id');
        $etatRealisationMicroCompetences = $etatRealisationMicroCompetenceService->getByIds($etatRealisationMicroCompetenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationMicroCompetence.plural'),
            'etat_realisation_micro_competence_id',
            EtatRealisationMicroCompetence::class,
            'nom',
            $etatRealisationMicroCompetences
        );

        $realisationCompetenceService = new RealisationCompetenceService();
        $realisationCompetenceIds = $this->getAvailableFilterValues('realisation_competence_id');
        $realisationCompetences = $realisationCompetenceService->getByIds($realisationCompetenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::realisationCompetence.plural'),
            'realisation_competence_id',
            RealisationCompetence::class,
            'id',
            $realisationCompetences
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationMicroCompetence $realisationMicroCompetence, int $limit = 10): array
    {
        $realisationUasCount = $realisationMicroCompetence->realisationUas()->toBase()->count();
        $realisationUasPreview = $realisationMicroCompetence->realisationUas()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'unite_apprentissage_id', 'realisation_micro_competence_id', 'etat_realisation_ua_id', 'progression_cache', 'note_cache', 'bareme_cache', 'bareme_non_evalue_cache', 'note_cc_cache', 'date_debut', 'bareme_cc_cache', 'date_fin', 'dernier_update', 'commentaire_formateur', 'reference', 'progression_ideal_cache', 'pourcentage_non_valide_cache', 'taux_rythme_cache'])
            ->map(static fn ($realisationUa) => [
                'id' => $realisationUa->id,
                'progression_cache' => $realisationUa->progression_cache,
                'note_cache' => $realisationUa->note_cache,
                'bareme_cache' => $realisationUa->bareme_cache,
                'bareme_non_evalue_cache' => $realisationUa->bareme_non_evalue_cache,
                'note_cc_cache' => $realisationUa->note_cc_cache,
                'bareme_cc_cache' => $realisationUa->bareme_cc_cache,
                'commentaire_formateur' => $realisationUa->commentaire_formateur,
                'reference' => $realisationUa->reference,
                'progression_ideal_cache' => $realisationUa->progression_ideal_cache,
                'pourcentage_non_valide_cache' => $realisationUa->pourcentage_non_valide_cache,
                'taux_rythme_cache' => $realisationUa->taux_rythme_cache,
                'date_debut' => $realisationUa->date_debut
                    ? Carbon::parse($realisationUa->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationUa->date_fin
                    ? Carbon::parse($realisationUa->date_fin)->format('Y-m-d H:i')
                    : null,
                'dernier_update' => $realisationUa->dernier_update
                    ? Carbon::parse($realisationUa->dernier_update)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'realisationUas_count' => $realisationUasCount,
            'realisationUas_preview' => $realisationUasPreview,
        ];
    }
}
