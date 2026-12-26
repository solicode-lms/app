<?php

namespace Modules\PkgQcm\Controllers;

use Exception;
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
     * Affiche l'interface de génération de prompt IA et d'import JSON par Unité d'Apprentissage.
     *
     * @DynamicPermissionIgnore
     */
    public function prompt(string $id, AffectationQcmProjetService $affectationService)
    {
        $this->authorizeAction('update');

        $affectation = AffectationQcmProjet::with([
            'qcm',
            'affectationProjet.projet.mobilisationUas.uniteApprentissage.chapitres',
        ])->findOrFail($id);

        $uas = $affectation->affectationProjet?->projet?->mobilisationUas
            ?->pluck('uniteApprentissage')
            ->filter()
            ->values()
            ?? collect();

        $tutosContent = [];
        foreach ($uas as $ua) {
            foreach ($ua->chapitres as $chapitre) {
                if (!empty($chapitre->lien)) {
                    $tutosContent[$chapitre->id] = $affectationService->getTutoContent($chapitre->lien);
                }
            }
        }

        return view('PkgQcm::affectationQcmProjet.prompt', compact('affectation', 'uas', 'tutosContent'));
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
            $count = $questionService->importFromJson($jsonPayload, $affectation->qcm_id);
            $questionsData = json_decode($jsonPayload, true) ?? [];

            return response()->json([
                'success' => true,
                'message' => 'Les questions ont été importées avec succès.',
                'count' => $count,
                'questions' => $questionsData,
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
}
