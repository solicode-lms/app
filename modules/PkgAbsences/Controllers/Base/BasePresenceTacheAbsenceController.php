<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgAbsences\Controllers\Base;
use Modules\PkgAbsences\Services\PresenceTacheAbsenceService;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\AdminController;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAbsences\App\Requests\PresenceTacheAbsenceRequest;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\App\Jobs\BulkEditJob;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgAbsences\App\Exports\PresenceTacheAbsenceExport;
use Modules\PkgAbsences\App\Imports\PresenceTacheAbsenceImport;
use Modules\Core\Services\ContextState;

class BasePresenceTacheAbsenceController extends AdminController
{
    protected $presenceTacheAbsenceService;
    protected $etatRealisationTacheService;
    protected $presenceService;
    protected $realisationTacheService;

    public function __construct(PresenceTacheAbsenceService $presenceTacheAbsenceService, EtatRealisationTacheService $etatRealisationTacheService, PresenceService $presenceService, RealisationTacheService $realisationTacheService) {
        parent::__construct();
        $this->service  =  $presenceTacheAbsenceService;
        $this->presenceTacheAbsenceService = $presenceTacheAbsenceService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     */
    public function index(Request $request) {
             
        $this->viewState->setContextKeyIfEmpty('presenceTacheAbsence.index');
        
        // userHasSentFilter doit être évalué après l'initialisation de contexteKey,
        // mais avant l'application des filtres système.
        $userHasSentFilter = $this->viewState->getFilterVariables('presenceTacheAbsence');
        $this->service->userHasSentFilter = (count($userHasSentFilter) != 0);





         // Extraire les paramètres de recherche, pagination, filtres
        $presenceTacheAbsences_params = array_merge(
            $request->only(['page']),
            ['search' => $request->get(
                'presenceTacheAbsences_search',
                $this->viewState->get("filter.presenceTacheAbsence.presenceTacheAbsences_search")
            )],
            $request->except(['presenceTacheAbsences_search', 'page'])
        );

        // prepareDataForIndexView
        $tcView = $this->presenceTacheAbsenceService->prepareDataForIndexView($presenceTacheAbsences_params);
        extract($tcView); // Toutes les variables sont injectées automatiquement
        
        // Retourner la vue ou les données pour une requête AJAX
        if ($request->ajax()) {
            if($request['showIndex']){
                return view('PkgAbsences::presenceTacheAbsence._index', $presenceTacheAbsence_compact_value)->render();
            }else{
                return view($presenceTacheAbsence_partialViewName, $presenceTacheAbsence_compact_value)->render();
            }
        }

        return view('PkgAbsences::presenceTacheAbsence.index', $presenceTacheAbsence_compact_value);
    }
    /**
     */
    protected function dataForCreateView() {

        // scopeDataByRole
        $itemPresenceTacheAbsence = $this->presenceTacheAbsenceService->createInstance();


        $presences = $this->presenceService->all();
        $realisationTaches = $this->realisationTacheService->all();
        $ancienEtatRealisationTaches = $this->etatRealisationTacheService->all();

        $bulkEdit = false;
        return compact('bulkEdit' ,'itemPresenceTacheAbsence', 'presences', 'realisationTaches', 'ancienEtatRealisationTaches');

    }
    /**
     */
    public function create() {
        $viewData = $this->dataForCreateView();

        if (request()->ajax()) {
            return view('PkgAbsences::presenceTacheAbsence._fields', $viewData);
        }

        return view('PkgAbsences::presenceTacheAbsence.create', $viewData);
    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkEditForm(Request $request) {
        $this->authorizeAction('update');

        $presenceTacheAbsence_ids = $request->input('ids', []);

        if (!is_array($presenceTacheAbsence_ids) || count($presenceTacheAbsence_ids) === 0) {
            return response()->json(['html' => '<div class="alert alert-warning">Aucun élément sélectionné.</div>']);
        }

        // Même traitement de create 

 
         $itemPresenceTacheAbsence = $this->presenceTacheAbsenceService->find($presenceTacheAbsence_ids[0]);
         
 
        $presences = $this->presenceService->getAllForSelect($itemPresenceTacheAbsence->presence);
        $realisationTaches = $this->realisationTacheService->getAllForSelect($itemPresenceTacheAbsence->realisationTache);
        $ancienEtatRealisationTaches = $this->etatRealisationTacheService->getAllForSelect($itemPresenceTacheAbsence->ancienEtatRealisationTache);

        $bulkEdit = true;

        //  Vider les valeurs : 
        $itemPresenceTacheAbsence = $this->presenceTacheAbsenceService->createInstance();
        
        if (request()->ajax()) {
            return view('PkgAbsences::presenceTacheAbsence._fields', compact('bulkEdit', 'presenceTacheAbsence_ids', 'itemPresenceTacheAbsence', 'presences', 'realisationTaches', 'ancienEtatRealisationTaches'));
        }
        return view('PkgAbsences::presenceTacheAbsence.bulk-edit', compact('bulkEdit', 'presenceTacheAbsence_ids', 'itemPresenceTacheAbsence', 'presences', 'realisationTaches', 'ancienEtatRealisationTaches'));
    }
    /**
     */
    public function store(PresenceTacheAbsenceRequest $request) {
        $validatedData = $request->validated();
        $presenceTacheAbsence = $this->presenceTacheAbsenceService->create($validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.addSuccess', [
                'entityToString' => $presenceTacheAbsence,
                'modelName' => __('PkgAbsences::presenceTacheAbsence.singular')]);
        
  
             return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $presenceTacheAbsence->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );

        }

