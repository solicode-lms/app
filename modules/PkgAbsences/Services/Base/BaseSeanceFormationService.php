<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe SeanceFormationService pour gérer la persistance de l'entité SeanceFormation.
 */
class BaseSeanceFormationService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour seanceFormations.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'reference',
        'seance_planning_id',
        'date_seance',
        'remarque',
        'est_cloturee',
        'forcer_confirmation_apprenant',
        'est_creee_automatiquement'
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
     * Constructeur de la classe SeanceFormationService.
     */
    public function __construct()
    {
        parent::__construct(new SeanceFormation());
        $this->fieldsFilterable = [];
        $this->title = __('PkgAbsences::seanceFormation.plural');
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
            $seanceFormation = $this->find($data['id']);
            $seanceFormation->fill($data);
        } else {
            $seanceFormation = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($seanceFormation->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $seanceFormation->hasManyInputsToUpdate = [
                    'presences' => 'presence-crud',
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($seanceFormation->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($seanceFormation->id, $data);
            }
        }

        return $seanceFormation;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('seanceFormation');
        $this->fieldsFilterable = [];
        
            
                if (!array_key_exists('seance_planning_id', $scopeVariables)) {


                    $seancePlanningService = new \Modules\PkgAbsences\Services\SeancePlanningService();
                    $seancePlanningIds = $this->getAvailableFilterValues('seance_planning_id');
                    $seancePlannings = $seancePlanningService->getByIds($seancePlanningIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgAbsences::seancePlanning.plural"), 
                        'seance_planning_id', 
                        \Modules\PkgAbsences\Models\SeancePlanning::class, 
                        'id',
                        $seancePlannings
                    );
                }
            



    }


    /**
     * Crée une nouvelle instance de seanceFormation.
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
    public function getSeanceFormationStats(): array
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
            'table' => 'PkgAbsences::seanceFormation._table',
            default => 'PkgAbsences::seanceFormation._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('seanceFormation_view_type', $default_view_type);
        $seanceFormation_viewType = $this->viewState->get('seanceFormation_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('seanceFormation_view_type') === 'widgets') {
            $this->viewState->set("scope.seanceFormation.visible", 1);
        }else{
            $this->viewState->remove("scope.seanceFormation.visible");
        }
        
        // Récupération des données
        $seanceFormations_data = $this->paginate($params);
        $seanceFormations_stats = $this->getseanceFormationStats();
        $seanceFormations_total = $this->count();
        $seanceFormations_filters = $this->getFieldsFilterable();
        $seanceFormation_instance = $this->createInstance();
        $seanceFormation_viewTypes = $this->getViewTypes();
        $seanceFormation_partialViewName = $this->getPartialViewName($seanceFormation_viewType);
        $seanceFormation_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.seanceFormation.stats', $seanceFormations_stats);
    
        $seanceFormations_permissions = [

            'edit-seanceFormation' => Auth::user()->can('edit-seanceFormation'),
            'destroy-seanceFormation' => Auth::user()->can('destroy-seanceFormation'),
            'show-seanceFormation' => Auth::user()->can('show-seanceFormation'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $seanceFormations_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($seanceFormations_data as $item) {
                $seanceFormations_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('seanceFormation');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'seanceFormation_viewTypes',
            'seanceFormation_viewType',
            'seanceFormations_data',
            'seanceFormations_stats',
            'seanceFormations_total',
            'seanceFormations_filters',
            'seanceFormation_instance',
            'seanceFormation_title',
            'contextKey',
            'seanceFormations_permissions',
            'seanceFormations_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'seanceFormations_data' => $seanceFormations_data,
            'seanceFormations_stats' => $seanceFormations_stats,
            'seanceFormations_total' => $seanceFormations_total,
            'seanceFormations_filters' => $seanceFormations_filters,
            'seanceFormation_instance' => $seanceFormation_instance,
            'seanceFormation_viewType' => $seanceFormation_viewType,
            'seanceFormation_viewTypes' => $seanceFormation_viewTypes,
            'seanceFormation_partialViewName' => $seanceFormation_partialViewName,
            'contextKey' => $contextKey,
            'seanceFormation_compact_value' => $compact_value,
            'seanceFormations_permissions' => $seanceFormations_permissions,
            'seanceFormations_permissionsByItem' => $seanceFormations_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $seanceFormation_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $seanceFormation_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($seanceFormation_ids as $id) {
            $seanceFormation = $this->find($id);
            $this->authorize('update', $seanceFormation);
    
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
            'seance_planning_id'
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
    public function buildFieldMeta(SeanceFormation $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgAbsences\App\Requests\SeanceFormationRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'seance_formation',
            'id'             => $e->id,
            'field'          => $field,
            'writable'       => in_array($field, $this->getInlineFieldsEditable()),
            'etag'           => $this->etag($e),
            'schema_version' => 'v1',
            'html_attrs'     => $htmlAttrs,
            'validation'     => $validationRules
        ];

       switch ($field) {
            case 'seance_planning_id':
                 $values = (new \Modules\PkgAbsences\Services\SeancePlanningService())
                    ->getAllForSelect($e->seancePlanning)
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
    public function applyInlinePatch(SeanceFormation $e, array $changes): SeanceFormation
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
    public function formatDisplayValues(SeanceFormation $e, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            switch ($field) {
                case 'seance_planning_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'seancePlanning'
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
