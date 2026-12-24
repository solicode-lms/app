<?php

namespace Modules\PkgRealisationProjets\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\PkgRealisationProjets\Services\Base\BaseLivrablesRealisationService;

/**
 * Service métier LivrablesRealisation — architecture V3 (Base3Service + V1CompatibilityTrait).
 *
 * @gapp-version V3
 */
class LivrablesRealisationService extends BaseLivrablesRealisationService
{
    protected array $index_with_relations = ['realisationProjet', 'livrable'];

    /**
     * Scopage multi-rôles stateless :
     * - Apprenant : ses propres livrables (`realisationProjet.apprenant.user`).
     * - Formateur : les livrables des projets qu'il encadre (`affectationProjet.projet.formateur.user`).
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if ($user && $user->hasRole('formateur') && !$user->hasRole('apprenant')) {
            return $query->whereHas('realisationProjet.affectationProjet.projet.formateur', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Sérialise les champs calculés utiles au rendu du lien et du raccourci github.dev en V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);

        $data['is_github_link'] = method_exists($item, 'isGithubLink') ? $item->isGithubLink() : false;
        $data['github_dev_url'] = method_exists($item, 'getGithubDevUrl') ? $item->getGithubDevUrl() : null;

        return $data;
    }
}
