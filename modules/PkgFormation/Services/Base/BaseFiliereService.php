<?php
// Gapp v3



namespace Modules\PkgFormation\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgFormation\Models\Filiere;

/**
 * Service de base généré par Gapp pour l'entité Filiere.
 *
 * @gapp-version V3
 */
class BaseFiliereService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Filiere.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'code',
        'nom',
        'description',
        'reference',
    ];

    protected string $labelAttribute = 'code';

    protected array $inlineEditableFields = [
        'code',
        'nom',
    ];

    protected array $inlineFieldTypes = [
        'code' => 'string',
        'nom' => 'string',
    ];

    /**
     * Constructeur de BaseFiliereService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Filiere());
        $this->title = __('PkgFormation::filiere.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Filiere $filiere, int $limit = 10): array
    {
        $groupesCount = $filiere->groupes()->toBase()->count();
        $groupesPreview = $filiere->groupes()
            ->with(['apprenants:id,nom', 'formateurs:id,nom'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'code', 'nom', 'description', 'filiere_id', 'annee_formation_id', 'reference'])
            ->map(static fn ($groupe) => [
                'id' => $groupe->id,
                'code' => $groupe->code,
                'nom' => $groupe->nom,
                'description' => $groupe->description,
                'reference' => $groupe->reference,
                'apprenants' => $groupe->apprenants->pluck('nom')->values()->all(),
                'formateurs' => $groupe->formateurs->pluck('nom')->values()->all(),
            ])
            ->values()
            ->all();

        $modulesCount = $filiere->modules()->toBase()->count();
        $modulesPreview = $filiere->modules()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'code', 'nom', 'description', 'masse_horaire', 'filiere_id', 'isHaveUa', 'reference'])
            ->map(static fn ($module) => [
                'id' => $module->id,
                'code' => $module->code,
                'nom' => $module->nom,
                'description' => $module->description,
                'masse_horaire' => $module->masse_horaire,
                'reference' => $module->reference,
                'isHaveUa' => (bool) $module->isHaveUa,
            ])
            ->values()
            ->all();

        $projetsCount = $filiere->projets()->toBase()->count();
        $projetsPreview = $filiere->projets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'filiere_id', 'ordre', 'groupe_id', 'session_formation_id', 'titre', 'travail_a_faire', 'critere_de_travail', 'formateur_id', 'description', 'reference', 'is_auto_insert_chapitres', 'is_auto_calcule_note_realisation', 'is_session_formation'])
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

        $sessionFormationsCount = $filiere->sessionFormations()->toBase()->count();
        $sessionFormationsPreview = $filiere->sessionFormations()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'ordre', 'titre', 'code', 'thematique', 'filiere_id', 'objectifs_pedagogique', 'titre_prototype', 'description_prototype', 'contraintes_prototype', 'titre_projet', 'description_projet', 'contraintes_projet', 'remarques', 'date_debut', 'date_fin', 'jour_feries_vacances', 'reference', 'annee_formation_id'])
            ->map(static fn ($sessionFormation) => [
                'id' => $sessionFormation->id,
                'ordre' => $sessionFormation->ordre,
                'titre' => $sessionFormation->titre,
                'code' => $sessionFormation->code,
                'thematique' => $sessionFormation->thematique,
                'objectifs_pedagogique' => $sessionFormation->objectifs_pedagogique,
                'titre_prototype' => $sessionFormation->titre_prototype,
                'description_prototype' => $sessionFormation->description_prototype,
                'contraintes_prototype' => $sessionFormation->contraintes_prototype,
                'titre_projet' => $sessionFormation->titre_projet,
                'description_projet' => $sessionFormation->description_projet,
                'contraintes_projet' => $sessionFormation->contraintes_projet,
                'remarques' => $sessionFormation->remarques,
                'jour_feries_vacances' => $sessionFormation->jour_feries_vacances,
                'reference' => $sessionFormation->reference,
                'date_debut' => $sessionFormation->date_debut
                    ? Carbon::parse($sessionFormation->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $sessionFormation->date_fin
                    ? Carbon::parse($sessionFormation->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'groupes_count' => $groupesCount,
            'groupes_preview' => $groupesPreview,
            'modules_count' => $modulesCount,
            'modules_preview' => $modulesPreview,
            'projets_count' => $projetsCount,
            'projets_preview' => $projetsPreview,
            'sessionFormations_count' => $sessionFormationsCount,
            'sessionFormations_preview' => $sessionFormationsPreview,
        ];
    }
}
