<?php

namespace Modules\PkgTableauBord\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;
use Modules\PkgTableauBord\Services\Base\BaseSuiviAccompagnementService;
use Modules\PkgTableauBord\Services\Traits\SuiviAccompagnement\SuiviAccompagnementWidgetInterventionTrait;

/**
 * Service métier SuiviAccompagnement — matrice stricte de droits, synchronisation
 * automatique `est_traite` / `est_resolu` / `traite_le` et sérialisation enrichie sans N+1.
 *
 * @gapp-version V3
 */
class SuiviAccompagnementService extends BaseSuiviAccompagnementService
{
    use SuiviAccompagnementWidgetInterventionTrait;
    /**
     * Relations chargées en liste pour éviter les requêtes N+1 dans `serializeItem()`.
     *
     * @var array<int, string>
     */
    protected array $index_with_relations = [
        'realisationTache.tache',
        'realisationTache.etatRealisationTache.workflowTache',
        'realisationTache.realisationProjet.apprenant',
        'realisationTache.realisationProjet.affectationProjet.projet',
        'realisationTache.realisationProjet.affectationProjet.groupe',
        'formateur',
    ];

    /**
     * Initialise les filtres avec les types d'accompagnement valides.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $realisationTacheService = app(RealisationTacheService::class);
        $realisationTacheIds = $this->getAvailableFilterValues('realisation_tache_id');
        $realisationTaches = $realisationTacheService->getByIds($realisationTacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::realisationTache.plural'),
            'realisation_tache_id',
            RealisationTache::class,
            'id',
            $realisationTaches
        );

        $typeOptions = [];
        foreach (SuiviAccompagnement::getTypeLabels() as $code => $label) {
            $typeOptions[] = ['id' => $code, 'label' => $label];
        }

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')),
            'field' => 'type_remediation',
            'type' => 'String',
            'placeholder' => __('Tous types'),
            'options' => $typeOptions,
        ];

        if (!$this->shouldScopeByOwnership()) {
            $formateurService = app(FormateurService::class);
            $formateurIds = $this->getAvailableFilterValues('formateur_id');
            $formateurs = $formateurService->getByIds($formateurIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgFormation::formateur.plural'),
                'formateur_id',
                Formateur::class,
                'nom',
                $formateurs
            );
        }

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')),
            'field' => 'est_traite',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }

    /**
     * Crée un suivi après contrôle strict de rôle, forçage `formateur_id` et synchro résolution.
     *
     * @throws AuthorizationException
     */
    public function create(array|object $data)
    {
        if (is_object($data) && $data instanceof Model) {
            $data = $data->getAttributes();
        }
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Les données doivent être un tableau ou un objet Eloquent.');
        }

        $this->assertCanWrite(null);
        $this->enforceFormateurOwnership($data);
        $this->syncResolutionFields($data, null);

        if (empty($data['reference'])) {
            $temp = new SuiviAccompagnement($data);
            $data['reference'] = $temp->generateReference();
        }

