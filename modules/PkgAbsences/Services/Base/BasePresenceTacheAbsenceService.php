<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe PresenceTacheAbsenceService pour gérer la persistance de l'entité PresenceTacheAbsence.
 */
class BasePresenceTacheAbsenceService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour presenceTacheAbsences.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'reference',
        'presence_id',
        'realisation_tache_id',
        'ancien_etat_realisation_tache_id'
    ];



    public function editableFieldsByRoles(): array
    {
        return [
        
        ];
    }


    /**
     * Renvoie les champs de recherche disponibles.
     *
     * @return array
     */
    public function getFieldsSearchable(): array
    {
        return $this->fieldsSearchable;
    }

    /**
     * Constructeur de la classe PresenceTacheAbsenceService.
     */
    public function __construct()
    {
        parent::__construct(new PresenceTacheAbsence());
        $this->fieldsFilterable = [];
        $this->title = __('PkgAbsences::presenceTacheAbsence.plural');
    }


    /**
     * Applique les calculs dynamiques sur les champs marqués avec l’attribut `data-calcule`
     * pendant l’édition ou la création d’une entité.
     *
     * Cette méthode est utilisée dans les formulaires dynamiques pour recalculer certains champs
     * (ex : note, barème, état, progression...) en fonction des valeurs saisies ou modifiées.
     *
     * Elle est déclenchée automatiquement lorsqu’un champ du formulaire possède l’attribut `data-calcule`.
     *
     * @param mixed $data Données en cours d’édition (array ou modèle hydraté sans persistance).
     * @return mixed L’entité enrichie avec les champs recalculés.
     */
    public function dataCalcul($data)
    {
        // 🧾 Chargement ou initialisation de l'entité
        if (!empty($data['id'])) {
            $presenceTacheAbsence = $this->find($data['id']);
            $presenceTacheAbsence->fill($data);
        } else {
            $presenceTacheAbsence = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($presenceTacheAbsence->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $presenceTacheAbsence->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($presenceTacheAbsence->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($presenceTacheAbsence->id, $data);
            }
        }

        return $presenceTacheAbsence;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('presenceTacheAbsence');
        $this->fieldsFilterable = [];
        
            
                if (!array_key_exists('presence_id', $scopeVariables)) {


                    $presenceService = new \Modules\PkgAbsences\Services\PresenceService();
                    $presenceIds = $this->getAvailableFilterValues('presence_id');
                    $presences = $presenceService->getByIds($presenceIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgAbsences::presence.plural"), 
                        'presence_id', 
                        \Modules\PkgAbsences\Models\Presence::class, 
                        'id',
                        $presences
                    );
                }
            
            
                if (!array_key_exists('realisation_tache_id', $scopeVariables)) {


                    $realisationTacheService = new \Modules\PkgRealisationTache\Services\RealisationTacheService();
                    $realisationTacheIds = $this->getAvailableFilterValues('realisation_tache_id');
                    $realisationTaches = $realisationTacheService->getByIds($realisationTacheIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgRealisationTache::realisationTache.plural"), 
                        'realisation_tache_id', 
                        \Modules\PkgRealisationTache\Models\RealisationTache::class, 
                        'id',
                        $realisationTaches
                    );
                }
            
            
                if (!array_key_exists('ancien_etat_realisation_tache_id', $scopeVariables)) {


                    $etatRealisationTacheService = new \Modules\PkgRealisationTache\Services\EtatRealisationTacheService();
                    $etatRealisationTacheIds = $this->getAvailableFilterValues('ancien_etat_realisation_tache_id');
                    $etatRealisationTaches = $etatRealisationTacheService->getByIds($etatRealisationTacheIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgRealisationTache::etatRealisationTache.plural"), 
                        'ancien_etat_realisation_tache_id', 
                        \Modules\PkgRealisationTache\Models\EtatRealisationTache::class, 
                        'nom',
                        $etatRealisationTaches
                    );
                }
            



    }


    /**
     * Crée une nouvelle instance de presenceTacheAbsence.
     *
     * @param array $data Données pour la création.
     * @return mixed
     */
    public function create(array|object $data)
    {
        return parent::create($data);
    }

    /**
    * Obtenir les statistiques par Relation
    *
    * @return array
    */
    public function getPresenceTacheAbsenceStats(): array
    {

        $stats = $this->initStats();

        

        return $stats;
    }




    /**
     * Retourne les types de vues disponibles pour l'index (ex: table, widgets...)
     */
    public function getViewTypes(): array
    {
        return [
            [
                'type'  => 'table',
                'label' => 'Vue Tableau',
                'icon'  => 'fa-table',
            ],
        ];
    }

    /**
     * Retourne le nom de la vue partielle selon le type de vue sélectionné
     */
    public function getPartialViewName(string $viewType): string
    {
        return match ($viewType) {
            'table' => 'PkgAbsences::presenceTacheAbsence._table',
            default => 'PkgAbsences::presenceTacheAbsence._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('presenceTacheAbsence_view_type', $default_view_type);
        $presenceTacheAbsence_viewType = $this->viewState->get('presenceTacheAbsence_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('presenceTacheAbsence_view_type') === 'widgets') {
            $this->viewState->set("scope.presenceTacheAbsence.visible", 1);
        }else{
            $this->viewState->remove("scope.presenceTacheAbsence.visible");
        }
        
        // Récupération des données
        $presenceTacheAbsences_data = $this->paginate($params);
        $presenceTacheAbsences_stats = $this->getpresenceTacheAbsenceStats();
        $presenceTacheAbsences_total = $this->count();
        $presenceTacheAbsences_filters = $this->getFieldsFilterable();
        $presenceTacheAbsence_instance = $this->createInstance();
        $presenceTacheAbsence_viewTypes = $this->getViewTypes();
        $presenceTacheAbsence_partialViewName = $this->getPartialViewName($presenceTacheAbsence_viewType);
        $presenceTacheAbsence_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.presenceTacheAbsence.stats', $presenceTacheAbsences_stats);
    
        $presenceTacheAbsences_permissions = [

            'edit-presenceTacheAbsence' => Auth::user()->can('edit-presenceTacheAbsence'),
            'destroy-presenceTacheAbsence' => Auth::user()->can('destroy-presenceTacheAbsence'),
            'show-presenceTacheAbsence' => Auth::user()->can('show-presenceTacheAbsence'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $presenceTacheAbsences_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($presenceTacheAbsences_data as $item) {
                $presenceTacheAbsences_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('presenceTacheAbsence');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'presenceTacheAbsence_viewTypes',
            'presenceTacheAbsence_viewType',
            'presenceTacheAbsences_data',
            'presenceTacheAbsences_stats',
            'presenceTacheAbsences_total',
            'presenceTacheAbsences_filters',
            'presenceTacheAbsence_instance',
            'presenceTacheAbsence_title',
            'contextKey',
            'presenceTacheAbsences_permissions',
            'presenceTacheAbsences_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'presenceTacheAbsences_data' => $presenceTacheAbsences_data,
            'presenceTacheAbsences_stats' => $presenceTacheAbsences_stats,
            'presenceTacheAbsences_total' => $presenceTacheAbsences_total,
            'presenceTacheAbsences_filters' => $presenceTacheAbsences_filters,
            'presenceTacheAbsence_instance' => $presenceTacheAbsence_instance,
            'presenceTacheAbsence_viewType' => $presenceTacheAbsence_viewType,
            'presenceTacheAbsence_viewTypes' => $presenceTacheAbsence_viewTypes,
            'presenceTacheAbsence_partialViewName' => $presenceTacheAbsence_partialViewName,
            'contextKey' => $contextKey,
            'presenceTacheAbsence_compact_value' => $compact_value,
            'presenceTacheAbsences_permissions' => $presenceTacheAbsences_permissions,
            'presenceTacheAbsences_permissionsByItem' => $presenceTacheAbsences_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $presenceTacheAbsence_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $presenceTacheAbsence_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($presenceTacheAbsence_ids as $id) {
            $presenceTacheAbsence = $this->find($id);
            $this->authorize('update', $presenceTacheAbsence);
    
            $allFields = $this->getFieldsEditable();
            $data = collect($allFields)
                ->filter(fn($field) => in_array($field, $champsCoches))
                ->mapWithKeys(fn($field) => [$field => $valeursChamps[$field]])
                ->toArray();
    
            if (!empty($data)) {
                $this->updateOnlyExistanteAttribute($id, $data);
            }

            $jobManager->tick();
            
        }

        return "done";
    }

    /**
    * Liste des champs autorisés à l’édition inline
    */
    public function getInlineFieldsEditable(): array
    {
        // Champs considérés comme inline
        $inlineFields = [
            'presence_id',
            'realisation_tache_id',
            'ancien_etat_realisation_tache_id'
        ];

        // Récupération des champs autorisés par rôle via getFieldsEditable()
        return array_values(array_intersect(
            $inlineFields,
            $this->getFieldsEditable()
        ));
    }


    /**
     * Construit les métadonnées d’un champ (type, options, validation…)
     */
    public function buildFieldMeta(PresenceTacheAbsence $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgAbsences\App\Requests\PresenceTacheAbsenceRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'presence_tache_absence',
            'id'             => $e->id,
            'field'          => $field,
            'writable'       => in_array($field, $this->getInlineFieldsEditable()),
            'etag'           => $this->etag($e),
            'schema_version' => 'v1',
            'html_attrs'     => $htmlAttrs,
            'validation'     => $validationRules
        ];

       switch ($field) {
            case 'presence_id':
                 $values = (new \Modules\PkgAbsences\Services\PresenceService())
                    ->getAllForSelect($e->presence)
                    ->map(fn($entity) => [
                        'value' => (int) $entity->id,
                        'label' => (string) $entity,
                    ])
                    ->toArray();

                return $this->computeFieldMeta($e, $field, $meta, 'select', [
                    'required' => true,
                    'options'  => [
                        'source' => 'static',
                        'values' => $values,
                    ],
                ]);
            case 'realisation_tache_id':
                 $values = (new \Modules\PkgRealisationTache\Services\RealisationTacheService())
                    ->getAllForSelect($e->realisationTache)
                    ->map(fn($entity) => [
                        'value' => (int) $entity->id,
                        'label' => (string) $entity,
                    ])
                    ->toArray();

                return $this->computeFieldMeta($e, $field, $meta, 'select', [
                    'required' => true,
                    'options'  => [
                        'source' => 'static',
                        'values' => $values,
                    ],
                ]);
            case 'ancien_etat_realisation_tache_id':
                 $values = (new \Modules\PkgRealisationTache\Services\EtatRealisationTacheService())
                    ->getAllForSelect($e->ancienEtatRealisationTache)
                    ->map(fn($entity) => [
                        'value' => (int) $entity->id,
                        'label' => (string) $entity,
                    ])
                    ->toArray();

                return $this->computeFieldMeta($e, $field, $meta, 'select', [
                    'required' => true,
                    'options'  => [
                        'source' => 'static',
                        'values' => $values,
                    ],
                ]);
            default:
                abort(404, "Champ $field non pris en charge pour l’édition inline.");
        }
    }

    /**
     * Applique un PATCH inline (validation + sauvegarde)
     */
    public function applyInlinePatch(PresenceTacheAbsence $e, array $changes): PresenceTacheAbsence
    {
        $allowed = $this->getInlineFieldsEditable();
        $filtered = Arr::only($changes, $allowed);

        if (empty($filtered)) {
            abort(422, 'Aucun champ autorisé.');
        }

        $rules = [];
        foreach ($filtered as $field => $value) {
            $meta = $this->buildFieldMeta($e, $field);
            $rules[$field] = $meta['validation'] ?? ['nullable'];
        }
        
        $e->fill($filtered);
        Validator::make($e->toArray(), $rules)->validate();
        $e = $this->updateOnlyExistanteAttribute($e->id, $filtered);

        return $e;
    }

    /**
     * Formatte les valeurs pour l’affichage inline
     */
    public function formatDisplayValues(PresenceTacheAbsence $e, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            switch ($field) {
                case 'presence_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'presence'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;



                case 'realisation_tache_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'realisationTache'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;



                case 'ancien_etat_realisation_tache_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => 'badge',
                        'relationName' => 'ancienEtatRealisationTache'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;




                default:
                    // fallback générique si champ non pris en charge
                    $html = view('Core::fields_by_type.string', [
                        'entity' => $e,
                        'column' => $field,
                    ])->render();

                    $out[$field] = ['html' => $html];
            }
        }
        return $out;
    }
}
