<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgAbsences\Controllers\Base;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\AdminController;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAbsences\App\Requests\SeancePlanningRequest;
use Modules\PkgAbsences\Models\SeancePlanning;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\App\Jobs\BulkEditJob;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\App\Exports\SeancePlanningExport;
use Modules\PkgAbsences\App\Imports\SeancePlanningImport;
use Modules\Core\Services\ContextState;

class BaseSeancePlanningController extends AdminController
{
    protected $seancePlanningService;
    protected $emploiTempService;
    protected $groupeService;

    public function __construct(SeancePlanningService $seancePlanningService, EmploiTempService $emploiTempService, GroupeService $groupeService) {
        parent::__construct();
        $this->service  =  $seancePlanningService;
        $this->seancePlanningService = $seancePlanningService;
        $this->emploiTempService = $emploiTempService;
        $this->groupeService = $groupeService;
    }

    /**
     */
    public function index(Request $request) {
             
        $this->viewState->setContextKeyIfEmpty('seancePlanning.index');
        
        // userHasSentFilter doit être évalué après l'initialisation de contexteKey,
        // mais avant l'application des filtres système.
        $userHasSentFilter = $this->viewState->getFilterVariables('seancePlanning');
        $this->service->userHasSentFilter = (count($userHasSentFilter) != 0);





         // Extraire les paramètres de recherche, pagination, filtres
        $seancePlannings_params = array_merge(
            $request->only(['page']),
            ['search' => $request->get(
                'seancePlannings_search',
                $this->viewState->get("filter.seancePlanning.seancePlannings_search")
            )],
            $request->except(['seancePlannings_search', 'page'])
        );

        // prepareDataForIndexView
        $tcView = $this->seancePlanningService->prepareDataForIndexView($seancePlannings_params);
        extract($tcView); // Toutes les variables sont injectées automatiquement
        
        // Retourner la vue ou les données pour une requête AJAX
        if ($request->ajax()) {
            if($request['showIndex']){
                return view('PkgAbsences::seancePlanning._index', $seancePlanning_compact_value)->render();
            }else{
                return view($seancePlanning_partialViewName, $seancePlanning_compact_value)->render();
            }
        }

        return view('PkgAbsences::seancePlanning.index', $seancePlanning_compact_value);
    }
    /**
     */
    protected function dataForCreateView() {

        // scopeDataByRole
        $itemSeancePlanning = $this->seancePlanningService->createInstance();


        $emploiTemps = $this->emploiTempService->all();
        $groupes = $this->groupeService->all();

        $bulkEdit = false;
        return compact('bulkEdit' ,'itemSeancePlanning', 'emploiTemps', 'groupes');

    }
    /**
     */
    public function create() {
        $viewData = $this->dataForCreateView();

        if (request()->ajax()) {
            return view('PkgAbsences::seancePlanning._fields', $viewData);
        }

        return view('PkgAbsences::seancePlanning.create', $viewData);
    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkEditForm(Request $request) {
        $this->authorizeAction('update');

        $seancePlanning_ids = $request->input('ids', []);

        if (!is_array($seancePlanning_ids) || count($seancePlanning_ids) === 0) {
            return response()->json(['html' => '<div class="alert alert-warning">Aucun élément sélectionné.</div>']);
        }

        // Même traitement de create 

 
         $itemSeancePlanning = $this->seancePlanningService->find($seancePlanning_ids[0]);
         
 
        $emploiTemps = $this->emploiTempService->getAllForSelect($itemSeancePlanning->emploiTemps);
        $groupes = $this->groupeService->getAllForSelect($itemSeancePlanning->groupe);

        $bulkEdit = true;

        //  Vider les valeurs : 
        $itemSeancePlanning = $this->seancePlanningService->createInstance();
        
        if (request()->ajax()) {
            return view('PkgAbsences::seancePlanning._fields', compact('bulkEdit', 'seancePlanning_ids', 'itemSeancePlanning', 'emploiTemps', 'groupes'));
        }
        return view('PkgAbsences::seancePlanning.bulk-edit', compact('bulkEdit', 'seancePlanning_ids', 'itemSeancePlanning', 'emploiTemps', 'groupes'));
    }
    /**
     */
    public function store(SeancePlanningRequest $request) {
        $validatedData = $request->validated();
        $seancePlanning = $this->seancePlanningService->create($validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.addSuccess', [
                'entityToString' => $seancePlanning,
                'modelName' => __('PkgAbsences::seancePlanning.singular')]);
        
  
             return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $seancePlanning->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );

        }

        return redirect()->route('seancePlannings.edit', ['seancePlanning' => $seancePlanning->id])->with(
            'success',
            __('Core::msg.addSuccess', [
                'entityToString' => $seancePlanning,
                'modelName' => __('PkgAbsences::seancePlanning.singular')
            ])
        );
    }
    /**
     */
    protected function dataForShowView(string $id) {
        $this->viewState->setContextKey('seancePlanning.show_' . $id);

        $itemSeancePlanning = $this->seancePlanningService->edit($id);


        $this->viewState->set('scope.seanceFormation.seance_planning_id', $id);


        $seanceFormationService =  new SeanceFormationService();
        $seanceFormations_view_data = $seanceFormationService->prepareDataForIndexView();
        extract($seanceFormations_view_data);

        return array_merge(compact('itemSeancePlanning'),$seanceFormation_compact_value);

    }
    /**
     */
    public function show(string $id) {
        $viewData = $this->dataForShowView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::seancePlanning._show', $viewData);
        }

        return view('PkgAbsences::seancePlanning.show', $viewData);

    }
    /**
     */
    protected function dataForEditView(string $id) {

        $this->viewState->setContextKey('seancePlanning.edit_' . $id);


        $itemSeancePlanning = $this->seancePlanningService->edit($id);


        $emploiTemps = $this->emploiTempService->getAllForSelect($itemSeancePlanning->emploiTemps);
        $groupes = $this->groupeService->getAllForSelect($itemSeancePlanning->groupe);


        $this->viewState->set('scope.seanceFormation.seance_planning_id', $id);
        

        $seanceFormationService =  new SeanceFormationService();
        $seanceFormations_view_data = $seanceFormationService->prepareDataForIndexView();
        extract($seanceFormations_view_data);

        $bulkEdit = false;

        $viewData = array_merge(compact('bulkEdit' , 'itemSeancePlanning','emploiTemps', 'groupes'),$seanceFormation_compact_value);

        return $viewData;

    }
    /**
     */
    public function edit(string $id) {
        $viewData = $this->dataForEditView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::seancePlanning._edit', $viewData);
        }

        return view('PkgAbsences::seancePlanning.edit', $viewData);

    }
    /**
     */
    public function update(SeancePlanningRequest $request, string $id) {

        $validatedData = $request->validated();
        $seancePlanning = $this->seancePlanningService->update($id, $validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.updateSuccess', [
                'entityToString' => $seancePlanning,
                'modelName' =>  __('PkgAbsences::seancePlanning.singular')]);
            
            return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $seancePlanning->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );
        }

        return redirect()->route('seancePlannings.index')->with(
            'success',
            __('Core::msg.updateSuccess', [
                'entityToString' => $seancePlanning,
                'modelName' =>  __('PkgAbsences::seancePlanning.singular')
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
            'seancePlanning_ids'   => ['required', 'array', 'min:1'],
            'fields_modifiables'               => ['required', 'array', 'min:1']
        ]);

        $ids          = $request->input('seancePlanning_ids', []);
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
        $form         = new \Modules\PkgAbsences\App\Requests\SeancePlanningRequest();
        $fullRules    = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        // 5) Autorisation & sanitation par rôles pour CHAQUE ID
        //    -> on intersecte les champs réellement autorisés (via sanitizePayloadByRoles)
        $allowedAcrossAll = $requestedFields;
        foreach ($ids as $id) {
            $model = $this->seancePlanningService->find($id);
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

        $seancePlanning = $this->seancePlanningService->destroy($id);

        if ($request->ajax()) {
            $message = __('Core::msg.deleteSuccess', [
                'entityToString' => $seancePlanning,
                'modelName' =>  __('PkgAbsences::seancePlanning.singular')]);
            

            return JsonResponseHelper::success(
                $message,
                $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
            );
        }

        return redirect()->route('seancePlannings.index')->with(
            'success',
            __('Core::msg.deleteSuccess', [
                'entityToString' => $seancePlanning,
                'modelName' =>  __('PkgAbsences::seancePlanning.singular')
                ])
        );


    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request) {
        $this->authorizeAction('destroy');
        $seancePlanning_ids = $request->input('ids', []);
        if (!is_array($seancePlanning_ids) || count($seancePlanning_ids) === 0) {
            return JsonResponseHelper::error("Aucun élément sélectionné.");
        }
        foreach ($seancePlanning_ids as $id) {
            $entity = $this->seancePlanningService->find($id);
            $this->seancePlanningService->destroy($id);
        }
        return JsonResponseHelper::success(__('Core::msg.deleteSuccess', [
            'entityToString' => count($seancePlanning_ids) . ' éléments',
            'modelName' => __('PkgAbsences::seancePlanning.plural')
        ]));
    }

    public function export($format)
    {
        $seancePlannings_data = $this->seancePlanningService->all();
        
        // Vérifier le format et exporter en conséquence
        if ($format === 'csv') {
            return Excel::download(new SeancePlanningExport($seancePlannings_data,'csv'), 'seancePlanning_export.csv', \Maatwebsite\Excel\Excel::CSV, ['Content-Type' => 'text/csv']);
        } elseif ($format === 'xlsx') {
            return Excel::download(new SeancePlanningExport($seancePlannings_data,'xlsx'), 'seancePlanning_export.xlsx', \Maatwebsite\Excel\Excel::XLSX);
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
            Excel::import(new SeancePlanningImport, $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('seancePlannings.index')->withError('Invalid format or missing data.');
        }

        return redirect()->route('seancePlannings.index')->with(
            'success', __('Core::msg.importSuccess', [
            'modelNames' =>  __('PkgAbsences::seancePlanning.plural')
            ]));



    }

    // Il permet d'afficher les information en format JSON pour une utilisation avec Ajax
    public function getSeancePlannings()
    {
        $seancePlannings = $this->seancePlanningService->all();
        return response()->json($seancePlannings);
    }

    /**
     * @DynamicPermissionIgnore
     * Retourne une tâche (SeancePlanning) par ID, en format JSON.
     */
    public function getSeancePlanning(Request $request, $id)
    {
        try {
            $seancePlanning = $this->seancePlanningService->find($id);
            return response()->json($seancePlanning);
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
        $updatedSeancePlanning = $this->seancePlanningService->dataCalcul($data);

        return response()->json(  array_merge(
                   ['success' => true,'entity' => $updatedSeancePlanning],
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
        $seancePlanningRequest = new SeancePlanningRequest();
        $fullRules = $seancePlanningRequest->rules();
        $rules = collect($fullRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();

        // Ajout obligatoire de l'ID
        $rules['id'] = ['required', 'integer', 'exists:seance_plannings,id'];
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
        $itemSeancePlanning = SeancePlanning::findOrFail($id);


        $data = $this->service->buildFieldMeta($itemSeancePlanning, $field);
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
        $itemSeancePlanning = SeancePlanning::findOrFail($id);


        // Vérification ETag
        $ifMatch = $request->header('If-Match');
        $etag = $this->service->etag($itemSeancePlanning);
        if ($ifMatch && $ifMatch !== $etag) {
            return response()->json(['error' => 'conflict'], 409);
        }

        // Appliquer le patch
        $changes = $request->input('changes', []);
        $updated = $this->service->applyInlinePatch($itemSeancePlanning, $changes);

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