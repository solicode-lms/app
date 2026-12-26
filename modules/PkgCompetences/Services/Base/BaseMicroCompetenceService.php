<?php
// Gapp v3



namespace Modules\PkgCompetences\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\FiliereService;

/**
 * Service de base généré par Gapp pour l'entité MicroCompetence.
 *
 * @gapp-version V3
 */
class BaseMicroCompetenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour MicroCompetence.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'code',
        'titre',
        'sous_titre',
        'competence_id',
        'lien',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['competence'];
    protected array $manyToOneMeta = ['competence' => 'code'];
    protected string $labelAttribute = 'titre';

    protected array $inlineEditableFields = [
        'ordre',
        'code',
        'titre',
        'competence_id',
        'lien',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'code' => 'string',
        'titre' => 'string',
        'competence_id' => 'select',
        'lien' => 'string',
    ];

    /**
     * Constructeur de BaseMicroCompetenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new MicroCompetence());
        $this->title = __('PkgCompetences::microCompetence.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('competence.module.filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgFormation::filiere.plural'),
            'competence.module.filiere_id',
            Filiere::class,
            'id',
            'id',
            $filieres
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(MicroCompetence $microCompetence, int $limit = 10): array
    {
        $uniteApprentissagesCount = $microCompetence->uniteApprentissages()->toBase()->count();
        $uniteApprentissagesPreview = $microCompetence->uniteApprentissages()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'code', 'type_ua', 'nom', 'micro_competence_id', 'lien', 'description', 'reference'])
            ->map(static fn ($uniteApprentissage) => [
                'id' => $uniteApprentissage->id,
                'ordre' => $uniteApprentissage->ordre,
                'code' => $uniteApprentissage->code,
                'type_ua' => $uniteApprentissage->type_ua,
                'nom' => $uniteApprentissage->nom,
                'lien' => $uniteApprentissage->lien,
                'description' => $uniteApprentissage->description,
                'reference' => $uniteApprentissage->reference,
            ])
            ->values()
            ->all();

        $realisationMicroCompetencesCount = $microCompetence->realisationMicroCompetences()->toBase()->count();
        $realisationMicroCompetencesPreview = $microCompetence->realisationMicroCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'micro_competence_id', 'apprenant_id', 'progression_cache', 'note_cache', 'etat_realisation_micro_competence_id', 'bareme_cache', 'bareme_non_evalue_cache', 'commentaire_formateur', 'date_debut', 'date_fin', 'dernier_update', 'realisation_competence_id', 'reference', 'lien_livrable', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationMicroCompetence) => [
                'id' => $realisationMicroCompetence->id,
                'progression_cache' => $realisationMicroCompetence->progression_cache,
                'note_cache' => $realisationMicroCompetence->note_cache,
                'bareme_cache' => $realisationMicroCompetence->bareme_cache,
                'bareme_non_evalue_cache' => $realisationMicroCompetence->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationMicroCompetence->commentaire_formateur,
                'reference' => $realisationMicroCompetence->reference,
                'lien_livrable' => $realisationMicroCompetence->lien_livrable,
                'progression_ideal_cache' => $realisationMicroCompetence->progression_ideal_cache,
                'taux_rythme_cache' => $realisationMicroCompetence->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationMicroCompetence->pourcentage_non_valide_cache,
                'date_debut' => $realisationMicroCompetence->date_debut
                    ? Carbon::parse($realisationMicroCompetence->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationMicroCompetence->date_fin
                    ? Carbon::parse($realisationMicroCompetence->date_fin)->format('Y-m-d H:i')
                    : null,
                'dernier_update' => $realisationMicroCompetence->dernier_update
                    ? Carbon::parse($realisationMicroCompetence->dernier_update)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'uniteApprentissages_count' => $uniteApprentissagesCount,
            'uniteApprentissages_preview' => $uniteApprentissagesPreview,
            'realisationMicroCompetences_count' => $realisationMicroCompetencesCount,
            'realisationMicroCompetences_preview' => $realisationMicroCompetencesPreview,
        ];
    }
}
