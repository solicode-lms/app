<?php

namespace Modules\PkgApprenants\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgApprenants\App\Imports\ApprenantKonosyImport;
use Modules\PkgApprenants\Controllers\Base\BaseApprenantController;
use Modules\PkgApprenants\Services\ApprenantService;

class ApprenantController extends BaseApprenantController
{
    /**
     * Importe les apprenants depuis un fichier Excel/CSV exporté de Konosys
     * (crée ou met à jour ApprenantKonosy, Filiere, Groupe, Nationalite, NiveauxScolaire, User et Apprenant).
     *
     * @DynamicPermissionIgnore
     */
    public function importKonosys(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->can('import-apprenant') && !$user->hasRole('root'))) {
            abort(403, __('Action non autorisée.'));
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt'],
        ]);

        try {
            Excel::import(new ApprenantKonosyImport(), $request->file('file'));
        } catch (\Throwable $e) {
            $errorMsg = __('Erreur lors de l’importation Konosys : ') . $e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 422);
            }
            return redirect()->route('apprenants.index')->with('error', $errorMsg);
        }

        $successMsg = __('Importation Konosys terminée avec succès.');
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return redirect()->route('apprenants.index')->with('success', $successMsg);
    }

    /**
     * Personnalise le message si un apprenant existant (même matricule) est rattaché à un nouveau groupe.
     *
     * @param array<string, mixed> $validatedData
     */
    protected function handleStore(array $validatedData)
    {
        $owned = $this->resolveOwnedFormConfig();
        $payload = array_merge($this->prepareMutationPayload($validatedData), $owned['defaults']);
        $entity = $this->service->create($payload);

        $message = $entity->wasRecentlyCreated === false
            ? __('L’apprenant existant « :entity » a été rattaché aux nouveaux groupes sans perdre son historique.', [
                'entity' => (string) $entity,
            ])
            : __('Core::msg.addSuccess', [
                'entityToString' => $entity,
                'modelName' => __($this->singularTranslationKey),
            ]);

        return response()->json($this->appendJobToken([
            'success' => true,
            'reattached' => $entity->wasRecentlyCreated === false,
            'message' => $message,
            'item' => $this->serializeItem($entity),
        ]), 201);
    }

    /**
     * Retourne les apprenants existants (hors année active) pouvant être réinscrits.
     *
     * @DynamicPermissionIgnore
     */
    public function reinscriptionCandidates(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || (!$user->can('create-apprenant') && !$user->can('edit-apprenant') && !$user->hasRole('root'))) {
            abort(403, __('Action non autorisée.'));
        }

        /** @var ApprenantService $service */
        $service = $this->service;
        $search = (string) $request->query('q', '');
        $groupeId = $request->filled('groupe_id') ? (int) $request->query('groupe_id') : null;

        $candidates = $service->getReinscriptionCandidates($search, $groupeId);
        $activeAnnee = app(ActiveAnneeFormationService::class)->getActiveAnneeFormation($user);

        $items = $candidates->map(function ($apprenant): array {
            $groupesLabel = $apprenant->groupes
                ->map(function ($groupe): string {
                    $yearLabel = $groupe->anneeFormation?->reference ?: $groupe->anneeFormation?->titre;
                    return $yearLabel ? "{$groupe->code} ({$yearLabel})" : (string) $groupe->code;
                })
                ->filter()
                ->implode(', ');

            return [
                'id' => (int) $apprenant->id,
                'matricule' => (string) ($apprenant->matricule ?? ''),
                'nom' => (string) ($apprenant->nom ?? ''),
                'prenom' => (string) ($apprenant->prenom ?? ''),
                'actif' => (bool) $apprenant->actif,
                'groupes_label' => $groupesLabel !== '' ? $groupesLabel : '—',
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'active_annee' => $activeAnnee ? ($activeAnnee->reference ?: $activeAnnee->titre) : null,
            'candidats' => $items,
        ]);
    }

    /**
     * Inscrit (rattache) une sélection d'apprenants existants dans un groupe de l'année active.
     *
     * @DynamicPermissionIgnore
     */
    public function reinscrireExistants(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || (!$user->can('create-apprenant') && !$user->can('edit-apprenant') && !$user->hasRole('root'))) {
            abort(403, __('Action non autorisée.'));
        }

        $validated = $request->validate([
            'groupe_id' => ['required', 'integer', 'exists:groupes,id'],
            'apprenant_ids' => ['required', 'array', 'min:1'],
            'apprenant_ids.*' => ['required', 'integer', 'exists:apprenants,id'],
            'reactiver' => ['nullable', 'boolean'],
        ]);

        /** @var ApprenantService $service */
        $service = $this->service;

        try {
            $count = $service->reinscrireExistants(
                (int) $validated['groupe_id'],
                $validated['apprenant_ids'],
                (bool) ($validated['reactiver'] ?? true)
            );
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'count' => $count,
            'message' => __(':count apprenant(s) réinscrit(s) avec succès.', ['count' => $count]),
        ]);
    }
}