        return redirect()->route('presenceTacheAbsences.index')->with(
            'success',
            __('Core::msg.addSuccess', [
                'entityToString' => $presenceTacheAbsence,
                'modelName' => __('PkgAbsences::presenceTacheAbsence.singular')
            ])
        );
    }
    /**
     */
    protected function dataForShowView(string $id) {
        $this->viewState->setContextKey('presenceTacheAbsence.show_' . $id);

        $itemPresenceTacheAbsence = $this->presenceTacheAbsenceService->edit($id);


        return array_merge(compact('itemPresenceTacheAbsence'),);

    }
    /**
     */
    public function show(string $id) {
        $viewData = $this->dataForShowView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::presenceTacheAbsence._show', $viewData);
        }

        return view('PkgAbsences::presenceTacheAbsence.show', $viewData);

    }
    /**
     */
    protected function dataForEditView(string $id) {

        $this->viewState->setContextKey('presenceTacheAbsence.edit_' . $id);


        $itemPresenceTacheAbsence = $this->presenceTacheAbsenceService->edit($id);


        $presences = $this->presenceService->getAllForSelect($itemPresenceTacheAbsence->presence);
        $realisationTaches = $this->realisationTacheService->getAllForSelect($itemPresenceTacheAbsence->realisationTache);
        $ancienEtatRealisationTaches = $this->etatRealisationTacheService->getAllForSelect($itemPresenceTacheAbsence->ancienEtatRealisationTache);


        $bulkEdit = false;

        $viewData = array_merge(compact('bulkEdit' , 'itemPresenceTacheAbsence','presences', 'realisationTaches', 'ancienEtatRealisationTaches'),);

        return $viewData;

    }
    /**
     */
    public function edit(string $id) {
        $viewData = $this->dataForEditView($id);

        if (request()->ajax()) {
            return view('PkgAbsences::presenceTacheAbsence._fields', $viewData);
        }

        return view('PkgAbsences::presenceTacheAbsence.edit', $viewData);

    }
    /**
     */
    public function update(PresenceTacheAbsenceRequest $request, string $id) {

        $validatedData = $request->validated();
        $presenceTacheAbsence = $this->presenceTacheAbsenceService->update($id, $validatedData);

        if ($request->ajax()) {
             $message = __('Core::msg.updateSuccess', [
                'entityToString' => $presenceTacheAbsence,
                'modelName' =>  __('PkgAbsences::presenceTacheAbsence.singular')]);
            
            return JsonResponseHelper::success(
             $message,
                array_merge(
                    ['entity_id' => $presenceTacheAbsence->id],
                    $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
                )
            );
        }

        return redirect()->route('presenceTacheAbsences.index')->with(
            'success',
            __('Core::msg.updateSuccess', [
                'entityToString' => $presenceTacheAbsence,
                'modelName' =>  __('PkgAbsences::presenceTacheAbsence.singular')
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
            'presenceTacheAbsence_ids'   => ['required', 'array', 'min:1'],
            'fields_modifiables'               => ['required', 'array', 'min:1']
        ]);

        $ids          = $request->input('presenceTacheAbsence_ids', []);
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
        $form         = new \Modules\PkgAbsences\App\Requests\PresenceTacheAbsenceRequest();
        $fullRules    = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        // 5) Autorisation & sanitation par rôles pour CHAQUE ID
        //    -> on intersecte les champs réellement autorisés (via sanitizePayloadByRoles)
        $allowedAcrossAll = $requestedFields;
        foreach ($ids as $id) {
            $model = $this->presenceTacheAbsenceService->find($id);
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

        $presenceTacheAbsence = $this->presenceTacheAbsenceService->destroy($id);

        if ($request->ajax()) {
            $message = __('Core::msg.deleteSuccess', [
                'entityToString' => $presenceTacheAbsence,
                'modelName' =>  __('PkgAbsences::presenceTacheAbsence.singular')]);
            

            return JsonResponseHelper::success(
                $message,
                $this->service->getCrudJobToken() ? ['traitement_token' => $this->service->getCrudJobToken()] : []
            );
        }

        return redirect()->route('presenceTacheAbsences.index')->with(
            'success',
            __('Core::msg.deleteSuccess', [
                'entityToString' => $presenceTacheAbsence,
                'modelName' =>  __('PkgAbsences::presenceTacheAbsence.singular')
                ])
        );


    }
    /**
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request) {
        $this->authorizeAction('destroy');
        $presenceTacheAbsence_ids = $request->input('ids', []);
        if (!is_array($presenceTacheAbsence_ids) || count($presenceTacheAbsence_ids) === 0) {
            return JsonResponseHelper::error("Aucun élément sélectionné.");
        }
        foreach ($presenceTacheAbsence_ids as $id) {
            $entity = $this->presenceTacheAbsenceService->find($id);
            $this->presenceTacheAbsenceService->destroy($id);
        }
        return JsonResponseHelper::success(__('Core::msg.deleteSuccess', [
            'entityToString' => count($presenceTacheAbsence_ids) . ' éléments',
            'modelName' => __('PkgAbsences::presenceTacheAbsence.plural')
        ]));
    }

    public function export($format)
    {
        $presenceTacheAbsences_data = $this->presenceTacheAbsenceService->all();
        
        // Vérifier le format et exporter en conséquence
        if ($format === 'csv') {
            return Excel::download(new PresenceTacheAbsenceExport($presenceTacheAbsences_data,'csv'), 'presenceTacheAbsence_export.csv', \Maatwebsite\Excel\Excel::CSV, ['Content-Type' => 'text/csv']);
        } elseif ($format === 'xlsx') {
            return Excel::download(new PresenceTacheAbsenceExport($presenceTacheAbsences_data,'xlsx'), 'presenceTacheAbsence_export.xlsx', \Maatwebsite\Excel\Excel::XLSX);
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
            Excel::import(new PresenceTacheAbsenceImport, $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('presenceTacheAbsences.index')->withError('Invalid format or missing data.');
        }

        return redirect()->route('presenceTacheAbsences.index')->with(
            'success', __('Core::msg.importSuccess', [
            'modelNames' =>  __('PkgAbsences::presenceTacheAbsence.plural')
            ]));



    }

    // Il permet d'afficher les information en format JSON pour une utilisation avec Ajax
    public function getPresenceTacheAbsences()
    {
        $presenceTacheAbsences = $this->presenceTacheAbsenceService->all();
        return response()->json($presenceTacheAbsences);
    }

    /**
     * @DynamicPermissionIgnore
     * Retourne une tâche (PresenceTacheAbsence) par ID, en format JSON.
     */
    public function getPresenceTacheAbsence(Request $request, $id)
    {
        try {
            $presenceTacheAbsence = $this->presenceTacheAbsenceService->find($id);
            return response()->json($presenceTacheAbsence);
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
        $updatedPresenceTacheAbsence = $this->presenceTacheAbsenceService->dataCalcul($data);

        return response()->json(  array_merge(
                   ['success' => true,'entity' => $updatedPresenceTacheAbsence],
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
        $presenceTacheAbsenceRequest = new PresenceTacheAbsenceRequest();
        $fullRules = $presenceTacheAbsenceRequest->rules();
        $rules = collect($fullRules)
            ->only(array_intersect(array_keys($request->all()), $updatableFields))
            ->toArray();

        // Ajout obligatoire de l'ID
        $rules['id'] = ['required', 'integer', 'exists:presence_tache_absences,id'];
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
        $itemPresenceTacheAbsence = PresenceTacheAbsence::findOrFail($id);


        $data = $this->service->buildFieldMeta($itemPresenceTacheAbsence, $field);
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
        $itemPresenceTacheAbsence = PresenceTacheAbsence::findOrFail($id);


        // Vérification ETag
        $ifMatch = $request->header('If-Match');
        $etag = $this->service->etag($itemPresenceTacheAbsence);
        if ($ifMatch && $ifMatch !== $etag) {
            return response()->json(['error' => 'conflict'], 409);
        }

        // Appliquer le patch
        $changes = $request->input('changes', []);
        $updated = $this->service->applyInlinePatch($itemPresenceTacheAbsence, $changes);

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