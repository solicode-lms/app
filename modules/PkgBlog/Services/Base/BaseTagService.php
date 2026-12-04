<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgBlog\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgBlog\Models\Tag;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe TagService pour gérer la persistance de l'entité Tag.
 */
class BaseTagService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour tags.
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
     * Constructeur de la classe TagService.
     */
    public function __construct()
    {
        parent::__construct(new Tag());
        $this->fieldsFilterable = [];
        $this->title = __('PkgBlog::tag.plural');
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
            $tag = $this->find($data['id']);
            $tag->fill($data);
        } else {
            $tag = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($tag->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $tag->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($tag->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($tag->id, $data);
            }
        }

        return $tag;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('tag');
        $this->fieldsFilterable = [];
        



    }


    /**
     * Crée une nouvelle instance de tag.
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
    public function getTagStats(): array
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
            'table' => 'PkgBlog::tag._table',
            default => 'PkgBlog::tag._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('tag_view_type', $default_view_type);
        $tag_viewType = $this->viewState->get('tag_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('tag_view_type') === 'widgets') {
            $this->viewState->set("scope.tag.visible", 1);
        }else{
            $this->viewState->remove("scope.tag.visible");
        }
        
        // Récupération des données
        $tags_data = $this->paginate($params);
        $tags_stats = $this->gettagStats();
        $tags_total = $this->count();
        $tags_filters = $this->getFieldsFilterable();
        $tag_instance = $this->createInstance();
        $tag_viewTypes = $this->getViewTypes();
        $tag_partialViewName = $this->getPartialViewName($tag_viewType);
        $tag_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.tag.stats', $tags_stats);
    
        $tags_permissions = [

            'edit-tag' => Auth::user()->can('edit-tag'),
            'destroy-tag' => Auth::user()->can('destroy-tag'),
            'show-tag' => Auth::user()->can('show-tag'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $tags_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($tags_data as $item) {
                $tags_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('tag');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'tag_viewTypes',
            'tag_viewType',
            'tags_data',
            'tags_stats',
            'tags_total',
            'tags_filters',
            'tag_instance',
            'tag_title',
            'contextKey',
            'tags_permissions',
            'tags_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'tags_data' => $tags_data,
            'tags_stats' => $tags_stats,
            'tags_total' => $tags_total,
            'tags_filters' => $tags_filters,
            'tag_instance' => $tag_instance,
            'tag_viewType' => $tag_viewType,
            'tag_viewTypes' => $tag_viewTypes,
            'tag_partialViewName' => $tag_partialViewName,
            'contextKey' => $contextKey,
            'tag_compact_value' => $compact_value,
            'tags_permissions' => $tags_permissions,
            'tags_permissionsByItem' => $tags_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $tag_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $tag_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($tag_ids as $id) {
            $tag = $this->find($id);
            $this->authorize('update', $tag);
    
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
    public function buildFieldMeta(Tag $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgBlog\App\Requests\TagRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'tag',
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
    public function applyInlinePatch(Tag $e, array $changes): Tag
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
    public function formatDisplayValues(Tag $e, array $fields): array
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
