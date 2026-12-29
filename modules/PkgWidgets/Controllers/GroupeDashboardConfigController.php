<?php

namespace Modules\PkgWidgets\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Services\GroupeDashboardConfigService;

/**
 * Page dédiée de paramétrage du Tableau de bord Apprenant par Groupe (Formateur / Admin).
 */
class GroupeDashboardConfigController extends Controller
{
    public function __construct(
        private readonly GroupeDashboardConfigService $configService,
    ) {
    }

    /**
     * Affiche l'interface dédiée de paramétrage (Projet Actif + Widgets Actifs / Obligatoires).
     *
     * @DynamicPermissionIgnore
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->configService->canManageDashboardConfig($user)) {
            abort(403, __("Vous n'êtes pas autorisé à paramétrer le tableau de bord des apprenants."));
        }

        $groupes = $this->configService->getAllowedFormateurGroupes($user);
        $requestedGroupeId = $request->filled('groupe_id') ? (int) $request->query('groupe_id') : null;
        $selectedGroupe = null;

        if ($requestedGroupeId !== null) {
            $selectedGroupe = $groupes->firstWhere('id', $requestedGroupeId);
            if (!$selectedGroupe) {
                abort(403, __("Vous n'êtes pas autorisé à configurer ce groupe."));
            }
        } else {
            $selectedGroupe = $groupes->first();
        }

        $summary = $selectedGroupe
            ? $this->configService->getControlSummaryForGroupe((int) $selectedGroupe->id)
            : null;

        $sections = collect($summary['widgets'] ?? [])
            ->map(static fn (array $w): array => [
                'value' => $w['section_value'],
                'label' => $w['section_label'],
            ])
            ->unique('value')
            ->values()
            ->all();

        if (empty($sections)) {
            $sections = collect(WidgetSectionEnum::cases())
                ->map(static fn (WidgetSectionEnum $c): array => [
                    'value' => $c->value,
                    'label' => $c->label(),
                ])
                ->all();
        }

        return view('PkgWidgets::groupeDashboardConfig.index', [
            'groupes' => $groupes,
            'selectedGroupe' => $selectedGroupe,
            'summary' => $summary,
            'sections' => $sections,
            'tablesReady' => $this->configService->tablesExist(),
        ]);
    }

    /**
     * Enregistre le Projet Actif par défaut d'un groupe (appelé par le widget et la page dédiée).
     *
     * @DynamicPermissionIgnore
     */
    public function saveProjetActif(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->configService->canManageDashboardConfig($user)) {
            return response()->json(['success' => false, 'message' => __("Accès non autorisé.")], 403);
        }

        $validated = $request->validate([
            'groupe_id' => 'required|integer|exists:groupes,id',
            'projet_id' => 'nullable|integer|exists:projets,id',
        ]);

        $rawProjetId = $request->input('projet_id');
        $projetId = ($rawProjetId === null || $rawProjetId === '' || $rawProjetId === '0')
            ? null
            : (int) $validated['projet_id'];

        try {
            $config = $this->configService->setActiveProjet($user, (int) $validated['groupe_id'], $projetId);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: __('Validation invalide.'),
                'errors' => $e->errors(),
            ], 422);
        }

        $summary = $this->configService->getControlSummaryForGroupe((int) $config->groupe_id);

        return response()->json([
            'success' => true,
            'message' => $projetId !== null
                ? __('Projet actif enregistré : :titre.', ['titre' => $summary['projet_actif_titre'] ?? ''])
                : __('Projet actif retiré (vision globale par défaut).'),
            'summary' => $summary,
        ]);
    }

    /**
     * Active ou coupe le son des notifications pour tous les apprenants d'un groupe.
     *
     * @DynamicPermissionIgnore
     */
    public function saveNotificationSound(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->configService->canManageDashboardConfig($user)) {
            return response()->json(['success' => false, 'message' => __("Accès non autorisé.")], 403);
        }

        $validated = $request->validate([
            'groupe_id' => 'required|integer|exists:groupes,id',
            'is_notifications_sound_muted' => 'required|boolean',
        ]);

        if (!$this->configService->hasNotificationSoundColumns()) {
            return response()->json([
                'success' => false,
                'message' => __("Les colonnes de gestion sonore ne sont pas encore migrées. Exécutez php artisan migrate."),
            ], 422);
        }

        try {
            $config = $this->configService->setNotificationSoundMuted(
                $user,
                (int) $validated['groupe_id'],
                (bool) $validated['is_notifications_sound_muted']
            );
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }

        $summary = $this->configService->getControlSummaryForGroupe((int) $config->groupe_id);
        $muted = (bool) ($summary['is_notifications_sound_muted'] ?? false);

        return response()->json([
            'success' => true,
            'message' => $muted
                ? __('Son des notifications coupé pour tout le groupe :code.', ['code' => $summary['groupe_code'] ?? ''])
                : __('Son des notifications réactivé pour le groupe :code.', ['code' => $summary['groupe_code'] ?? '']),
            'summary' => $summary,
        ]);
    }

    /**
     * Enregistre les drapeaux `is_active` / `is_obligatoire` d'un widget apprenant pour un groupe.
     *
     * @DynamicPermissionIgnore
     */
    public function saveWidgetRule(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->configService->canManageDashboardConfig($user)) {
            return response()->json(['success' => false, 'message' => __("Accès non autorisé.")], 403);
        }

        $validated = $request->validate([
            'groupe_id' => 'required|integer|exists:groupes,id',
            'widget_id' => 'required|integer|exists:widgets,id',
            'is_active' => 'nullable|boolean',
            'is_obligatoire' => 'nullable|boolean',
        ]);

        $flags = [];
        if ($request->has('is_active')) {
            $flags['is_active'] = (bool) $validated['is_active'];
        }
        if ($request->has('is_obligatoire')) {
            $flags['is_obligatoire'] = (bool) $validated['is_obligatoire'];
        }

        try {
            $rule = $this->configService->setWidgetRule(
                $user,
                (int) $validated['groupe_id'],
                (int) $validated['widget_id'],
                $flags
            );
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: __('Validation invalide.'),
                'errors' => $e->errors(),
            ], 422);
        }

        $summary = $this->configService->getControlSummaryForGroupe((int) $rule->groupe_id);

        return response()->json([
            'success' => true,
            'message' => __('Règle du widget enregistrée.'),
            'rule' => [
                'widget_id' => (int) $rule->widget_id,
                'is_active' => (bool) $rule->is_active,
                'is_obligatoire' => (bool) $rule->is_obligatoire,
            ],
            'summary' => $summary,
        ]);
    }
}