        return parent::create($data);
    }

    /**
     * Met à jour un suivi après contrôle strict de propriété et synchro `est_traite`/`est_resolu`/`traite_le`.
     *
     * @throws AuthorizationException
     */
    public function update($idOrItem, array $data)
    {
        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        if (!$entity) {
            return false;
        }

        $this->assertCanWrite($entity);
        $this->enforceFormateurOwnership($data);
        $this->syncResolutionFields($data, $entity);

        return parent::update($entity, $data);
    }

    /**
     * Met à jour partiellement (inline / bulk) après contrôle strict de propriété et synchro résolution.
     *
     * @throws AuthorizationException
     */
    public function updateOnlyExistanteAttribute($idOrItem, array $data)
    {
        $entity = is_object($idOrItem) ? $idOrItem : $this->find((int) $idOrItem);
        if (!$entity) {
            return false;
        }

        $this->assertCanWrite($entity);
        $this->enforceFormateurOwnership($data);
        $this->syncResolutionFields($data, $entity);

        return parent::updateOnlyExistanteAttribute($entity, $data);
    }

    /**
     * Supprime un suivi uniquement si l'utilisateur connecté est le formateur propriétaire.
     *
     * @throws AuthorizationException
     */
    public function destroy($id)
    {
        $entity = $this->find((int) $id);
        if ($entity) {
            $this->assertCanWrite($entity);
        }

        return parent::destroy($id);
    }

    /**
     * Enrichit la sérialisation JSON pour la colonne `apprenant_tache` et la vue admin.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'realisationTache.tache',
            'realisationTache.etatRealisationTache.workflowTache',
            'realisationTache.realisationProjet.apprenant',
            'realisationTache.realisationProjet.affectationProjet.projet',
            'realisationTache.realisationProjet.affectationProjet.groupe',
            'formateur',
        ]);

        $data = parent::serializeItem($item);

        $rt = $item->realisationTache;
        $tache = $rt?->tache;
        $etat = $rt?->etatRealisationTache;
        $wf = $etat?->workflowTache;
        $rp = $rt?->realisationProjet;
        $apprenant = $rp?->apprenant;
        $ap = $rp?->affectationProjet;
        $projet = $ap?->projet;
        $groupe = $ap?->groupe;
        $formateur = $item->formateur;

        $apprenantNom = trim(($apprenant?->nom ?? '') . ' ' . ($apprenant?->prenom ?? ''));
        $formateurNom = trim(($formateur?->nom ?? '') . ' ' . ($formateur?->prenom ?? ''));
        $user = Auth::user();
        $isAdminViewer = $user && method_exists($user, 'hasAnyRole')
            ? $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])
            : false;

        $typeLabels = SuiviAccompagnement::getTypeLabels();

        return array_merge($data, [
            'apprenant_nom' => $apprenantNom !== '' ? $apprenantNom : null,
            'tache_titre' => $tache?->titre,
            'tache_ordre' => $tache?->ordre !== null ? (int) $tache->ordre : null,
            'etat_nom' => $etat?->nom ?? $wf?->titre ?? $wf?->code,
            'etat_code' => $wf?->code,
            'projet_titre' => $projet?->titre,
            'groupe_code' => $groupe?->code ?? $groupe?->nom,
            'formateur_nom' => $formateurNom !== '' ? $formateurNom : ($formateur?->nom ?? null),
            'type_remediation_label' => $typeLabels[$data['type_remediation'] ?? ''] ?? ($data['type_remediation'] ?? null),
            'is_admin_viewer' => $isAdminViewer,
        ]);
    }

    /**
     * Formate les valeurs inline avec `Oui` / `Non` pour `est_traite` (évite `Publié` / `Brouillon`).
     *
     * @param array<int, string> $fields
     * @return array<string, array<string, mixed>>
     */
    public function formatDisplayValues(Model $entity, array $fields): array
    {
        $out = parent::formatDisplayValues($entity, $fields);

        if (isset($out['est_traite'])) {
            $out['est_traite']['text'] = $out['est_traite']['value'] ? __('Oui') : __('Non');
        }

        if (isset($out['type_remediation'])) {
            $labels = SuiviAccompagnement::getTypeLabels();
            $val = (string) ($out['type_remediation']['value'] ?? '');
            $out['type_remediation']['text'] = $labels[$val] ?? ($val !== '' ? $val : '—');
        }

        return $out;
    }

    /**
     * Applique la matrice stricte d'écriture : seul le formateur propriétaire peut créer, modifier ou supprimer.
     * En contexte CLI non authentifié (seeders / migrations), l'opération reste autorisée.
     *
     * @throws AuthorizationException
     */
    protected function assertCanWrite(?Model $entity): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = $user->formateur?->id;
            if (!$formateurId) {
                throw new AuthorizationException(__("Profil formateur manquant pour modifier un suivi d'accompagnement."));
            }
            if ($entity !== null && (int) $entity->getAttribute('formateur_id') !== (int) $formateurId) {
                throw new AuthorizationException(__("Vous ne pouvez modifier que vos propres suivis d'accompagnement."));
            }

            return;
        }

        throw new AuthorizationException(__("Accès en lecture seule : seul le formateur propriétaire peut modifier un suivi d'accompagnement."));
    }

    /**
     * Force `formateur_id` au profil formateur connecté lors des écritures.
     *
     * @param array<string, mixed> $data
     */
    protected function enforceFormateurOwnership(array &$data): void
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'hasRole') && $user->hasRole(Role::FORMATEUR_ROLE) && $user->formateur?->id) {
            $data['formateur_id'] = (int) $user->formateur->id;
        }
    }

    /**
     * Synchronise automatiquement `est_resolu` et `traite_le` à partir de `est_traite`.
     *
     * @param array<string, mixed> $data
     */
    protected function syncResolutionFields(array &$data, ?Model $existing): void
    {
        if (array_key_exists('est_traite', $data)) {
            $estTraite = filter_var($data['est_traite'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            $data['est_traite'] = $estTraite;
            $data['est_resolu'] = $estTraite;

            if ($estTraite) {
                $existingTraiteLe = $existing?->getAttribute('traite_le');
                if (empty($data['traite_le'])) {
                    $data['traite_le'] = $existingTraiteLe ?: now();
                }
            } else {
                $data['traite_le'] = null;
            }
        } elseif ($existing === null) {
            $data['est_traite'] = false;
            $data['est_resolu'] = false;
            $data['traite_le'] = null;
        }
    }
}
