<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgBlog\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgBlog\Models\Categorie;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe CategorieService pour gérer la persistance de l'entité Categorie.
 */
class BaseCategorieService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour categories.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'nom',
        'description',
        'reference'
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
     * Constructeur de la classe CategorieService.
     */
    public function __construct()
    {
        parent::__construct(new Categorie());
        $this->fieldsFilterable = [];
        $this->title = __('PkgBlog::categorie.plural');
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
            $categorie = $this->find($data['id']);
            $categorie->fill($data);
        } else {
            $categorie = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($categorie->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $categorie->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($categorie->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($categorie->id, $data);
            }
        }

        return $categorie;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('categorie');
        $this->fieldsFilterable = [];
        



    }


    /**
     * Crée une nouvelle instance de categorie.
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
    public function getCategorieStats(): array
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
            'table' => 'PkgBlog::categorie._table',
            default => 'PkgBlog::categorie._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('categorie_view_type', $default_view_type);
        $categorie_viewType = $this->viewState->get('categorie_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('categorie_view_type') === 'widgets') {
            $this->viewState->set("scope.categorie.visible", 1);
        }else{
            $this->viewState->remove("scope.categorie.visible");
        }
        
        // Récupération des données
        $categories_data = $this->paginate($params);
        $categories_stats = $this->getcategorieStats();
        $categories_total = $this->count();
        $categories_filters = $this->getFieldsFilterable();
        $categorie_instance = $this->createInstance();
        $categorie_viewTypes = $this->getViewTypes();
        $categorie_partialViewName = $this->getPartialViewName($categorie_viewType);
        $categorie_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.categorie.stats', $categories_stats);
    
        $categories_permissions = [

            'edit-categorie' => Auth::user()->can('edit-categorie'),
            'destroy-categorie' => Auth::user()->can('destroy-categorie'),
            'show-categorie' => Auth::user()->can('show-categorie'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $categories_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($categories_data as $item) {
                $categories_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('categorie');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'categorie_viewTypes',
            'categorie_viewType',
            'categories_data',
            'categories_stats',
            'categories_total',
            'categories_filters',
            'categorie_instance',
            'categorie_title',
            'contextKey',
            'categories_permissions',
            'categories_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'categories_data' => $categories_data,
            'categories_stats' => $categories_stats,
            'categories_total' => $categories_total,
            'categories_filters' => $categories_filters,
            'categorie_instance' => $categorie_instance,
            'categorie_viewType' => $categorie_viewType,
            'categorie_viewTypes' => $categorie_viewTypes,
            'categorie_partialViewName' => $categorie_partialViewName,
            'contextKey' => $contextKey,
            'categorie_compact_value' => $compact_value,
            'categories_permissions' => $categories_permissions,
            'categories_permissionsByItem' => $categories_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $categorie_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $categorie_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($categorie_ids as $id) {
            $categorie = $this->find($id);
            $this->authorize('update', $categorie);
    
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
            'nom'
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
    public function buildFieldMeta(Categorie $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgBlog\App\Requests\CategorieRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'categorie',
            'id'             => $e->id,
            'field'          => $field,
            'writable'       => in_array($field, $this->getInlineFieldsEditable()),
            'etag'           => $this->etag($e),
            'schema_version' => 'v1',
            'html_attrs'     => $htmlAttrs,
            'validation'     => $validationRules
        ];

       switch ($field) {
            case 'nom':
                return $this->computeFieldMeta($e, $field, $meta, 'string');
            default:
                abort(404, "Champ $field non pris en charge pour l’édition inline.");
        }
    }

    /**
     * Applique un PATCH inline (validation + sauvegarde)
     */
    public function applyInlinePatch(Categorie $e, array $changes): Categorie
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
    public function formatDisplayValues(Categorie $e, array $fields): array
    {
        $out = [];

        foreach ($fields as $field) {
            switch ($field) {
                case 'nom':
                    $html = view('Core::fields_by_type.string', [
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
