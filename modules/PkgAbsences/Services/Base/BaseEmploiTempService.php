<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe EmploiTempService pour gérer la persistance de l'entité EmploiTemp.
 */
class BaseEmploiTempService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour emploiTemps.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'reference',
        'titre',
        'date_debut',
        'date_fin',
        'formateur_id',
        'annee_formation_id',
        'remarque',
        'est_actif',
        'gestion_automatique_absence'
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
     * Constructeur de la classe EmploiTempService.
     */
    public function __construct()
    {
        parent::__construct(new EmploiTemp());
        $this->fieldsFilterable = [];
        $this->title = __('PkgAbsences::emploiTemp.plural');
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
            $emploiTemp = $this->find($data['id']);
            $emploiTemp->fill($data);
        } else {
            $emploiTemp = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($emploiTemp->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $emploiTemp->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($emploiTemp->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($emploiTemp->id, $data);
            }
        }

        return $emploiTemp;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('emploiTemp');
        $this->fieldsFilterable = [];
        
            
                if (!array_key_exists('formateur_id', $scopeVariables)) {


                    $formateurService = new \Modules\PkgFormation\Services\FormateurService();
                    $formateurIds = $this->getAvailableFilterValues('formateur_id');
                    $formateurs = $formateurService->getByIds($formateurIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgFormation::formateur.plural"), 
                        'formateur_id', 
                        \Modules\PkgFormation\Models\Formateur::class, 
                        'nom',
                        $formateurs
                    );
                }
            
            
                if (!array_key_exists('annee_formation_id', $scopeVariables)) {


                    $anneeFormationService = new \Modules\PkgFormation\Services\AnneeFormationService();
                    $anneeFormationIds = $this->getAvailableFilterValues('annee_formation_id');
                    $anneeFormations = $anneeFormationService->getByIds($anneeFormationIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgFormation::anneeFormation.plural"), 
                        'annee_formation_id', 
                        \Modules\PkgFormation\Models\AnneeFormation::class, 
                        'titre',
                        $anneeFormations
                    );
                }
            



    }


    /**
     * Crée une nouvelle instance de emploiTemp.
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
    public function getEmploiTempStats(): array
    {

        $stats = $this->initStats();

        // Ajouter les statistiques du propriétaire
        //$contexteState = $this->getContextState();
        // if ($contexteState !== null) {
        //     $stats[] = $contexteState;
        // }
        

        return $stats;
    }

    public function getContextState()
    {
        $value = $this->viewState->generateTitleFromVariables();
        return [
                "icon" => "fas fa-filter",
                "label" => "Filtre",
                "value" =>  $value
        ];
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
            'table' => 'PkgAbsences::emploiTemp._table',
            default => 'PkgAbsences::emploiTemp._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('emploiTemp_view_type', $default_view_type);
        $emploiTemp_viewType = $this->viewState->get('emploiTemp_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('emploiTemp_view_type') === 'widgets') {
            $this->viewState->set("scope.emploiTemp.visible", 1);
        }else{
            $this->viewState->remove("scope.emploiTemp.visible");
        }
        
        // Récupération des données
        $emploiTemps_data = $this->paginate($params);
        $emploiTemps_stats = $this->getemploiTempStats();
        $emploiTemps_total = $this->count();
        $emploiTemps_filters = $this->getFieldsFilterable();
        $emploiTemp_instance = $this->createInstance();
        $emploiTemp_viewTypes = $this->getViewTypes();
        $emploiTemp_partialViewName = $this->getPartialViewName($emploiTemp_viewType);
        $emploiTemp_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.emploiTemp.stats', $emploiTemps_stats);
    
        $emploiTemps_permissions = [

            'edit-emploiTemp' => Auth::user()->can('edit-emploiTemp'),
            'destroy-emploiTemp' => Auth::user()->can('destroy-emploiTemp'),
            'show-emploiTemp' => Auth::user()->can('show-emploiTemp'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $emploiTemps_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($emploiTemps_data as $item) {
                $emploiTemps_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('emploiTemp');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'emploiTemp_viewTypes',
            'emploiTemp_viewType',
            'emploiTemps_data',
            'emploiTemps_stats',
            'emploiTemps_total',
            'emploiTemps_filters',
            'emploiTemp_instance',
            'emploiTemp_title',
            'contextKey',
            'emploiTemps_permissions',
            'emploiTemps_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'emploiTemps_data' => $emploiTemps_data,
            'emploiTemps_stats' => $emploiTemps_stats,
            'emploiTemps_total' => $emploiTemps_total,
            'emploiTemps_filters' => $emploiTemps_filters,
            'emploiTemp_instance' => $emploiTemp_instance,
            'emploiTemp_viewType' => $emploiTemp_viewType,
            'emploiTemp_viewTypes' => $emploiTemp_viewTypes,
            'emploiTemp_partialViewName' => $emploiTemp_partialViewName,
            'contextKey' => $contextKey,
            'emploiTemp_compact_value' => $compact_value,
            'emploiTemps_permissions' => $emploiTemps_permissions,
            'emploiTemps_permissionsByItem' => $emploiTemps_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $emploiTemp_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $emploiTemp_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($emploiTemp_ids as $id) {
            $emploiTemp = $this->find($id);
            $this->authorize('update', $emploiTemp);
    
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
            'titre',
            'date_debut',
            'date_fin',
            'formateur_id',
            'annee_formation_id',
            'est_actif'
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
    public function buildFieldMeta(EmploiTemp $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgAbsences\App\Requests\EmploiTempRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'emploi_temp',
            'id'             => $e->id,
            'field'          => $field,
            'writable'       => in_array($field, $this->getInlineFieldsEditable()),
            'etag'           => $this->etag($e),
            'schema_version' => 'v1',
            'html_attrs'     => $htmlAttrs,
            'validation'     => $validationRules
        ];

       switch ($field) {
            case 'titre':
                return $this->computeFieldMeta($e, $field, $meta, 'string');
            case 'date_debut':
                return $this->computeFieldMeta($e, $field, $meta, 'date', $validationRules);
            
            case 'date_fin':
                return $this->computeFieldMeta($e, $field, $meta, 'date', $validationRules);
            
            case 'formateur_id':
                 $values = (new \Modules\PkgFormation\Services\FormateurService())
                    ->getAllForSelect($e->formateur)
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
            case 'annee_formation_id':
                 $values = (new \Modules\PkgFormation\Services\AnneeFormationService())
                    ->getAllForSelect($e->anneeFormation)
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
            case 'est_actif':
                return $this->computeFieldMeta($e, $field, $meta, 'boolean');

            default:
                abort(404, "Champ $field non pris en charge pour l’édition inline.");
        }
    }

    /**
     * Applique un PATCH inline (validation + sauvegarde)
     */
    public function applyInlinePatch(EmploiTemp $e, array $changes): EmploiTemp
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
    public function formatDisplayValues(EmploiTemp $e, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            switch ($field) {
                case 'titre':
                    $html = view('Core::fields_by_type.string', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => ''
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;
                case 'date_debut':
                    $html = view('Core::fields_by_type.date', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => ''
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;
                case 'date_fin':
                    $html = view('Core::fields_by_type.date', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => ''
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;
                case 'formateur_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'formateur'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;



                case 'annee_formation_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'anneeFormation'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;



                case 'est_actif':
                    $html = view('Core::fields_by_type.boolean', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => ''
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
