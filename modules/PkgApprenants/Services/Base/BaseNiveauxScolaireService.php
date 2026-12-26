<?php
// Gapp v3



namespace Modules\PkgApprenants\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\NiveauxScolaire;

/**
 * Service de base généré par Gapp pour l'entité NiveauxScolaire.
 *
 * @gapp-version V3
 */
class BaseNiveauxScolaireService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour NiveauxScolaire.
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
    ];

    protected array $inlineFieldTypes = [
        'code' => 'string',
    ];

    /**
     * Constructeur de BaseNiveauxScolaireService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new NiveauxScolaire());
        $this->title = __('PkgApprenants::niveauxScolaire.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(NiveauxScolaire $niveauxScolaire, int $limit = 10): array
    {
        $apprenantsCount = $niveauxScolaire->apprenants()->toBase()->count();
        $apprenantsPreview = $niveauxScolaire->apprenants()
            ->with(['equipeProjets:id,nom', 'sousGroupes:id,nom', 'groupes:id,code'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nom', 'nom_arab', 'prenom', 'prenom_arab', 'profile_image', 'cin', 'date_naissance', 'sexe', 'nationalite_id', 'lieu_naissance', 'diplome', 'adresse', 'niveaux_scolaire_id', 'tele_num', 'user_id', 'reference', 'matricule', 'date_inscription', 'actif'])
            ->map(static fn ($apprenant) => [
                'id' => $apprenant->id,
                'nom' => $apprenant->nom,
                'nom_arab' => $apprenant->nom_arab,
                'prenom' => $apprenant->prenom,
                'prenom_arab' => $apprenant->prenom_arab,
                'profile_image' => $apprenant->profile_image,
                'cin' => $apprenant->cin,
                'sexe' => $apprenant->sexe,
                'lieu_naissance' => $apprenant->lieu_naissance,
                'diplome' => $apprenant->diplome,
                'adresse' => $apprenant->adresse,
                'tele_num' => $apprenant->tele_num,
                'reference' => $apprenant->reference,
                'matricule' => $apprenant->matricule,
                'actif' => (bool) $apprenant->actif,
                'date_naissance' => $apprenant->date_naissance
                    ? Carbon::parse($apprenant->date_naissance)->format('Y-m-d H:i')
                    : null,
                'date_inscription' => $apprenant->date_inscription
                    ? Carbon::parse($apprenant->date_inscription)->format('Y-m-d H:i')
                    : null,
                'equipeProjets' => $apprenant->equipeProjets->pluck('nom')->values()->all(),
                'sousGroupes' => $apprenant->sousGroupes->pluck('nom')->values()->all(),
                'groupes' => $apprenant->groupes->pluck('code')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'apprenants_count' => $apprenantsCount,
            'apprenants_preview' => $apprenantsPreview,
        ];
    }
}
