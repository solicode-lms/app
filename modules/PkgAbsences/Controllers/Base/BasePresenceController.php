<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgAbsences\Controllers\Base;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAbsences\Services\PresenceTacheAbsenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\AdminController;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAbsences\App\Requests\PresenceRequest;
use Modules\PkgAbsences\Models\Presence;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\App\Jobs\BulkEditJob;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\App\Exports\PresenceExport;
use Modules\PkgAbsences\App\Imports\PresenceImport;
use Modules\Core\Services\ContextState;

class BasePresenceController extends AdminController
{
    protected $presenceService;
    protected $apprenantService;
    protected $seanceFormationService;

    public function __construct(PresenceService $presenceService, ApprenantService $apprenantService, SeanceFormationService $seanceFormationService) {
        parent::__construct();
        $this->service  =  $presenceService;
        $this->presenceService = $presenceService;
        $this->apprenantService = $apprenantService;
        $this->seanceFormationService = $seanceFormationService;
    }

    /**
     */
    public function index(Request $request) {
             
        $this->viewState->setContextKeyIfEmpty('presence.index');
        
        // userHasSentFilter doit être évalué après l'initialisation de contexteKey,
        // mais avant l'application des filtres système.
        $userHasSentFilter = $this->viewState->getFilterVariables('presence');
        $this->service->userHasSentFilter = (count($userHasSentFilter) != 0);


        // ownedByUser
        if(Auth::user()->hasRole('formateur') && $this->viewState->get('scope.presence.seanceFormation.seancePlanning.emploiTemps.formateur.user_id') == null){
           $this->viewState->init('scope.presence.seanceFormation.seancePlanning.emploiTemps.formateur.user_id'  , $this->sessionState->get('user_id'));
        }
        if(Auth::user()->hasRole('apprenant') && $this->viewState->get('filter.presence.apprenant_id') == null){
           $this->viewState->init('filter.presence.apprenant_id'  , $this->sessionState->get('apprenant_id'));
        }



         // Extraire les paramètres de recherche, pagination, filtres
        $presences_params = array_merge(
            $request->only(['page']),
            ['search' => $request->get(
                'presences_search',
                $this->viewState->get("filter.presence.presences_search")
            )],
            $request->except(['presences_search', 'page'])
        );

        // prepareDataForIndexView
        $tcView = $this->presenceService->prepareDataForIndexView($presences_params);
        extract($tcView); // Toutes les variables sont injectées automatiquement
        
        // Retourner la vue ou les données pour une requête AJAX
        if ($request->ajax()) {
            if($request['showIndex']){
                return view('PkgAbsences::presence._index', $presence_compact_value)->render();
            }else{
                return view($presence_partialViewName, $presence_compact_value)->render();
            }
        }

        return view('PkgAbsences::presence.index', $presence_compact_value);
    }
    /**
     */
    protected function dataForCreateView() {
        // ownedByUser
        if(Auth::user()->hasRole('formateur')){
           $this->viewState->set('scope_form.presence.seanceFormation.seancePlanning.emploiTemps.formateur.user_id'  , $this->sessionState->get('user_id'));
        }
        if(Auth::user()->hasRole('apprenant')){
           $this->viewState->set('scope_form.presence.apprenant_id'  , $this->sessionState->get('apprenant_id'));
        }

        // scopeDataByRole
        $itemPresence = $this->presenceService->createInstance();


        $seanceFormations = $this->seanceFormationService->all();
        $apprenants = $this->apprenantService->all();

        $bulkEdit = false;
        return compact('bulkEdit' ,'itemPresence', 'seanceFormations', 'apprenants');

    }
    /**
     */
    public function create() {
        $viewData = $this->dataForCreateView();

        if (request()->ajax()) {
            return view('PkgAbsences::presence._fields', $viewData);
        }

        return view('PkgAbsences::presence.create', $viewData);
    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkEditForm(Request $request) {
        $this->authorizeAction('update');

        $presence_ids = $request->input('ids', []);

        if (!is_array($presence_ids) || count($presence_ids) === 0) {
            return response()->json(['html' => '<div class="alert alert-warning">Aucun élément sélectionné.</div>']);
        }

        // Même traitement de create 

        // ownedByUser
        if(Auth::user()->hasRole('formateur')){
           $this->viewState->set('scope_form.presence.seanceFormation.seancePlanning.emploiTemps.formateur.user_id'  , $this->sessionState->get('user_id'));
        }
        if(Auth::user()->hasRole('apprenant')){
           $this->viewState->set('scope_form.presence.apprenant_id'  , $this->sessionState->get('apprenant_id'));
        }
 
         $itemPresence = $this->presenceService->find($presence_ids[0]);
         
 
        $seanceFormations = $this->seanceFormationService->getAllForSelect($itemPresence->seanceFormation);
        $apprenants = $this->apprenantService->getAllForSelect($itemPresence->apprenant);

        $bulkEdit = true;

        //  Vider les valeurs : 
        $itemPresence = $this->presenceService->createInstance();
        
        if (request()->ajax()) {
            return view('PkgAbsences::presence._fields', compact('bulkEdit', 'presence_ids', 'itemPresence', 'seanceFormations', 'apprenants'));
        }
        return view('PkgAbsences::presence.bulk-edit', compact('bulkEdit', 'presence_ids', 'itemPresence', 'seanceFormations', 'apprenants'));
    }
    /**
     */
    public function store(PresenceRequest $request) {
        $validatedData = $request->validated();
        $presence = $this->presenceService->create($validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.addSuccess', [
                'entityToString' => $presence,
                'modelName' => __('PkgAbsences::presence.singular')]);
        
  
             return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $presence->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );

        }

        return redirect()->route('presences.edit', ['presence' => $presence->id])->with(
            'success',
            __('Core::msg.addSuccess', [
                'entityToString' => $presence,
                'modelName' => __('PkgAbsences::presence.singular')
            ])
        );
    }
    /**
     */
    protected function dataForShowView(string $id) {
        $this->viewState->setContextKey('presence.show_' . $id);

        $itemPresence = $this->presenceService->edit($id);
        $this->authorize('view', $itemPresence);


        $this->viewState->set('scope.presenceTacheAbsence.presence_id', $id);


        $presenceTacheAbsenceService =  new PresenceTacheAbsenceService();
        $presenceTacheAbsences_view_data = $presenceTacheAbsenceService->prepareDataForIndexView();
        extract($presenceTacheAbsences_view_data);

        return array_merge(compact('itemPresence'),$presenceTacheAbsence_compact_value);

    }
    /**
     */
    public function show(string $id) {
        $viewData = $this->dataForShowView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::presence._show', $viewData);
        }

        return view('PkgAbsences::presence.show', $viewData);

    }
    /**
     */
    protected function dataForEditView(string $id) {

        $this->viewState->setContextKey('presence.edit_' . $id);


        $itemPresence = $this->presenceService->edit($id);
        $this->authorize('edit', $itemPresence);


        $seanceFormations = $this->seanceFormationService->getAllForSelect($itemPresence->seanceFormation);
        $apprenants = $this->apprenantService->getAllForSelect($itemPresence->apprenant);


        $this->viewState->set('scope.presenceTacheAbsence.presence_id', $id);
        

        $presenceTacheAbsenceService =  new PresenceTacheAbsenceService();
        $presenceTacheAbsences_view_data = $presenceTacheAbsenceService->prepareDataForIndexView();
        extract($presenceTacheAbsences_view_data);

        $bulkEdit = false;

        $viewData = array_merge(compact('bulkEdit' , 'itemPresence','seanceFormations', 'apprenants'),$presenceTacheAbsence_compact_value);

        return $viewData;

    }
    /**
     */
    public function edit(string $id) {
        $viewData = $this->dataForEditView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::presence._edit', $viewData);
        }

        return view('PkgAbsences::presence.edit', $viewData);

    }
    /**
     */
    public function update(PresenceRequest $request, string $id) {
        // Vérifie si l'utilisateur peut mettre à jour l'objet 
        $presence = $this->presenceService->find($id);
        $this->authorize('update', $presence);

        $validatedData = $request->validated();
        $presence = $this->presenceService->update($id, $validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.updateSuccess', [
                'entityToString' => $presence,
                'modelName' =>  __('PkgAbsences::presence.singular')]);
            
            return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $presence->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );
        }

        return redirect()->route('presences.index')->with(
            'success',
            __('Core::msg.updateSuccess', [
                'entityToString' => $presence,
                'modelName' =>  __('PkgAbsences::presence.singular')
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
            'presence_ids'   => ['required', 'array', 'min:1'],
            'fields_modifiables'               => ['required', 'array', 'min:1']
        ]);

        $ids          = $request->input('presence_ids', []);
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
        $form         = new \Modules\PkgAbsences\App\Requests\PresenceRequest();
        $fullRules    = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        // 5) Autorisation & sanitation par rôles pour CHAQUE ID
        //    -> on intersecte les champs réellement autorisés (via sanitizePayloadByRoles)
        $allowedAcrossAll = $requestedFields;
        foreach ($ids as $id) {
            $model = $this->presenceService->find($id);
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
        $presence = $this->presenceService->find($id);
        $this->authorize('delete', $presence);

        $presence = $this->presenceService->destroy($id);

        if ($request->ajax()) {
            $message = __('Core::msg.deleteSuccess', [
                'entityToString' => $presence,
                'modelName' =>  __('PkgAbsences::presence.singular')]);
            

            return JsonResponseHelper::success(
                $message,
                $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
            );
        }

        return redirect()->route('presences.index')->with(
            'success',
            __('Core::msg.deleteSuccess', [
                'entityToString' => $presence,
                'modelName' =>  __('PkgAbsences::presence.singular')
                ])
        );


    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request) {
        $this->authorizeAction('destroy');
        $presence_ids = $request->input('ids', []);
        if (!is_array($presence_ids) || count($presence_ids) === 0) {
            return JsonResponseHelper::error("Aucun élément sélectionné.");
        }
        foreach ($presence_ids as $id) {
            $entity = $this->presenceService->find($id);
            // Vérifie si l'utilisateur peut mettre à jour l'objet 
            $presence = $this->presenceService->find($id);
            $this->authorize('delete', $presence);
            $this->presenceService->destroy($id);
        }
        return JsonResponseHelper::success(__('Core::msg.deleteSuccess', [
            'entityToString' => count($presence_ids) . ' éléments',
            'modelName' => __('PkgAbsences::presence.plural')
        ]));
    }

    public function export($format)
    {
        $presences_data = $this->presenceService->all();
        
        // Vérifier le format et exporter en conséquence
        if ($format === 'csv') {
            return Excel::download(new PresenceExport($presences_data,'csv'), 'presence_export.csv', \Maatwebsite\Excel\Excel::CSV, ['Content-Type' => 'text/csv']);
        } elseif ($format === 'xlsx') {
            return Excel::download(new PresenceExport($presences_data,'xlsx'), 'presence_export.xlsx', \Maatwebsite\Excel\Excel::XLSX);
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
            Excel::import(new PresenceImport, $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('presences.index')->withError('Invalid format or missing data.');
        }

        return redirect()->route('presences.index')->with(
            'success', __('Core::msg.importSuccess', [
            'modelNames' =>  __('PkgAbsences::presence.plural')
            ]));



    }

    // Il permet d'afficher les information en format JSON pour une utilisation avec Ajax
    public function getPresences()
    {
        $presences = $this->presenceService->all();
        return response()->json($presences);
    }

    /**
     * @DynamicPermissionIgnore
     * Retourne une tâche (Presence) par ID, en format JSON.
     */
    public function getPresence(Request $request, $id)
    {
        try {
            $presence = $this->presenceService->find($id);
            return response()->json($presence);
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
        $updatedPresence = $this->presenceService->dataCalcul($data);

        return response()->json(  array_merge(
                   ['success' => true,'entity' => $updatedPresence],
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
        $presenceRequest = new PresenceRequest();
        $fullRules = $presenceRequest->rules();
        $rules = collect($fullRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();

        // Ajout obligatoire de l'ID
        $rules['id'] = ['required', 'integer', 'exists:presences,id'];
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
        $itemPresence = Presence::findOrFail($id);


        $data = $this->service->buildFieldMeta($itemPresence, $field);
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
        $itemPresence = Presence::findOrFail($id);


        // Vérification ETag
        $ifMatch = $request->header('If-Match');
        $etag = $this->service->etag($itemPresence);
        if ($ifMatch && $ifMatch !== $etag) {
            return response()->json(['error' => 'conflict'], 409);
        }

        // Appliquer le patch
        $changes = $request->input('changes', []);
        $updated = $this->service->applyInlinePatch($itemPresence, $changes);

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