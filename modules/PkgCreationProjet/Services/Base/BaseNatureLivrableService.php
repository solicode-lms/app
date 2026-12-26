<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgCreationProjet\Models\NatureLivrable;

/**
 * Service de base généré par Gapp pour l'entité NatureLivrable.
 *
 * @gapp-version V3
 */
class BaseNatureLivrableService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour NatureLivrable.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'description',
        'reference',
    ];

    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
    ];

    /**
     * Constructeur de BaseNatureLivrableService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new NatureLivrable());
        $this->title = __('PkgCreationProjet::natureLivrable.plural');
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(NatureLivrable $natureLivrable, int $limit = 10): array
    {
        $livrableSessionsCount = $natureLivrable->livrableSessions()->toBase()->count();
        $livrableSessionsPreview = $natureLivrable->livrableSessions()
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

        $livrablesCount = $natureLivrable->livrables()->toBase()->count();
        $livrablesPreview = $natureLivrable->livrables()
            ->with(['taches:id,titre'])
            ->latest('id')
            ->take($limit)
            ->get(['id', 'nature_livrable_id', 'titre', 'projet_id', 'description', 'reference', 'is_affichable_seulement_par_formateur'])
            ->map(static fn ($livrable) => [
                'id' => $livrable->id,
                'titre' => $livrable->titre,
                'description' => $livrable->description,
                'reference' => $livrable->reference,
                'is_affichable_seulement_par_formateur' => (bool) $livrable->is_affichable_seulement_par_formateur,
                'taches' => $livrable->taches->pluck('titre')->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'livrableSessions_count' => $livrableSessionsCount,
            'livrableSessions_preview' => $livrableSessionsPreview,
            'livrables_count' => $livrablesCount,
            'livrables_preview' => $livrablesPreview,
        ];
    }
}
