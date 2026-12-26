<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgEvaluateurs\Models\Evaluateur;

/**
 * Service de base généré par Gapp pour l'entité Evaluateur.
 *
 * @gapp-version V3
 */
class BaseEvaluateurService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Evaluateur.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'prenom',
        'email',
        'organism',
        'telephone',
        'user_id',
        'reference',
    ];

    protected array $index_with_relations = ['user', 'affectationProjets'];
    protected array $manyToManyFields = ['affectationProjets'];
    protected array $manyToOneMeta = ['user' => 'name'];
    protected array $manyToManyMeta = ['affectationProjets' => 'id'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
        'prenom',
        'organism',
        'user_id',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
        'prenom' => 'string',
        'organism' => 'string',
        'user_id' => 'select',
    ];

    /**
     * Constructeur de BaseEvaluateurService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Evaluateur());
        $this->title = __('PkgEvaluateurs::evaluateur.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $userService = new UserService();
        $userIds = $this->getAvailableFilterValues('user_id');
        $users = $userService->getByIds($userIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::user.plural'),
            'user_id',
            User::class,
            'name',
            $users
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(Evaluateur $evaluateur, int $limit = 10): array
    {
        $evaluationRealisationProjetsCount = $evaluateur->evaluationRealisationProjets()->toBase()->count();
        $evaluationRealisationProjetsPreview = $evaluateur->evaluationRealisationProjets()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_projet_id', 'evaluateur_id', 'date_evaluation', 'etat_evaluation_projet_id', 'remarques', 'reference'])
            ->map(static fn ($evaluationRealisationProjet) => [
                'id' => $evaluationRealisationProjet->id,
                'remarques' => $evaluationRealisationProjet->remarques,
                'reference' => $evaluationRealisationProjet->reference,
                'date_evaluation' => $evaluationRealisationProjet->date_evaluation
                    ? Carbon::parse($evaluationRealisationProjet->date_evaluation)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        $evaluationRealisationTachesCount = $evaluateur->evaluationRealisationTaches()->toBase()->count();
        $evaluationRealisationTachesPreview = $evaluateur->evaluationRealisationTaches()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'realisation_tache_id', 'evaluateur_id', 'note', 'message', 'evaluation_realisation_projet_id', 'reference'])
            ->map(static fn ($evaluationRealisationTache) => [
                'id' => $evaluationRealisationTache->id,
                'note' => $evaluationRealisationTache->note,
                'message' => $evaluationRealisationTache->message,
                'reference' => $evaluationRealisationTache->reference,
            ])
            ->values()
            ->all();

        return [
            'evaluationRealisationProjets_count' => $evaluationRealisationProjetsCount,
            'evaluationRealisationProjets_preview' => $evaluationRealisationProjetsPreview,
            'evaluationRealisationTaches_count' => $evaluationRealisationTachesCount,
            'evaluationRealisationTaches_preview' => $evaluationRealisationTachesPreview,
        ];
    }

    public function initPassword(int $evaluateurId)
    {
        $evaluateur = $this->find($evaluateurId);
        if (!$evaluateur) {
            return false;
        }
        $value = $evaluateur->save();
        $this->pushServiceMessage('info', 'Traitement', 'Résultat du traitement');
        return $value;
    }
}
