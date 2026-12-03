<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\Models\Presence;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe PresenceService pour gérer la persistance de l'entité Presence.
 */
class BasePresenceService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour presences.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'reference',
        'seance_formation_id',
        'apprenant_id',
        'confirme_apprenant_at',
        'est_present',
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
     * Constructeur de la classe PresenceService.
     */
    public function __construct()
    {
        parent::__construct(new Presence());
        $this->fieldsFilterable = [];
        $this->title = __('PkgAbsences::presence.plural');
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
            $presence = $this->find($data['id']);
            $presence->fill($data);
        } else {
            $presence = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($presence->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $presence->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($presence->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($presence->id, $data);
            }
        }

        return $presence;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('presence');
        $this->fieldsFilterable = [];
        
            
                if (!array_key_exists('seance_formation_id', $scopeVariables)) {


                    $seanceFormationService = new \Modules\PkgAbsences\Services\SeanceFormationService();
                    $seanceFormationIds = $this->getAvailableFilterValues('seance_formation_id');
                    $seanceFormations = $seanceFormationService->getByIds($seanceFormationIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgAbsences::seanceFormation.plural"), 
                        'seance_formation_id', 
                        \Modules\PkgAbsences\Models\SeanceFormation::class, 
                        'id',
                        $seanceFormations
                    );
                }
            
            
                if (!array_key_exists('apprenant_id', $scopeVariables)) {


                    $apprenantService = new \Modules\PkgApprenants\Services\ApprenantService();
                    $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
                    $apprenants = $apprenantService->getByIds($apprenantIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgApprenants::apprenant.plural"), 
                        'apprenant_id', 
                        \Modules\PkgApprenants\Models\Apprenant::class, 
                        'nom',
                        $apprenants
                    );
                }
            



    }


    /**
     * Crée une nouvelle instance de presence.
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
    public function getPresenceStats(): array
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
            'table' => 'PkgAbsences::presence._table',
            default => 'PkgAbsences::presence._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('presence_view_type', $default_view_type);
        $presence_viewType = $this->viewState->get('presence_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('presence_view_type') === 'widgets') {
            $this->viewState->set("scope.presence.visible", 1);
        }else{
            $this->viewState->remove("scope.presence.visible");
        }
        
        // Récupération des données
        $presences_data = $this->paginate($params);
        $presences_stats = $this->getpresenceStats();
        $presences_total = $this->count();
        $presences_filters = $this->getFieldsFilterable();
        $presence_instance = $this->createInstance();
        $presence_viewTypes = $this->getViewTypes();
        $presence_partialViewName = $this->getPartialViewName($presence_viewType);
        $presence_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.presence.stats', $presences_stats);
    
        $presences_permissions = [

            'edit-presence' => Auth::user()->can('edit-presence'),
            'destroy-presence' => Auth::user()->can('destroy-presence'),
            'show-presence' => Auth::user()->can('show-presence'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $presences_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($presences_data as $item) {
                $presences_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('presence');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'presence_viewTypes',
            'presence_viewType',
            'presences_data',
            'presences_stats',
            'presences_total',
            'presences_filters',
            'presence_instance',
            'presence_title',
            'contextKey',
            'presences_permissions',
            'presences_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'presences_data' => $presences_data,
            'presences_stats' => $presences_stats,
            'presences_total' => $presences_total,
            'presences_filters' => $presences_filters,
            'presence_instance' => $presence_instance,
            'presence_viewType' => $presence_viewType,
            'presence_viewTypes' => $presence_viewTypes,
            'presence_partialViewName' => $presence_partialViewName,
            'contextKey' => $contextKey,
            'presence_compact_value' => $compact_value,
            'presences_permissions' => $presences_permissions,
            'presences_permissionsByItem' => $presences_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $presence_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $presence_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($presence_ids as $id) {
            $presence = $this->find($id);
            $this->authorize('update', $presence);
    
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
            'seance_formation_id',
            'apprenant_id'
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
    public function buildFieldMeta(Presence $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgAbsences\App\Requests\PresenceRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'presence',
            'id'             => $e->id,
            'field'          => $field,
            'writable'       => in_array($field, $this->getInlineFieldsEditable()),
            'etag'           => $this->etag($e),
            'schema_version' => 'v1',
            'html_attrs'     => $htmlAttrs,
            'validation'     => $validationRules
        ];

       switch ($field) {
            case 'seance_formation_id':
                 $values = (new \Modules\PkgAbsences\Services\SeanceFormationService())
                    ->getAllForSelect($e->seanceFormation)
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
            case 'apprenant_id':
                 $values = (new \Modules\PkgApprenants\Services\ApprenantService())
                    ->getAllForSelect($e->apprenant)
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
    public function applyInlinePatch(Presence $e, array $changes): Presence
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
    public function formatDisplayValues(Presence $e, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            switch ($field) {
                case 'seance_formation_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'seanceFormation'
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;



                case 'apprenant_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'apprenant'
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
