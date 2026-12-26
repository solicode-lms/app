<?php

namespace Modules\PkgApprentissage\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Core\Services\UserModelFilterService;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\App\Exports\RealisationModuleCanevasExport;
use Modules\PkgApprentissage\App\Exports\RealisationModuleExport;
use Modules\PkgApprentissage\Controllers\Base\BaseRealisationModuleController;
use Modules\PkgFormation\Models\Module;

/**
 * Contrôleur applicatif RealisationModule — scope apprenant et exports PV / Canevas V3 stateless.
 *
 * @gapp-version V3
 */
class RealisationModuleController extends BaseRealisationModuleController
{
    public function index(Request $request)
    {
        $scopedApprenantId = $this->realisationModuleService->resolveScopedApprenantId();
        if ($scopedApprenantId !== null) {
            $filters = is_array($request->query('filters')) ? $request->query('filters') : [];
            $filters['apprenant_id'] = $scopedApprenantId;
            $request->query->set('filters', $filters);
        }

        return parent::index($request);
    }

    public function show(string $id)
    {
        $scopedApprenantId = $this->realisationModuleService->resolveScopedApprenantId();
        if ($scopedApprenantId !== null) {
            $item = $this->realisationModuleService->find((int) $id);
            if ($item && (int) $item->apprenant_id !== $scopedApprenantId) {
                abort(403);
            }
        }

        return parent::show($id);
    }

    /**
     * Exporte un fichier canevas Excel (CEF, Nom, Prénom, CC1..3, EFM) pour le Module et le Groupe filtrés.
     *
     * @DynamicPermissionIgnore
     */
    public function exportCanevas(Request $request)
    {
        [$filters, $search] = $this->resolveExportFilters($request);

        $moduleId = $filters['module_id'] ?? null;
        $groupeId = $filters['Apprenant.groupes.id'] ?? $filters['Apprenant_groupes_id'] ?? null;

        if (empty($moduleId) || empty($groupeId)) {
            return redirect()->route('realisationModules.index')->with(
                'warning',
                "Veuillez choisir un Module et un Groupe dans les filtres de recherche avant d'exporter le canevas."
            );
        }

        $data = $this->realisationModuleService->exportQuery($filters, $search)->get();
        $data->load([
            'apprenant',
            'realisationCompetences.realisationMicroCompetences.realisationUas.uniteApprentissage',
        ]);

        $module = Module::find($moduleId);
        $groupe = Groupe::with('anneeFormation')->find($groupeId);

        $filename = trim(implode('-', array_filter([
            $groupe?->code ?? 'Groupe',
            $module?->code ?? 'Module',
        ])));
        $filename = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '_', $filename);

        return Excel::download(
            new RealisationModuleCanevasExport($data),
            $filename . '.xlsx',
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * Exporte le PV officiel du Module et du Groupe filtrés (CSV ou XLSX).
     */
    public function export(string $format)
    {
        $request = request();
        [$filters, $search] = $this->resolveExportFilters($request);

        $moduleId = $filters['module_id'] ?? null;
        $groupeId = $filters['Apprenant.groupes.id'] ?? $filters['Apprenant_groupes_id'] ?? null;

        if (empty($moduleId) || empty($groupeId)) {
            return redirect()->route('realisationModules.index')->with(
                'warning',
                "Veuillez choisir un Module et un Groupe dans les filtres de recherche avant d'exporter."
            );
        }

        $module = Module::find($moduleId);
        if ($module && !$module->isHaveUa) {
            return redirect()->route('realisationModules.index')->with(
                'warning',
                "L'export du PV est disponible uniquement pour les modules structurés en Unités d'Apprentissage (UA). Dans ce cas, le formateur peut l'extraire directement via l'affectation de projet du groupe, sous réserve que les notes d'évaluation aient été renseignées."
            );
        }

        $data = $this->realisationModuleService->exportQuery($filters, $search)->get();
        $groupe = Groupe::with('anneeFormation')->find($groupeId);

        $filename = trim(implode(' - ', array_filter([
            $module?->nom ?? 'Module',
            $groupe?->code ?? 'Groupe',
            $groupe?->anneeFormation?->reference ?? '',
        ])));
        $filename = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '_', $filename);

        if ($format === 'csv') {
            return Excel::download(
                new RealisationModuleExport($data, 'csv'),
                $filename . '.csv',
                \Maatwebsite\Excel\Excel::CSV,
                ['Content-Type' => 'text/csv']
            );
        }

        if ($format === 'xlsx') {
            $data->load([
                'realisationCompetences.realisationMicroCompetences.realisationUas.uniteApprentissage',
            ]);

            return Excel::download(
                new RealisationModuleExport($data, 'xlsx'),
                $filename . '.xlsx',
                \Maatwebsite\Excel\Excel::XLSX
            );
        }

        return response()->json(['error' => 'Format non supporté'], 400);
    }

    /**
     * Extrait les filtres stateless depuis la requête ou le dernier filtre épinglé en BDD.
     *
     * @return array{0: array<string, mixed>, 1: string}
     */
    private function resolveExportFilters(Request $request): array
    {
        $filters = is_array($request->query('filters')) ? $request->query('filters') : [];
        foreach (['module_id', 'Apprenant.groupes.id', 'Apprenant_groupes_id', 'Module.Filiere_id', 'apprenant_id', 'etat_realisation_module_id'] as $key) {
            if (!array_key_exists($key, $filters) && $request->query->has($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $search = trim((string) $request->query('search', ''));
        if (empty(array_filter($filters, fn ($v) => $v !== null && $v !== ''))) {
            $saved = app(UserModelFilterService::class)->getLastSavedFilter('realisationModule', 'realisationModule');
            if (is_array($saved) && !empty($saved)) {
                if ($search === '' && isset($saved['__search']) && is_string($saved['__search'])) {
                    $search = trim($saved['__search']);
                }
                unset($saved['__search']);
                $filters = array_merge($saved, $filters);
            }
        }

        $filters = array_filter($filters, fn ($v) => $v !== null && $v !== '');
        $scopedApprenantId = $this->realisationModuleService->resolveScopedApprenantId();
        if ($scopedApprenantId !== null) {
            $filters['apprenant_id'] = $scopedApprenantId;
        }

        return [$filters, $search];
    }
}
