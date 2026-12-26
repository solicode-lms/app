<?php

namespace Modules\PkgQcm\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\PkgQcm\Controllers\Base\BaseAffectationQcmProjetController;
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgQcm\Models\Question;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\QuestionService;

/**
 * Contrôleur applicatif AffectationQcmProjet — assistant IA par UA (`prompt` et `importIaProcess`).
 *
 * @gapp-version V3
 */
class AffectationQcmProjetController extends BaseAffectationQcmProjetController
{
    /**
     * Affiche l'interface de génération de prompt IA (page de secours ou JSON modal).
     *
     * @DynamicPermissionIgnore
     */
    public function prompt(Request $request, string $id, AffectationQcmProjetService $affectationService)
    {
        $this->authorizeAction('update');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($this->buildPromptDataPayload((int) $id, $affectationService));
        }

        $affectation = $this->loadAffectationWithUas((int) $id);
        $uas = $this->extractUas($affectation);
        $tutosContent = $this->loadTutosContent($uas, $affectationService);
        $promptPayload = $this->formatPromptPayload($affectation, $uas, $tutosContent);

        return view('PkgQcm::affectationQcmProjet.prompt', compact('affectation', 'uas', 'tutosContent', 'promptPayload'));
    }

    /**
     * Retourne en JSON toutes les données nécessaires à la modale Prompt IA & Aperçu Questions.
     *
     * @DynamicPermissionIgnore
     */
    public function promptData(string $id, AffectationQcmProjetService $affectationService): JsonResponse
    {
        $this->authorizeAction('update');

        return response()->json($this->buildPromptDataPayload((int) $id, $affectationService));
    }

    /**
     * Retourne les questions déjà enregistrées dans le QCM (filtrées optionnellement par UA).
     *
     * @DynamicPermissionIgnore
     */
    public function questions(Request $request, string $id): JsonResponse
    {
        $this->authorizeAction('update');

        $affectation = AffectationQcmProjet::with('qcm')->findOrFail($id);
        $uaId = $request->query('unite_apprentissage_id');

        $questions = $this->queryQuestionsForQcm((int) $affectation->qcm_id, $uaId !== null && $uaId !== '' ? (string) $uaId : null);

        return response()->json([
            'success' => true,
            'qcm_id' => (int) $affectation->qcm_id,
            'qcm_titre' => (string) ($affectation->qcm?->titre ?? 'QCM'),
            'questions' => $questions,
        ]);
    }

    /**
     * Traite le JSON soumis par l'IA et crée les questions rattachées au QCM de l'affectation.
     *
     * @DynamicPermissionIgnore
     */
    public function importIaProcess(Request $request, QuestionService $questionService, string $id)
    {
        $this->authorizeAction('update');

        $jsonPayload = (string) $request->input('json_payload', '');
        if (trim($jsonPayload) === '') {
            return response()->json([
                'success' => false,
                'error' => 'Le code JSON est vide.',
            ], 400);
        }

        try {
            $affectation = AffectationQcmProjet::findOrFail($id);
            $uaId = $request->filled('ua_id') ? (int) $request->input('ua_id') : null;
            $createdIds = $questionService->importFromJsonReturningIds($jsonPayload, (int) $affectation->qcm_id, $uaId);
            $questionsData = json_decode($jsonPayload, true) ?? [];
            $grouped = $this->groupQuestionsByUa((int) $affectation->qcm_id);

            return response()->json([
                'success' => true,
                'message' => 'Les questions ont été importées avec succès.',
                'count' => count($createdIds),
                'created_question_ids' => $createdIds,
                'questions' => $questionsData,
                'questions_by_ua' => $grouped['questions_by_ua'],
                'counts' => $grouped['counts'],
                'total_questions' => $grouped['total'],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => "Erreur d'importation : " . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Retourne le nombre de questions déjà importées par UA pour le QCM ciblé.
     *
     * @DynamicPermissionIgnore
     */
    public function getQuestionsCount(string $id)
    {
        $this->authorizeAction('update');

        $affectation = AffectationQcmProjet::findOrFail($id);
        $counts = Question::where('qcm_id', $affectation->qcm_id)
            ->groupBy('unite_apprentissage_id')
            ->selectRaw('unite_apprentissage_id, count(*) as count')
            ->pluck('count', 'unite_apprentissage_id');

        return response()->json($counts);
    }

    protected function loadAffectationWithUas(int $id): AffectationQcmProjet
    {
        return AffectationQcmProjet::with([
            'qcm',
            'affectationProjet.projet.mobilisationUas.uniteApprentissage.chapitres',
            'affectationProjet.groupe',
        ])->findOrFail($id);
    }

    protected function extractUas(AffectationQcmProjet $affectation)
    {
        return $affectation->affectationProjet?->projet?->mobilisationUas
            ?->pluck('uniteApprentissage')
            ->filter()
            ->unique('id')
            ->values()
            ?? collect();
    }

    /**
     * @return array<int, string>
     */
    protected function loadTutosContent($uas, AffectationQcmProjetService $affectationService): array
    {
        $tutosContent = [];
        foreach ($uas as $ua) {
            foreach ($ua->chapitres as $chapitre) {
                if (!empty($chapitre->lien)) {
                    $tutosContent[$chapitre->id] = $affectationService->getTutoContent($chapitre->lien);
                }
            }
        }

        return $tutosContent;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPromptDataPayload(int $id, AffectationQcmProjetService $affectationService): array
    {
        $affectation = $this->loadAffectationWithUas($id);
        $uas = $this->extractUas($affectation);
        $tutosContent = $this->loadTutosContent($uas, $affectationService);

        return $this->formatPromptPayload($affectation, $uas, $tutosContent);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatPromptPayload(AffectationQcmProjet $affectation, $uas, array $tutosContent): array
    {
        $grouped = $this->groupQuestionsByUa((int) $affectation->qcm_id);

        $uaPayloads = $uas->map(static function ($ua) use ($tutosContent, $grouped) {
            $uaIdStr = (string) $ua->id;
            $chapitres = $ua->chapitres->map(static function ($chapitre) use ($tutosContent) {
                return [
                    'id' => (int) $chapitre->id,
                    'nom' => (string) $chapitre->nom,
                    'description' => (string) ($chapitre->description ?? ''),
                    'lien' => (string) ($chapitre->lien ?? ''),
                    'tuto' => $chapitre->lien ? ($tutosContent[$chapitre->id] ?? null) : null,
                ];
            })->values()->all();

            return [
                'id' => $uaIdStr,
                'code' => (string) ($ua->code ?? ''),
                'nom' => (string) ($ua->nom ?? 'Inconnue'),
                'count' => (int) ($grouped['counts'][$uaIdStr] ?? 0),
                'chapitres' => $chapitres,
            ];
        })->values()->all();

        $projetTitre = (string) ($affectation->affectationProjet?->projet?->titre ?? '');
        $groupeCode = (string) ($affectation->affectationProjet?->groupe?->code ?? '');
        $affLabel = trim($projetTitre . ($groupeCode !== '' ? " — {$groupeCode}" : ''));

        return [
            'success' => true,
            'affectation' => [
                'id' => (int) $affectation->id,
                'qcm_id' => (int) $affectation->qcm_id,
                'qcm_titre' => (string) ($affectation->qcm?->titre ?? 'QCM'),
                'affectation_label' => $affLabel,
            ],
            'uas' => $uaPayloads,
            'counts' => $grouped['counts'],
            'total_questions' => $grouped['total'],
            'questions_by_ua' => $grouped['questions_by_ua'],
            'urls' => [
                'importUrl' => route('affectationQcmProjets.importIaProcess', ['id' => $affectation->id]),
                'countsUrl' => route('affectationQcmProjets.getQuestionsCount', ['id' => $affectation->id]),
                'questionsUrl' => route('affectationQcmProjets.questions', ['id' => $affectation->id]),
                'questionsCrudUrl' => route('questions.index', ['filters' => ['qcm_id' => $affectation->qcm_id]]),
            ],
        ];
    }

    /**
     * @return array{questions_by_ua: array<string, array<int, array<string, mixed>>>, counts: array<string, int>, total: int}
     */
    protected function groupQuestionsByUa(int $qcmId): array
    {
        $all = $this->queryQuestionsForQcm($qcmId, null);
        $byUa = [];
        $counts = [];

        foreach ($all as $q) {
            $key = $q['unite_apprentissage_id'] ? (string) $q['unite_apprentissage_id'] : 'unassigned';
            $byUa[$key] = $byUa[$key] ?? [];
            $byUa[$key][] = $q;
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return [
            'questions_by_ua' => $byUa,
            'counts' => $counts,
            'total' => count($all),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function queryQuestionsForQcm(int $qcmId, ?string $uaFilter = null): array
    {
        $query = Question::query()
            ->with(['propositionReponses' => static fn ($q) => $q->orderBy('id'), 'uniteApprentissage:id,code,nom'])
            ->where('qcm_id', $qcmId)
            ->orderBy('ordre')
            ->orderBy('id');

        if ($uaFilter === 'unassigned') {
            $query->whereNull('unite_apprentissage_id');
        } elseif ($uaFilter !== null && $uaFilter !== '' && $uaFilter !== 'all') {
            $query->where('unite_apprentissage_id', (int) $uaFilter);
        }

        return $query->get()->map(static function (Question $q): array {
            return [
                'id' => (int) $q->id,
                'ordre' => (int) ($q->ordre ?? 0),
                'enonce' => (string) $q->enonce,
                'type_label' => $q->type ? $q->type->label() : 'Choix unique',
                'bareme' => (float) ($q->bareme ?? 1),
                'is_actif' => (bool) $q->is_actif,
                'unite_apprentissage_id' => $q->unite_apprentissage_id ? (int) $q->unite_apprentissage_id : null,
                'unite_apprentissage_code' => (string) ($q->uniteApprentissage?->code ?? ''),
                'unite_apprentissage_nom' => (string) ($q->uniteApprentissage?->nom ?? ''),
                'proposition_reponses' => $q->propositionReponses->map(static fn ($p): array => [
                    'id' => (int) $p->id,
                    'libelle' => (string) $p->libelle,
                    'is_correcte' => (bool) $p->is_correcte,
                ])->values()->all(),
            ];
        })->values()->all();
    }
}
