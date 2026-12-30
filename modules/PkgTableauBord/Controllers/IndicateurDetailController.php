<?php

namespace Modules\PkgTableauBord\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\Services\RealisationMicroCompetenceService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgSessions\Services\AlignementUaService;
use Modules\PkgTableauBord\Services\LogActiviteFormateurService;
use Modules\PkgTableauBord\Services\SuiviAccompagnementService;
use Modules\PkgTableauBord\Services\TableauBordService;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\ChargeLogistiqueRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\CouvertureCompetencesRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\FileAttenteRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\GatingRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\InterventionRemediationRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\PlanificationUaRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\RevisionRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\TrvsRechercheWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\SuiviTaches\RemediationBlocageWidget;

class IndicateurDetailController extends Admin3Controller
{
    /** @var array<string, class-string<\Modules\PkgWidgets\Widgets\AbstractWidget>> */
    private const INDICATEUR_WIDGET_MAP = [
        'amorcage' => AmorcageRechercheWidget::class,
        'gating' => GatingRechercheWidget::class,
        'revision' => RevisionRechercheWidget::class,
        'charge_logistique' => ChargeLogistiqueRechercheWidget::class,
        'file_attente' => FileAttenteRechercheWidget::class,
        'intervention' => InterventionRemediationRechercheWidget::class,
        'trvs' => TrvsRechercheWidget::class,
        'couverture' => CouvertureCompetencesRechercheWidget::class,
        'planification_ua' => PlanificationUaRechercheWidget::class,
    ];

    protected TableauBordService $tableauBordService;

    public function __construct(TableauBordService $tableauBordService)
    {
        parent::__construct();
        $this->tableauBordService = $tableauBordService;
    }

