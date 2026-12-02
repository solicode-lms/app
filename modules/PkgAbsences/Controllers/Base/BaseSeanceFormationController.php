<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgAbsences\Controllers\Base;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\SeancePlanningService;
use Modules\PkgAbsences\Services\PresenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\AdminController;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAbsences\App\Requests\SeanceFormationRequest;
use Modules\PkgAbsences\Models\SeanceFormation;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\App\Jobs\BulkEditJob;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\App\Exports\SeanceFormationExport;
use Modules\PkgAbsences\App\Imports\SeanceFormationImport;
use Modules\Core\Services\ContextState;

class BaseSeanceFormationController extends AdminController
{
    protected $seanceFormationService;
    protected $seancePlanningService;

    public function __construct(SeanceFormationService $seanceFormationService, SeancePlanningService $seancePlanningService) {
        parent::__construct();
        $this->service  =  $seanceFormationService;
        $this->seanceFormationService = $seanceFormationService;
        $this->seancePlanningService = $seancePlanningService;
    }

    /**
     */
    public function index(Request $request) {
             
        $this->viewState->setContextKeyIfEmpty('seanceFormation.index');
        
        // userHasSentFilter doit être évalué après l'initialisation de contexteKey,
        // mais avant l'application des filtres système.
        $userHasSentFilter = $this->viewState->getFilterVariables('seanceFormation');
        $this->service->userHasSentFilter = (count($userHasSentFilter) != 0);





         // Extraire les paramètres de recherche, pagination, filtres
        $seanceFormations_params = array_merge(
            $request->only(['page']),
            ['search' => $request->get(
                'seanceFormations_search',
                $this->viewState->get("filter.seanceFormation.seanceFormations_search")
            )],
            $request->except(['seanceFormations_search', 'page'])
        );

        // prepareDataForIndexView
        $tcView = $this->seanceFormationService->prepareDataForIndexView($seanceFormations_params);
        extract($tcView); // Toutes les variables sont injectées automatiquement
        
        // Retourner la vue ou les données pour une requête AJAX
        if ($request->ajax()) {
            if($request['showIndex']){
                return view('PkgAbsences::seanceFormation._index', $seanceFormation_compact_value)->render();
            }else{
                return view($seanceFormation_partialViewName, $seanceFormation_compact_value)->render();
            }
        }

        return view('PkgAbsences::seanceFormation.index', $seanceFormation_compact_value);
    }
    /**
     */
    protected function dataForCreateView() {

        // scopeDataByRole
        $itemSeanceFormation = $this->seanceFormationService->createInstance();


        $seancePlannings = $this->seancePlanningService->all();

        $bulkEdit = false;
        return compact('bulkEdit' ,'itemSeanceFormation', 'seancePlannings');

    }
    /**
     */
    public function create() {
        $viewData = $this->dataForCreateView();

        if (request()->ajax()) {
            return view('PkgAbsences::seanceFormation._fields', $viewData);
        }

        return view('PkgAbsences::seanceFormation.create', $viewData);
    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkEditForm(Request $request) {
        $this->authorizeAction('update');

        $seanceFormation_ids = $request->input('ids', []);

        if (!is_array($seanceFormation_ids) || count($seanceFormation_ids) === 0) {
            return response()->json(['html' => '<div class="alert alert-warning">Aucun élément sélectionné.</div>']);
        }

        // Même traitement de create 

 
         $itemSeanceFormation = $this->seanceFormationService->find($seanceFormation_ids[0]);
         
 
        $seancePlannings = $this->seancePlanningService->getAllForSelect($itemSeanceFormation->seancePlanning);

        $bulkEdit = true;

        //  Vider les valeurs : 
        $itemSeanceFormation = $this->seanceFormationService->createInstance();
        
        if (request()->ajax()) {
            return view('PkgAbsences::seanceFormation._fields', compact('bulkEdit', 'seanceFormation_ids', 'itemSeanceFormation', 'seancePlannings'));
        }
        return view('PkgAbsences::seanceFormation.bulk-edit', compact('bulkEdit', 'seanceFormation_ids', 'itemSeanceFormation', 'seancePlannings'));
    }
    /**
     */
    public function store(SeanceFormationRequest $request) {
        $validatedData = $request->validated();
        $seanceFormation = $this->seanceFormationService->create($validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.addSuccess', [
                'entityToString' => $seanceFormation,
                'modelName' => __('PkgAbsences::seanceFormation.singular')]);
        
  
             return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $seanceFormation->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );

        }

        return redirect()->route('seanceFormations.edit', ['seanceFormation' => $seanceFormation->id])->with(
            'success',
            __('Core::msg.addSuccess', [
                'entityToString' => $seanceFormation,
                'modelName' => __('PkgAbsences::seanceFormation.singular')
            ])
        );
    }
    /**
     */
    protected function dataForShowView(string $id) {
        $this->viewState->setContextKey('seanceFormation.show_' . $id);

        $itemSeanceFormation = $this->seanceFormationService->edit($id);


        $this->viewState->set('scope.presence.seance_formation_id', $id);


        $presenceService =  new PresenceService();
        $presences_view_data = $presenceService->prepareDataForIndexView();
        extract($presences_view_data);

        return array_merge(compact('itemSeanceFormation'),$presence_compact_value);

    }
    /**
     */
    public function show(string $id) {
        $viewData = $this->dataForShowView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::seanceFormation._show', $viewData);
        }

        return view('PkgAbsences::seanceFormation.show', $viewData);

    }
    /**
     */
    protected function dataForEditView(string $id) {

        $this->viewState->setContextKey('seanceFormation.edit_' . $id);


        $itemSeanceFormation = $this->seanceFormationService->edit($id);


        $seancePlannings = $this->seancePlanningService->getAllForSelect($itemSeanceFormation->seancePlanning);


        $this->viewState->set('scope.presence.seance_formation_id', $id);
        

        $presenceService =  new PresenceService();
        $presences_view_data = $presenceService->prepareDataForIndexView();
        extract($presences_view_data);

        $bulkEdit = false;

        $viewData = array_merge(compact('bulkEdit' , 'itemSeanceFormation','seancePlannings'),$presence_compact_value);

        return $viewData;

    }
    /**
     */
    public function edit(string $id) {
        $viewData = $this->dataForEditView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::seanceFormation._edit', $viewData);
        }

        return view('PkgAbsences::seanceFormation.edit', $viewData);

    }
    /**
     */
    public function update(SeanceFormationRequest $request, string $id) {

        $validatedData = $request->validated();
        $seanceFormation = $this->seanceFormationService->update($id, $validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.updateSuccess', [
                'entityToString' => $seanceFormation,
                'modelName' =>  __('PkgAbsences::seanceFormation.singular')]);
            
            return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $seanceFormation->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );
        }

        return redirect()->route('seanceFormations.index')->with(
            'success',
            __('Core::msg.updateSuccess', [
                'entityToString' => $seanceFormation,
                'modelName' =>  __('PkgAbsences::seanceFormation.singular')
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
            'seanceFormation_ids'   => ['required', 'array', 'min:1'],
            'fields_modifiables'               => ['required', 'array', 'min:1']
        ]);

        $ids          = $request->input('seanceFormation_ids', []);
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
        $form         = new \Modules\PkgAbsences\App\Requests\SeanceFormationRequest();
        $fullRules    = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        // 5) Autorisation & sanitation par rôles pour CHAQUE ID
        //    -> on intersecte les champs réellement autorisés (via sanitizePayloadByRoles)
        $allowedAcrossAll = $requestedFields;
        foreach ($ids as $id) {
            $model = $this->seanceFormationService->find($id);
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

        $seanceFormation = $this->seanceFormationService->destroy($id);

        if ($request->ajax()) {
            $message = __('Core::msg.deleteSuccess', [
                'entityToString' => $seanceFormation,
                'modelName' =>  __('PkgAbsences::seanceFormation.singular')]);
            

            return JsonResponseHelper::success(
                $message,
                $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
            );
        }

        return redirect()->route('seanceFormations.index')->with(
            'success',
            __('Core::msg.deleteSuccess', [
                'entityToString' => $seanceFormation,
                'modelName' =>  __('PkgAbsences::seanceFormation.singular')
                ])
        );


    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request) {
        $this->authorizeAction('destroy');
        $seanceFormation_ids = $request->input('ids', []);
        if (!is_array($seanceFormation_ids) || count($seanceFormation_ids) === 0) {
            return JsonResponseHelper::error("Aucun élément sélectionné.");
        }
        foreach ($seanceFormation_ids as $id) {
            $entity = $this->seanceFormationService->find($id);
            $this->seanceFormationService->destroy($id);
        }
        return JsonResponseHelper::success(__('Core::msg.deleteSuccess', [
            'entityToString' => count($seanceFormation_ids) . ' éléments',
            'modelName' => __('PkgAbsences::seanceFormation.plural')
        ]));
    }

    public function export($format)
    {
        $seanceFormations_data = $this->seanceFormationService->all();
        
        // Vérifier le format et exporter en conséquence
        if ($format === 'csv') {
            return Excel::download(new SeanceFormationExport($seanceFormations_data,'csv'), 'seanceFormation_export.csv', \Maatwebsite\Excel\Excel::CSV, ['Content-Type' => 'text/csv']);
        } elseif ($format === 'xlsx') {
            return Excel::download(new SeanceFormationExport($seanceFormations_data,'xlsx'), 'seanceFormation_export.xlsx', \Maatwebsite\Excel\Excel::XLSX);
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
            Excel::import(new SeanceFormationImport, $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('seanceFormations.index')->withError('Invalid format or missing data.');
        }

        return redirect()->route('seanceFormations.index')->with(
            'success', __('Core::msg.importSuccess', [
            'modelNames' =>  __('PkgAbsences::seanceFormation.plural')
            ]));



    }

    // Il permet d'afficher les information en format JSON pour une utilisation avec Ajax
    public function getSeanceFormations()
    {
        $seanceFormations = $this->seanceFormationService->all();
        return response()->json($seanceFormations);
    }

    /**
     * @DynamicPermissionIgnore
     * Retourne une tâche (SeanceFormation) par ID, en format JSON.
     */
    public function getSeanceFormation(Request $request, $id)
    {
        try {
            $seanceFormation = $this->seanceFormationService->find($id);
            return response()->json($seanceFormation);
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
        $updatedSeanceFormation = $this->seanceFormationService->dataCalcul($data);

        return response()->json(  array_merge(
                   ['success' => true,'entity' => $updatedSeanceFormation],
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
        $seanceFormationRequest = new SeanceFormationRequest();
        $fullRules = $seanceFormationRequest->rules();
        $rules = collect($fullRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();

        // Ajout obligatoire de l'ID
        $rules['id'] = ['required', 'integer', 'exists:seance_formations,id'];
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
        $itemSeanceFormation = SeanceFormation::findOrFail($id);


        $data = $this->service->buildFieldMeta($itemSeanceFormation, $field);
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
        $itemSeanceFormation = SeanceFormation::findOrFail($id);


        // Vérification ETag
        $ifMatch = $request->header('If-Match');
        $etag = $this->service->etag($itemSeanceFormation);
        if ($ifMatch && $ifMatch !== $etag) {
            return response()->json(['error' => 'conflict'], 409);
        }

        // Appliquer le patch
        $changes = $request->input('changes', []);
        $updated = $this->service->applyInlinePatch($itemSeanceFormation, $changes);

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