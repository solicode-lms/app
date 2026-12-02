<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe SeancePlanningService pour gérer la persistance de l'entité SeancePlanning.
 */
class BaseSeancePlanningService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour seancePlannings.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'reference',
        'emploi_temps_id',
        'groupe_id',
        'jour_semaine',
        'code_seance',
        'est_confirmee',
        'remarque'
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
     * Constructeur de la classe SeancePlanningService.
     */
    public function __construct()
    {
        parent::__construct(new SeancePlanning());
        $this->fieldsFilterable = [];
        $this->title = __('PkgAbsences::seancePlanning.plural');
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
            $seancePlanning = $this->find($data['id']);
            $seancePlanning->fill($data);
        } else {
            $seancePlanning = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($seancePlanning->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $seancePlanning->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($seancePlanning->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($seancePlanning->id, $data);
            }
        }

        return $seancePlanning;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('seancePlanning');
        $this->fieldsFilterable = [];
        
            
                if (!array_key_exists('emploi_temps_id', $scopeVariables)) {


                    $emploiTempService = new \Modules\PkgAbsences\Services\EmploiTempService();
                    $emploiTempIds = $this->getAvailableFilterValues('emploi_temps_id');
                    $emploiTemps = $emploiTempService->getByIds($emploiTempIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgAbsences::emploiTemp.plural"), 
                        'emploi_temps_id', 
                        \Modules\PkgAbsences\Models\EmploiTemp::class, 
                        'titre',
                        $emploiTemps
                    );
                }
            
            
                if (!array_key_exists('groupe_id', $scopeVariables)) {


                    $groupeService = new \Modules\PkgApprenants\Services\GroupeService();
                    $groupeIds = $this->getAvailableFilterValues('groupe_id');
                    $groupes = $groupeService->getByIds($groupeIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgApprenants::groupe.plural"), 
                        'groupe_id', 
                        \Modules\PkgApprenants\Models\Groupe::class, 
                        'code',
                        $groupes
                    );
                }
            



    }


    /**
     * Crée une nouvelle instance de seancePlanning.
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
    public function getSeancePlanningStats(): array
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
            'table' => 'PkgAbsences::seancePlanning._table',
            default => 'PkgAbsences::seancePlanning._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('seancePlanning_view_type', $default_view_type);
        $seancePlanning_viewType = $this->viewState->get('seancePlanning_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('seancePlanning_view_type') === 'widgets') {
            $this->viewState->set("scope.seancePlanning.visible", 1);
        }else{
            $this->viewState->remove("scope.seancePlanning.visible");
        }
        
        // Récupération des données
        $seancePlannings_data = $this->paginate($params);
        $seancePlannings_stats = $this->getseancePlanningStats();
        $seancePlannings_total = $this->count();
        $seancePlannings_filters = $this->getFieldsFilterable();
        $seancePlanning_instance = $this->createInstance();
        $seancePlanning_viewTypes = $this->getViewTypes();
        $seancePlanning_partialViewName = $this->getPartialViewName($seancePlanning_viewType);
        $seancePlanning_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.seancePlanning.stats', $seancePlannings_stats);
    
        $seancePlannings_permissions = [

            'edit-seancePlanning' => Auth::user()->can('edit-seancePlanning'),
            'destroy-seancePlanning' => Auth::user()->can('destroy-seancePlanning'),
            'show-seancePlanning' => Auth::user()->can('show-seancePlanning'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $seancePlannings_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($seancePlannings_data as $item) {
                $seancePlannings_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('seancePlanning');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'seancePlanning_viewTypes',
            'seancePlanning_viewType',
            'seancePlannings_data',
            'seancePlannings_stats',
            'seancePlannings_total',
            'seancePlannings_filters',
            'seancePlanning_instance',
            'seancePlanning_title',
            'contextKey',
            'seancePlannings_permissions',
            'seancePlannings_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'seancePlannings_data' => $seancePlannings_data,
            'seancePlannings_stats' => $seancePlannings_stats,
            'seancePlannings_total' => $seancePlannings_total,
            'seancePlannings_filters' => $seancePlannings_filters,
            'seancePlanning_instance' => $seancePlanning_instance,
            'seancePlanning_viewType' => $seancePlanning_viewType,
            'seancePlanning_viewTypes' => $seancePlanning_viewTypes,
            'seancePlanning_partialViewName' => $seancePlanning_partialViewName,
            'contextKey' => $contextKey,
            'seancePlanning_compact_value' => $compact_value,
            'seancePlannings_permissions' => $seancePlannings_permissions,
            'seancePlannings_permissionsByItem' => $seancePlannings_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $seancePlanning_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $seancePlanning_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($seancePlanning_ids as $id) {
            $seancePlanning = $this->find($id);
            $this->authorize('update', $seancePlanning);
    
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
            'emploi_temps_id',
            'groupe_id'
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
    public function buildFieldMeta(SeancePlanning $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgAbsences\App\Requests\SeancePlanningRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'seance_planning',
            'id'             => $e->id,
            'field'          => $field,
            'writable'       => in_array($field, $this->getInlineFieldsEditable()),
            'etag'           => $this->etag($e),
            'schema_version' => 'v1',
            'html_attrs'     => $htmlAttrs,
            'validation'     => $validationRules
        ];

       switch ($field) {
            case 'emploi_temps_id':
                 $values = (new \Modules\PkgAbsences\Services\EmploiTempService())
                    ->getAllForSelect($e->emploiTemps)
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
            case 'groupe_id':
                 $values = (new \Modules\PkgApprenants\Services\GroupeService())
                    ->getAllForSelect($e->groupe)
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
    public function applyInlinePatch(SeancePlanning $e, array $changes): SeancePlanning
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
    public function formatDisplayValues(SeancePlanning $e, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            switch ($field) {
                case 'emploi_temps_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'emploiTemps'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;



                case 'groupe_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'groupe'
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