    /**
     * Résout le contexte de filtrage commun, le mode anonymisé (`chercheur`) et la route de retour.
     *
     * @return array<string, mixed>
     */
    protected function resolveFilterContext(Request $request, ?string $indicateurKey = null): array
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Accès refusé. Veuillez vous connecter.');
        }

        if ($indicateurKey !== null) {
            $widgetClass = self::INDICATEUR_WIDGET_MAP[$indicateurKey] ?? null;
            $allowFormateurIntervention = $indicateurKey === 'intervention'
                && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
                && app(RemediationBlocageWidget::class)->canAccessDetail($user);

            if (!$allowFormateurIntervention && (!$widgetClass || !app($widgetClass)->canAccessDetail($user))) {
                abort(403, "Accès refusé. L'analyse détaillée de cet indicateur n'est pas activée pour votre profil.");
            }
        }

        $isAdminOrRoot = $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        $isRoot = $user->hasRole('root');
        $isChercheur = $user->hasRole(Role::CHERCHEUR_ROLE);
        $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        $canToggleAnonymization = $isChercheur && !$isAdminOrRoot && !$isFormateur;
        $isAnonymized = $canToggleAnonymization ? WidgetFilterContext::isAnonymizedForUser($user) : false;
        $canPerformActions = ($isRoot || ($user->can('edit-realisationTache') && $user->can('edit-tacheAffectation'))) && !$isAnonymized;

        $selectedFormateurId = $request->filled('formateur_id') ? (int) $request->get('formateur_id') : null;
        $selectedFiliereId = $request->filled('filiere_id') ? (int) $request->get('filiere_id') : null;
        $selectedGroupeId = $request->filled('groupe_id') ? (int) $request->get('groupe_id') : null;
        $selectedProjetId = $request->filled('projet_id')
            ? (int) $request->get('projet_id')
            : ($request->filled('session_formation_id') ? (int) $request->get('session_formation_id') : null);
        $filterType = $request->get('type_projet', $request->get('filter_type', 'sessions'));

        if ($isFormateur && !$isAdminOrRoot && !$isChercheur) {
            $formateur = Formateur::where('user_id', $user->id)->first();
            if ($formateur) {
                $selectedFormateurId = $formateur->id;
            }
        }

        if ($isAnonymized) {
            $selectedFormateurId = null;
        }

        $formateurs = $isAnonymized ? collect() : Formateur::orderBy('nom')->get();
        $filieres = Filiere::orderBy('nom')->get();

        $groupesQuery = Groupe::query();
        if ($selectedFiliereId) {
            $groupesQuery->where('filiere_id', $selectedFiliereId);
        }
        if ($selectedFormateurId) {
            $groupesQuery->whereHas('formateurs', fn ($q) => $q->where('formateurs.id', $selectedFormateurId));
        }
        $groupes = $groupesQuery->orderBy('nom')->get();

        if ($selectedGroupeId && !$groupes->contains('id', $selectedGroupeId)) {
            $selectedGroupeId = null;
        }

        $projetsQuery = Projet::query()
            ->with(['formateur', 'filiere'])
            ->whereHas('affectationProjets')
            ->orderBy('titre');

        if ($filterType === 'sessions') {
            $projetsQuery->sessionsFormation();
        }
        if ($selectedFiliereId) {
            $projetsQuery->where(function ($q) use ($selectedFiliereId) {
                $q->where('filiere_id', $selectedFiliereId)
                    ->orWhereHas('affectationProjets.groupe', fn ($sub) => $sub->where('filiere_id', $selectedFiliereId));
            });
        }
        if ($selectedFormateurId) {
            $projetsQuery->where('formateur_id', $selectedFormateurId);
        }
        if ($selectedGroupeId) {
            $projetsQuery->whereHas('affectationProjets', fn ($q) => $q->where('groupe_id', $selectedGroupeId));
        }
        $projets = $projetsQuery->get();

        $projetActif = $selectedProjetId
            ? ($projets->firstWhere('id', $selectedProjetId) ?? Projet::with(['formateur', 'filiere'])->find($selectedProjetId))
            : null;

        $isVisionGlobale = empty($selectedFormateurId) && empty($selectedFiliereId) && empty($selectedGroupeId) && empty($selectedProjetId);

        if ($selectedGroupeId) {
            $targetGroupeIds = [$selectedGroupeId];
        } elseif ($selectedFiliereId || $selectedFormateurId) {
            $targetGroupeIds = $groupes->pluck('id')->toArray();
            if (empty($targetGroupeIds)) {
                $targetGroupeIds = [-1];
            }
        } else {
            $targetGroupeIds = [];
        }

        $from = (string) $request->get('from', '');
        $dashboardRoute = 'dashboard.index';
        $dashboardUrl = route($dashboardRoute, array_filter([
            'filiere_id' => $selectedFiliereId,
            'groupe_id' => $selectedGroupeId,
            'projet_id' => $selectedProjetId,
        ], static fn ($v) => $v !== null));

        return [
            'user' => $user,
            'from' => $from,
            'isAnonymized' => $isAnonymized,
            'canToggleAnonymization' => $canToggleAnonymization,
            'canPerformActions' => $canPerformActions,
            'dashboardRoute' => $dashboardRoute,
            'dashboardUrl' => $dashboardUrl,
            'isVisionGlobale' => $isVisionGlobale,
            'formateurs' => $formateurs,
            'selectedFormateurId' => $selectedFormateurId,
            'filieres' => $filieres,
            'selectedFiliereId' => $selectedFiliereId,
            'groupes' => $groupes,
            'selectedGroupeId' => $selectedGroupeId,
            'projets' => $projets,
            'selectedProjetId' => $selectedProjetId,
            'projetActif' => $projetActif,
            'filterType' => $filterType,
            'targetGroupeIds' => $targetGroupeIds,
            'targetProjetId' => $projetActif?->id,
        ];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array<string, mixed>
     */
    protected function buildServiceFilters(array $ctx, array $extra = []): array
    {
        return array_merge([
            'groupe_ids' => $ctx['targetGroupeIds'],
            'groupe_id' => $ctx['selectedGroupeId'],
            'projet_id' => $ctx['targetProjetId'],
            'filiere_id' => $ctx['selectedFiliereId'],
            'formateur_id' => $ctx['selectedFormateurId'],
            'selected_groupe_id' => $ctx['selectedGroupeId'],
            'filter_type' => $ctx['filterType'],
        ], $extra);
    }

    /**
     * @param array<string, mixed> $ctx
     * @param array<string, mixed> $detail
     * @return array<string, mixed>
     */
    protected function buildViewPayload(array $ctx, string $codeIndicateur, array $detail): array
    {
        return [
            'user' => $ctx['user'],
            'from' => $ctx['from'],
            'isAnonymized' => $ctx['isAnonymized'],
            'canToggleAnonymization' => $ctx['canToggleAnonymization'] ?? false,
            'canPerformActions' => $ctx['canPerformActions'] ?? false,
            'dashboardRoute' => $ctx['dashboardRoute'],
            'dashboardUrl' => $ctx['dashboardUrl'],
            'isVisionGlobale' => $ctx['isVisionGlobale'],
            'formateurs' => $ctx['formateurs'],
            'selectedFormateurId' => $ctx['selectedFormateurId'],
            'filieres' => $ctx['filieres'],
            'selectedFiliereId' => $ctx['selectedFiliereId'],
            'groupes' => $ctx['groupes'],
            'selectedGroupeId' => $ctx['selectedGroupeId'],
            'projets' => $ctx['projets'],
            'selectedProjetId' => $ctx['selectedProjetId'],
            'projetActif' => $ctx['projetActif'],
            'filterType' => $ctx['filterType'],
            'codeIndicateur' => $codeIndicateur,
            'detail' => $detail,
        ];
    }

    protected function denyMutationForReadOnlyChercheur(): void
    {
        $user = Auth::user();
        if (
            !$user
            || (!$user->hasRole('root') && (!$user->can('edit-realisationTache') || !$user->can('edit-tacheAffectation')))
        ) {
            abort(403, 'Accès refusé. Votre profil est en lecture seule sur cette action.');
        }
    }

    /** @DynamicPermissionIgnore */
    public function amorcage(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'amorcage');
        $detail = app(RealisationProjetService::class)->getWidgetAmorcageDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.amorcage', $this->buildViewPayload($ctx, 'IND-100', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function gating(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'gating');
        $detail = app(RealisationProjetService::class)->getWidgetGatingDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.gating', $this->buildViewPayload($ctx, 'IND-101', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function revisions(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'revision');
        $detail = app(RealisationTacheService::class)->getWidgetRevisionDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.revisions', $this->buildViewPayload($ctx, 'IND-102', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function chargeLogistique(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'charge_logistique');
        $detail = app(LogActiviteFormateurService::class)->getWidgetChargeLogistiqueDetail(
            $this->buildServiceFilters($ctx, ['semaine' => $request->get('semaine')]),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.charge-logistique', $this->buildViewPayload($ctx, 'IND-103', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function fileAttente(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'file_attente');
        $detail = app(RealisationTacheService::class)->getWidgetFileAttenteDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.file-attente', $this->buildViewPayload($ctx, 'IND-104', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function appelerApprenant(Request $request, int $id)
    {
        $this->denyMutationForReadOnlyChercheur();
        $result = $this->tableauBordService->demarrerLiveCodingSolo($id);

        return $request->wantsJson() ? response()->json($result) : back()->with('success', $result['message']);
    }

    /** @DynamicPermissionIgnore */
    public function lancerSessionMutualisee(Request $request)
    {
        $this->denyMutationForReadOnlyChercheur();
        $ids = $request->input('tache_ids', []);
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_filter(array_map('intval', (array) $ids));
        $result = $this->tableauBordService->demarrerLiveCodingGroupe($ids);

        return $request->wantsJson()
            ? response()->json($result)
            : back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /** @DynamicPermissionIgnore */
    public function terminerLiveCoding(Request $request, int $id)
    {
        $this->denyMutationForReadOnlyChercheur();
        $decision = $request->input('decision', 'APPROVED');
        $note = $request->filled('note') ? (float) $request->input('note') : null;
        $remarques = $request->input('remarques');
        $result = $this->tableauBordService->terminerLiveCoding($id, $decision, $note, $remarques);

        return $request->wantsJson()
            ? response()->json($result)
            : back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /** @DynamicPermissionIgnore */
    public function intervention(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'intervention');
        $detail = app(SuiviAccompagnementService::class)->getWidgetInterventionDetail(
            $this->buildServiceFilters($ctx, ['affectation_id' => $request->get('affectation_id')]),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.intervention', $this->buildViewPayload($ctx, 'IND-105', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function enregistrerRemediation(Request $request)
    {
        $this->denyMutationForReadOnlyChercheur();
        $request->validate([
            'realisation_tache_id' => 'required|integer',
            'type_remediation' => 'required|string',
            'diagnostic' => 'nullable|string',
        ]);

        $user = Auth::user();
        $formateur = Formateur::where('user_id', $user?->id)->first();
        $formateurId = $formateur ? $formateur->id : (Formateur::first()?->id ?? 1);

        $remediation = $this->tableauBordService->enregistrerRemediation(
            (int) $request->input('realisation_tache_id'),
            $formateurId,
            (string) $request->input('type_remediation'),
            $request->input('diagnostic')
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $remediation !== null,
                'message' => "Intervention d'étayage enregistrée avec succès.",
                'remediation' => $remediation,
            ]);
        }

        return back()->with('success', "Intervention d'étayage enregistrée avec succès.");
    }

    /** @DynamicPermissionIgnore */
    public function cloturerLiveCodingCollectif(Request $request)
    {
        $this->denyMutationForReadOnlyChercheur();
        $request->validate(['affectation_projet_id' => 'required|integer']);

        $success = $this->tableauBordService->cloturerLiveCodingCollectif((int) $request->input('affectation_projet_id'));

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => "Séance collective clôturée. Le chronomètre d'autonomie (30 min) est démarré.",
            ]);
        }

        return back()->with('success', "Séance collective clôturée. Le chronomètre d'autonomie (30 min) est démarré.");
    }

    /** @DynamicPermissionIgnore */
    public function couverture(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'couverture');
        $detail = app(RealisationMicroCompetenceService::class)->getWidgetCouvertureDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.couverture', $this->buildViewPayload($ctx, 'IND-107', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function trvs(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'trvs');
        $detail = app(RealisationProjetService::class)->getWidgetTrvsDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.trvs', $this->buildViewPayload($ctx, 'IND-106', $detail));
    }

    /** @DynamicPermissionIgnore */
    public function tcpUa(Request $request)
    {
        $ctx = $this->resolveFilterContext($request, 'planification_ua');
        $detail = app(AlignementUaService::class)->getWidgetPlanificationUaDetail(
            $this->buildServiceFilters($ctx),
            $ctx['isAnonymized']
        );

        return view('PkgTableauBord::indicateurs.tcp-ua', $this->buildViewPayload($ctx, 'IND-108', $detail));
    }
}
