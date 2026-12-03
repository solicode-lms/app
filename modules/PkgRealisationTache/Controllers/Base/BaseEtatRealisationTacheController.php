<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgRealisationTache\Controllers\Base;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\Core\Services\SysColorService;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;
use Modules\PkgAbsences\Services\PresenceTacheAbsenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\AdminController;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgRealisationTache\App\Requests\EtatRealisationTacheRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\App\Jobs\BulkEditJob;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgRealisationTache\App\Exports\EtatRealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\EtatRealisationTacheImport;
use Modules\Core\Services\ContextState;

class BaseEtatRealisationTacheController extends AdminController
{
    protected $etatRealisationTacheService;
    protected $formateurService;
    protected $sysColorService;
    protected $workflowTacheService;

    public function __construct(EtatRealisationTacheService $etatRealisationTacheService, FormateurService $formateurService, SysColorService $sysColorService, WorkflowTacheService $workflowTacheService) {
        parent::__construct();
        $this->service  =  $etatRealisationTacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->formateurService = $formateurService;
        $this->sysColorService = $sysColorService;
        $this->workflowTacheService = $workflowTacheService;
    }

    /**
     */
    public function index(Request $request) {
             
        $this->viewState->setContextKeyIfEmpty('etatRealisationTache.index');
        
        // userHasSentFilter doit être évalué après l'initialisation de contexteKey,
        // mais avant l'application des filtres système.
        $userHasSentFilter = $this->viewState->getFilterVariables('etatRealisationTache');
        $this->service->userHasSentFilter = (count($userHasSentFilter) != 0);


        // ownedByUser
        if(Auth::user()->hasRole('formateur') && $this->viewState->get('scope.etatRealisationTache.formateur_id') == null){
           $this->viewState->init('scope.etatRealisationTache.formateur_id'  , $this->sessionState->get('formateur_id'));
        }



         // Extraire les paramètres de recherche, pagination, filtres
        $etatRealisationTaches_params = array_merge(
            $request->only(['page']),
            ['search' => $request->get(
                'etatRealisationTaches_search',
                $this->viewState->get("filter.etatRealisationTache.etatRealisationTaches_search")
            )],
            $request->except(['etatRealisationTaches_search', 'page'])
        );

        // prepareDataForIndexView
        $tcView = $this->etatRealisationTacheService->prepareDataForIndexView($etatRealisationTaches_params);
        extract($tcView); // Toutes les variables sont injectées automatiquement
        
        // Retourner la vue ou les données pour une requête AJAX
        if ($request->ajax()) {
            if($request['showIndex']){
                return view('PkgRealisationTache::etatRealisationTache._index', $etatRealisationTache_compact_value)->render();
            }else{
                return view($etatRealisationTache_partialViewName, $etatRealisationTache_compact_value)->render();
            }
        }

        return view('PkgRealisationTache::etatRealisationTache.index', $etatRealisationTache_compact_value);
    }
    /**
     */
    protected function dataForCreateView() {
        // ownedByUser
        if(Auth::user()->hasRole('formateur')){
           $this->viewState->set('scope_form.etatRealisationTache.formateur_id'  , $this->sessionState->get('formateur_id'));
        }

        // scopeDataByRole
        $itemEtatRealisationTache = $this->etatRealisationTacheService->createInstance();


        $workflowTaches = $this->workflowTacheService->all();
        $sysColors = $this->sysColorService->all();
        $formateurs = $this->formateurService->all();

        $bulkEdit = false;
        return compact('bulkEdit' ,'itemEtatRealisationTache', 'workflowTaches', 'sysColors', 'formateurs');

    }
    /**
     */
    public function create() {
        $viewData = $this->dataForCreateView();

        if (request()->ajax()) {
            return view('PkgRealisationTache::etatRealisationTache._fields', $viewData);
        }

        return view('PkgRealisationTache::etatRealisationTache.create', $viewData);
    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkEditForm(Request $request) {
        $this->authorizeAction('update');

        $etatRealisationTache_ids = $request->input('ids', []);

        if (!is_array($etatRealisationTache_ids) || count($etatRealisationTache_ids) === 0) {
            return response()->json(['html' => '<div class="alert alert-warning">Aucun élément sélectionné.</div>']);
        }

        // Même traitement de create 

        // ownedByUser
        if(Auth::user()->hasRole('formateur')){
           $this->viewState->set('scope_form.etatRealisationTache.formateur_id'  , $this->sessionState->get('formateur_id'));
        }
 
         $itemEtatRealisationTache = $this->etatRealisationTacheService->find($etatRealisationTache_ids[0]);
         
 
        $workflowTaches = $this->workflowTacheService->getAllForSelect($itemEtatRealisationTache->workflowTache);
        $sysColors = $this->sysColorService->getAllForSelect($itemEtatRealisationTache->sysColor);
        $formateurs = $this->formateurService->getAllForSelect($itemEtatRealisationTache->formateur);

        $bulkEdit = true;

        //  Vider les valeurs : 
        $itemEtatRealisationTache = $this->etatRealisationTacheService->createInstance();
        
        if (request()->ajax()) {
            return view('PkgRealisationTache::etatRealisationTache._fields', compact('bulkEdit', 'etatRealisationTache_ids', 'itemEtatRealisationTache', 'workflowTaches', 'sysColors', 'formateurs'));
        }
        return view('PkgRealisationTache::etatRealisationTache.bulk-edit', compact('bulkEdit', 'etatRealisationTache_ids', 'itemEtatRealisationTache', 'workflowTaches', 'sysColors', 'formateurs'));
    }
    /**
     */
    public function store(EtatRealisationTacheRequest $request) {
        $validatedData = $request->validated();
        $etatRealisationTache = $this->etatRealisationTacheService->create($validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.addSuccess', [
                'entityToString' => $etatRealisationTache,
                'modelName' => __('PkgRealisationTache::etatRealisationTache.singular')]);
        
  
             return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $etatRealisationTache->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );

        }

        return redirect()->route('etatRealisationTaches.edit', ['etatRealisationTache' => $etatRealisationTache->id])->with(
            'success',
            __('Core::msg.addSuccess', [
                'entityToString' => $etatRealisationTache,
                'modelName' => __('PkgRealisationTache::etatRealisationTache.singular')
            ])
        );
    }
    /**
     */
    protected function dataForShowView(string $id) {
        $this->viewState->setContextKey('etatRealisationTache.show_' . $id);

        $itemEtatRealisationTache = $this->etatRealisationTacheService->edit($id);
        $this->authorize('view', $itemEtatRealisationTache);


        $this->viewState->set('scope.presenceTacheAbsence.ancien_etat_realisation_tache_id', $id);


        $presenceTacheAbsenceService =  new PresenceTacheAbsenceService();
        $presenceTacheAbsences_view_data = $presenceTacheAbsenceService->prepareDataForIndexView();
        extract($presenceTacheAbsences_view_data);

        return array_merge(compact('itemEtatRealisationTache'),$presenceTacheAbsence_compact_value);

    }
    /**
     */
    public function show(string $id) {
        $viewData = $this->dataForShowView($id);

        if (request()->ajax()) {
            return view('PkgRealisationTache::etatRealisationTache._show', $viewData);
        }

        return view('PkgRealisationTache::etatRealisationTache.show', $viewData);

    }
    /**
     */
    protected function dataForEditView(string $id) {

        $this->viewState->setContextKey('etatRealisationTache.edit_' . $id);


        $itemEtatRealisationTache = $this->etatRealisationTacheService->edit($id);
        $this->authorize('edit', $itemEtatRealisationTache);


        $workflowTaches = $this->workflowTacheService->getAllForSelect($itemEtatRealisationTache->workflowTache);
        $sysColors = $this->sysColorService->getAllForSelect($itemEtatRealisationTache->sysColor);
        $formateurs = $this->formateurService->getAllForSelect($itemEtatRealisationTache->formateur);


        $this->viewState->set('scope.presenceTacheAbsence.ancien_etat_realisation_tache_id', $id);
        

        $presenceTacheAbsenceService =  new PresenceTacheAbsenceService();
        $presenceTacheAbsences_view_data = $presenceTacheAbsenceService->prepareDataForIndexView();
        extract($presenceTacheAbsences_view_data);

        $bulkEdit = false;

        $viewData = array_merge(compact('bulkEdit' , 'itemEtatRealisationTache','workflowTaches', 'sysColors', 'formateurs'),$presenceTacheAbsence_compact_value);

        return $viewData;

    }
    /**
     */
    public function edit(string $id) {
        $viewData = $this->dataForEditView($id);

        if (request()->ajax()) {
            return view('PkgRealisationTache::etatRealisationTache._edit', $viewData);
        }

        return view('PkgRealisationTache::etatRealisationTache.edit', $viewData);

    }
    /**
     */
    public function update(EtatRealisationTacheRequest $request, string $id) {
        // Vérifie si l'utilisateur peut mettre à jour l'objet 
        $etatRealisationTache = $this->etatRealisationTacheService->find($id);
        $this->authorize('update', $etatRealisationTache);

        $validatedData = $request->validated();
        $etatRealisationTache = $this->etatRealisationTacheService->update($id, $validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.updateSuccess', [
                'entityToString' => $etatRealisationTache,
                'modelName' =>  __('PkgRealisationTache::etatRealisationTache.singular')]);
            
            return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $etatRealisationTache->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );
        }

        return redirect()->route('etatRealisationTaches.index')->with(
            'success',
            __('Core::msg.updateSuccess', [
                'entityToString' => $etatRealisationTache,
                'modelName' =>  __('PkgRealisationTache::etatRealisationTache.singular')
                ])
        );

    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkUpdate(Request $request) {
        $this->authorizeAction('update');

        // 1) Structure de la requête (ids + champs cochés)
        $request->validate([
            'etatRealisationTache_ids'   => ['required', 'array', 'min:1'],
            'fields_modifiables'               => ['required', 'array', 'min:1']
        ]);

        $ids          = $request->input('etatRealisationTache_ids', []);
        $champsCoches = $request->input('fields_modifiables', []);

        // 2) Restreindre aux champs réellement éditables (côté service/UI)
        $updatableFields = $this->service->getFieldsEditable();
        $requestedFields = array_values(array_intersect($champsCoches, $updatableFields));
        if (empty($requestedFields)) {
            return JsonResponseHelper::error("Aucun champ sélectionné valide.");
        }

        // 3) Valeurs “bulk” proposées par l'utilisateur (payload uniforme)
        $valeursChamps = [];
        foreach ($requestedFields as $field) {
            $valeursChamps[$field] = $request->input($field);
        }

        // 4) Charger rules/messages du FormRequest sans dépendre de la current request
        $form         = new \Modules\PkgRealisationTache\App\Requests\EtatRealisationTacheRequest();
        $fullRules    = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        // 5) Autorisation & sanitation par rôles pour CHAQUE ID
        //    -> on intersecte les champs réellement autorisés (via sanitizePayloadByRoles)
        $allowedAcrossAll = $requestedFields;
        foreach ($ids as $id) {
            $model = $this->etatRealisationTacheService->find($id);
            $this->authorize('update', $model);

            // sanitizePayloadByRoles complète les champs non autorisés avec la valeur du modèle
            // et nous retourne la liste des champs "kept" donc effectivement modifiables par cet utilisateur
            [, $kept /* $removed */] = $this->service->sanitizePayloadByRoles(
                $valeursChamps,
                $model,
                $request->user()
            );

            $allowedAcrossAll = array_values(array_intersect($allowedAcrossAll, $kept));
            if (empty($allowedAcrossAll)) {
                break;
            }
        }

        if (empty($allowedAcrossAll)) {
            return JsonResponseHelper::error("Aucun des champs sélectionnés n’est autorisé à être modifié pour les éléments choisis.");
        }

        // 6) Payload & Rules finaux (uniquement champs autorisés pour TOUS les IDs)
        $finalPayload = [];
        foreach ($allowedAcrossAll as $f) {
            $finalPayload[$f] = $valeursChamps[$f] ?? null;
        }

        // Normaliser '' -> null pour les champs "nullable" en se basant sur les valeurs bulk
        foreach ($allowedAcrossAll as $f) {
            $rule = $fullRules[$f] ?? null;
            if (is_string($rule) && str_contains($rule, 'nullable')) {
                if (array_key_exists($f, $valeursChamps) && $valeursChamps[$f] === '') {
                    $finalPayload[$f] = null;
                }
            }
        }

        $finalRules = array_intersect_key($fullRules, array_flip($allowedAcrossAll));

        // 7) Validation finale avec les rules/messages du FormRequest
        \Illuminate\Support\Facades\Validator::make($finalPayload, $finalRules, $fullMessages)->validate();

        // 8) Dispatch du job avec uniquement les champs autorisés
        $jobManager = new JobManager();
        $jobManager->init("bulkUpdateJob", $this->service->modelName, $this->service->moduleName);

        $ignored = array_values(array_diff($requestedFields, $allowedAcrossAll));

        dispatch(new BulkEditJob(
            Auth::id(),
            ucfirst($this->service->moduleName),
            ucfirst($this->service->modelName),
            "bulkUpdateJob",
            $jobManager->getToken(),
            $ids,
            $allowedAcrossAll,
            $finalPayload
        ));

        $msg = 'Mise à jour en masse effectuée avec succès.';
        if (!empty($ignored)) {
            $msg .= ' Champs ignorés (non autorisés) : ' . implode(', ', $ignored) . '.';
        }

        return JsonResponseHelper::success($msg, [
            'traitement_token' => $jobManager->getToken()
        ]);
    
    }
    /**
     */
    public function destroy(Request $request, string $id) {
        // Vérifie si l'utilisateur peut mettre à jour l'objet 
        $etatRealisationTache = $this->etatRealisationTacheService->find($id);
        $this->authorize('delete', $etatRealisationTache);

        $etatRealisationTache = $this->etatRealisationTacheService->destroy($id);

        if ($request->ajax()) {
            $message = __('Core::msg.deleteSuccess', [
                'entityToString' => $etatRealisationTache,
                'modelName' =>  __('PkgRealisationTache::etatRealisationTache.singular')]);
            

            return JsonResponseHelper::success(
                $message,
                $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
            );
        }

        return redirect()->route('etatRealisationTaches.index')->with(
            'success',
            __('Core::msg.deleteSuccess', [
                'entityToString' => $etatRealisationTache,
                'modelName' =>  __('PkgRealisationTache::etatRealisationTache.singular')
                ])
        );


    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request) {
        $this->authorizeAction('destroy');
        $etatRealisationTache_ids = $request->input('ids', []);
        if (!is_array($etatRealisationTache_ids) || count($etatRealisationTache_ids) === 0) {
            return JsonResponseHelper::error("Aucun élément sélectionné.");
        }
        foreach ($etatRealisationTache_ids as $id) {
            $entity = $this->etatRealisationTacheService->find($id);
            // Vérifie si l'utilisateur peut mettre à jour l'objet 
            $etatRealisationTache = $this->etatRealisationTacheService->find($id);
            $this->authorize('delete', $etatRealisationTache);
            $this->etatRealisationTacheService->destroy($id);
        }
        return JsonResponseHelper::success(__('Core::msg.deleteSuccess', [
            'entityToString' => count($etatRealisationTache_ids) . ' éléments',
            'modelName' => __('PkgRealisationTache::etatRealisationTache.plural')
        ]));
    }

    public function export($format)
    {
        $etatRealisationTaches_data = $this->etatRealisationTacheService->all();
        
        // Vérifier le format et exporter en conséquence
        if ($format === 'csv') {
            return Excel::download(new EtatRealisationTacheExport($etatRealisationTaches_data,'csv'), 'etatRealisationTache_export.csv', \Maatwebsite\Excel\Excel::CSV, ['Content-Type' => 'text/csv']);
        } elseif ($format === 'xlsx') {
            return Excel::download(new EtatRealisationTacheExport($etatRealisationTaches_data,'xlsx'), 'etatRealisationTache_export.xlsx', \Maatwebsite\Excel\Excel::XLSX);
        } else {
            return response()->json(['error' => 'Format non supporté'], 400);
        }
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        try {
            Excel::import(new EtatRealisationTacheImport, $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('etatRealisationTaches.index')->withError('Invalid format or missing data.');
        }

        return redirect()->route('etatRealisationTaches.index')->with(
            'success', __('Core::msg.importSuccess', [
            'modelNames' =>  __('PkgRealisationTache::etatRealisationTache.plural')
            ]));



    }

    // Il permet d'afficher les information en format JSON pour une utilisation avec Ajax
    public function getEtatRealisationTaches()
    {
        $etatRealisationTaches = $this->etatRealisationTacheService->all();
        return response()->json($etatRealisationTaches);
    }

    /**
     * @DynamicPermissionIgnore
     * Retourne une tâche (EtatRealisationTache) par ID, en format JSON.
     */
    public function getEtatRealisationTache(Request $request, $id)
    {
        try {
            $etatRealisationTache = $this->etatRealisationTacheService->find($id);
            return response()->json($etatRealisationTache);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Entité non trouvée ou erreur.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
    
    public function dataCalcul(Request $request)
    {
        $data = $request->all();

        // Traitement métier personnalisé (ne modifie pas la base)
        $updatedEtatRealisationTache = $this->etatRealisationTacheService->dataCalcul($data);

        return response()->json(  array_merge(
                   ['success' => true,'entity' => $updatedEtatRealisationTache],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
        ));
    }
    


    /**
     * @DynamicPermissionIgnore
     * Met à jour les attributs, il est utilisé par type View : Widgets
     */
    public function updateAttributes(Request $request)
    {
        // Autorisation dynamique basée sur le nom du contrôleur
        $this->authorizeAction('update');
    
        $updatableFields = $this->service->getFieldsEditable();
        $etatRealisationTacheRequest = new EtatRealisationTacheRequest();
        $fullRules = $etatRealisationTacheRequest->rules();
        $rules = collect($fullRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();

        // Ajout obligatoire de l'ID
        $rules['id'] = ['required', 'integer', 'exists:etat_realisation_taches,id'];
        $validated = $request->validate($rules);

        
        $dataToUpdate = collect($validated)->only($updatableFields)->toArray();
    
        if (empty($dataToUpdate)) {
            return JsonResponseHelper::error('Aucune donnée à mettre à jour.',null, 422);
        }
    
        $this->getService()->updateOnlyExistanteAttribute($validated['id'], $dataToUpdate);
    
        return JsonResponseHelper::success(
             __('Mise à jour réussie.'),
                array_merge(
                    ['entity_id' => $validated['id']],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
        );
    }

    /**
     * Retourne les métadonnées d’un champ (type, options, validation, etag…)
     *  @DynamicPermissionIgnore
     */
    public function fieldMeta(int $id, string $field)
    {
        // $this->authorizeAction('update');
        $itemEtatRealisationTache = EtatRealisationTache::findOrFail($id);


        $data = $this->service->buildFieldMeta($itemEtatRealisationTache, $field);
        return response()->json(
            $data
        );
    }

    /**
     * PATCH inline d’une cellule avec gestion de l’ETag
     * @DynamicPermissionIgnore
     */
    public function patchInline(Request $request, int $id)
    {

        $this->authorizeAction('update');
        $itemEtatRealisationTache = EtatRealisationTache::findOrFail($id);


        // Vérification ETag
        $ifMatch = $request->header('If-Match');
        $etag = $this->service->etag($itemEtatRealisationTache);
        if ($ifMatch && $ifMatch !== $etag) {
            return response()->json(['error' => 'conflict'], 409);
        }

        // Appliquer le patch
        $changes = $request->input('changes', []);
        $updated = $this->service->applyInlinePatch($itemEtatRealisationTache, $changes);

        return response()->json(
            array_merge(
                [
                    "ok"        => true,
                    "entity_id" => $updated->id,
                    "display"   => $this->service->formatDisplayValues($updated, array_keys($changes)),
                    "etag"      => $this->service->etag($updated),
                ],
                $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
            )
        );
    }

   
}