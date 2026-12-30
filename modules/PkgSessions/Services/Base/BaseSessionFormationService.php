<?php
// Gapp v3



namespace Modules\PkgSessions\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgSessions\Models\SessionFormation;

/**
 * Service de base généré par Gapp pour l'entité SessionFormation.
 *
 * @gapp-version V3
 */
class BaseSessionFormationService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour SessionFormation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'ordre',
        'titre',
        'code',
        'thematique',
        'filiere_id',
        'objectifs_pedagogique',
        'titre_prototype',
        'description_prototype',
        'contraintes_prototype',
        'titre_projet',
        'description_projet',
        'contraintes_projet',
        'remarques',
        'date_debut',
        'date_fin',
        'jour_feries_vacances',
        'reference',
        'annee_formation_id',
    ];

    protected array $index_with_relations = ['filiere', 'anneeFormation'];
    protected array $dateTimeFields = ['date_debut', 'date_fin'];
    protected array $manyToOneMeta = ['filiere' => 'code', 'anneeFormation' => 'titre'];
    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'ordre',
        'titre',
        'objectifs_pedagogique',
    ];

    protected array $inlineFieldTypes = [
        'ordre' => 'number',
        'titre' => 'string',
        'objectifs_pedagogique' => 'text',
    ];

    /**
     * Constructeur de BaseSessionFormationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new SessionFormation());
        $this->title = __('PkgSessions::sessionFormation.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::filiere.plural'),
            'filiere_id',
            Filiere::class,
            'code',
            $filieres
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(SessionFormation $sessionFormation, int $limit = 10): array
    {
        $sessionValidationsCount = $sessionFormation->sessionValidations()->toBase()->count();
        $sessionValidationsPreview = $sessionFormation->sessionValidations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'session_formation_id', 'workflow_validation_session_id', 'user_id', 'validated_at', 'remarques', 'reference'])
            ->map(static fn ($sessionValidation) => [
                'id' => $sessionValidation->id,
                'remarques' => $sessionValidation->remarques,
                'reference' => $sessionValidation->reference,
                'validated_at' => $sessionValidation->validated_at
                    ? Carbon::parse($sessionValidation->validated_at)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $alignementUasCount = $sessionFormation->alignementUas()->toBase()->count();
        $alignementUasPreview = $sessionFormation->alignementUas()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'unite_apprentissage_id', 'session_formation_id', 'description', 'reference'])
            ->map(static fn ($alignementUa) => [
                'id' => $alignementUa->id,
                'ordre' => $alignementUa->ordre,
                'description' => $alignementUa->description,
                'reference' => $alignementUa->reference,
            ])
            ->values()
            ->all();

        $livrableSessionsCount = $sessionFormation->livrableSessions()->toBase()->count();
        $livrableSessionsPreview = $sessionFormation->livrableSessions()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'reference', 'titre', 'description', 'session_formation_id', 'nature_livrable_id'])
            ->map(static fn ($livrableSession) => [
                'id' => $livrableSession->id,
                'ordre' => $livrableSession->ordre,
                'reference' => $livrableSession->reference,
                'titre' => $livrableSession->titre,
                'description' => $livrableSession->description,
            ])
            ->values()
            ->all();

        $projetsCount = $sessionFormation->projets()->toBase()->count();
        $projetsPreview = $sessionFormation->projets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'formateur_id', 'filiere_id', 'ordre', 'groupe_id', 'session_formation_id', 'titre', 'travail_a_faire', 'critere_de_travail', 'description', 'reference', 'is_auto_insert_chapitres', 'is_auto_calcule_note_realisation', 'is_session_formation'])
            ->map(static fn ($projet) => [
                'id' => $projet->id,
                'ordre' => $projet->ordre,
                'titre' => $projet->titre,
                'travail_a_faire' => $projet->travail_a_faire,
                'critere_de_travail' => $projet->critere_de_travail,
                'description' => $projet->description,
                'reference' => $projet->reference,
                'is_auto_insert_chapitres' => (bool) $projet->is_auto_insert_chapitres,
                'is_auto_calcule_note_realisation' => (bool) $projet->is_auto_calcule_note_realisation,
                'is_session_formation' => (bool) $projet->is_session_formation,
            ])
            ->values()
            ->all();

        return [
            'sessionValidations_count' => $sessionValidationsCount,
            'sessionValidations_preview' => $sessionValidationsPreview,
            'alignementUas_count' => $alignementUasCount,
            'alignementUas_preview' => $alignementUasPreview,
            'livrableSessions_count' => $livrableSessionsCount,
            'livrableSessions_preview' => $livrableSessionsPreview,
            'projets_count' => $projetsCount,
            'projets_preview' => $projetsPreview,
        ];
    }
}
