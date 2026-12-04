<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgBlog\Services\Base;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgBlog\Models\Article;
use Modules\Core\Services\BaseService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Modules\Core\App\Helpers\ValidationRuleConverter;

/**
 * Classe ArticleService pour gérer la persistance de l'entité Article.
 */
class BaseArticleService extends BaseService
{
    /**
     * Les champs de recherche disponibles pour articles.
     *
     * @var array
     */
    protected $fieldsSearchable = [
        'titre',
        'contenu',
        'est_publie',
        'date_publication',
        'categorie_id',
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
     * Constructeur de la classe ArticleService.
     */
    public function __construct()
    {
        parent::__construct(new Article());
        $this->fieldsFilterable = [];
        $this->title = __('PkgBlog::article.plural');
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
            $article = $this->find($data['id']);
            $article->fill($data);
        } else {
            $article = $this->createInstance($data);
        }

        // 🛠️ Traitement spécifique en mode édition
        if (!empty($article->id)) {
            // 🔄 Déclaration des composants hasMany à mettre à jour
            $article->hasManyInputsToUpdate = [
            ];

            // 💡 Mise à jour temporaire des attributs pour affichage (sans sauvegarde en base)
            if (!empty($article->hasManyInputsToUpdate)) {
                $this->updateOnlyExistanteAttribute($article->id, $data);
            }
        }

        return $article;
    }

    public function initFieldsFilterable()
    {
        // Initialiser les filtres configurables dynamiquement
        $scopeVariables = $this->viewState->getScopeVariables('article');
        $this->fieldsFilterable = [];
        
            
                if (!array_key_exists('categorie_id', $scopeVariables)) {


                    $categorieService = new \Modules\PkgBlog\Services\CategorieService();
                    $categorieIds = $this->getAvailableFilterValues('categorie_id');
                    $categories = $categorieService->getByIds($categorieIds);

                    $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                        __("PkgBlog::categorie.plural"), 
                        'categorie_id', 
                        \Modules\PkgBlog\Models\Categorie::class, 
                        'nom',
                        $categories
                    );
                }
            



    }


    /**
     * Crée une nouvelle instance de article.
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
    public function getArticleStats(): array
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
            'table' => 'PkgBlog::article._table',
            default => 'PkgBlog::article._table',
        };
    }



    public function prepareDataForIndexView(array $params = []): array
    {
        // Définir le type de vue par défaut
        $default_view_type = 'table';
        $this->viewState->setIfEmpty('article_view_type', $default_view_type);
        $article_viewType = $this->viewState->get('article_view_type', $default_view_type);
    
        // Si viewType = widgets, appliquer filtre visible = 1
        if ($this->viewState->get('article_view_type') === 'widgets') {
            $this->viewState->set("scope.article.visible", 1);
        }else{
            $this->viewState->remove("scope.article.visible");
        }
        
        // Récupération des données
        $articles_data = $this->paginate($params);
        $articles_stats = $this->getarticleStats();
        $articles_total = $this->count();
        $articles_filters = $this->getFieldsFilterable();
        $article_instance = $this->createInstance();
        $article_viewTypes = $this->getViewTypes();
        $article_partialViewName = $this->getPartialViewName($article_viewType);
        $article_title = $this->title;
        $contextKey = $this->viewState->getContextKey();
        // Enregistrer les stats dans le ViewState
        $this->viewState->set('stats.article.stats', $articles_stats);
    
        $articles_permissions = [

            'edit-article' => Auth::user()->can('edit-article'),
            'destroy-article' => Auth::user()->can('destroy-article'),
            'show-article' => Auth::user()->can('show-article'),
        ];

        $abilities = ['update', 'delete', 'view'];
        $articles_permissionsByItem = [];
        $userId = Auth::id();

        foreach ($abilities as $ability) {
            foreach ($articles_data as $item) {
                $articles_permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        $scopeVariables = $this->viewState->getScopeVariablesTitles('article');

        // Préparer les variables à injecter dans compact()
        $compact_value = compact(
            'article_viewTypes',
            'article_viewType',
            'articles_data',
            'articles_stats',
            'articles_total',
            'articles_filters',
            'article_instance',
            'article_title',
            'contextKey',
            'articles_permissions',
            'articles_permissionsByItem',
            'scopeVariables'
        );
    
        return [
            'articles_data' => $articles_data,
            'articles_stats' => $articles_stats,
            'articles_total' => $articles_total,
            'articles_filters' => $articles_filters,
            'article_instance' => $article_instance,
            'article_viewType' => $article_viewType,
            'article_viewTypes' => $article_viewTypes,
            'article_partialViewName' => $article_partialViewName,
            'contextKey' => $contextKey,
            'article_compact_value' => $compact_value,
            'articles_permissions' => $articles_permissions,
            'articles_permissionsByItem' => $articles_permissionsByItem
        ];
    }

    public function bulkUpdateJob($token, $article_ids, $champsCoches, $valeursChamps){
         
       
        $total = count( $article_ids); 
        $jobManager = new JobManager($token,$total);
     

        foreach ($article_ids as $id) {
            $article = $this->find($id);
            $this->authorize('update', $article);
    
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
            'est_publie',
            'categorie_id'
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
    public function buildFieldMeta(Article $e, string $field): array
    {


        // 🔹 Récupérer toutes les règles définies dans le FormRequest
        $rules = (new \Modules\PkgBlog\App\Requests\ArticleRequest())->rules();
        $validationRules = $rules[$field] ?? [];
        if (is_string($validationRules)) {
            $validationRules = explode('|', $validationRules);
        }

        $htmlAttrs = ValidationRuleConverter::toHtmlAttributes($validationRules, $e->toArray());

        $meta = [
            'entity'         => 'article',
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
            case 'est_publie':
                return $this->computeFieldMeta($e, $field, $meta, 'boolean');

            case 'categorie_id':
                 $values = (new \Modules\PkgBlog\Services\CategorieService())
                    ->getAllForSelect($e->categorie)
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
    public function applyInlinePatch(Article $e, array $changes): Article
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
    public function formatDisplayValues(Article $e, array $fields): array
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
                case 'est_publie':
                    $html = view('Core::fields_by_type.boolean', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => ''
                    ])->render();
                    $out[$field] = ['html' => $html];
                    break;
                case 'categorie_id':
                    $html = view('Core::fields_by_type.manytoone', [
                        'entity' => $e,
                        'column' => $field,
                        'nature' => '',
                        'relationName' => 'categorie'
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
