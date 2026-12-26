<?php

namespace Modules\PkgQcm\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgQcm\Models\Enums\QuestionTypeEnum;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Models\Question;
use Modules\PkgQcm\Services\Base\BaseQuestionService;

/**
 * Service métier Question — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class QuestionService extends BaseQuestionService
{
    /**
     * Calcule automatiquement l'ordre de la question au sein de son QCM.
     *
     * @param array<string, mixed> $data
     */
    protected function beforeCreateRules(array &$data): void
    {
        if (empty($data['ordre']) && !empty($data['qcm_id'])) {
            $data['ordre'] = (int) Question::where('qcm_id', $data['qcm_id'])->max('ordre') + 1;
        }
    }

    /**
     * Initialise une nouvelle question avec des valeurs par défaut.
     *
     * @param array<string, mixed> $data
     * @return \Modules\PkgQcm\Models\Question
     */
    public function createInstance(array $data = [])
    {
        if (!isset($data['type'])) {
            $data['type'] = QuestionTypeEnum::CHOIX_UNIQUE->value;
        }
        if (!isset($data['bareme'])) {
            $data['bareme'] = 1;
        }
        if (!isset($data['is_actif'])) {
            $data['is_actif'] = true;
        }

        return parent::createInstance($data);
    }

    /**
     * Initialise les filtres stateless sans dépendance à `ViewStateService`.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $qcmService = app(QcmService::class);
        $qcmIds = $this->getAvailableFilterValues('qcm_id');
        $qcms = $qcmService->getByIds($qcmIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgQcm::qcm.plural'),
            'qcm_id',
            Qcm::class,
            'titre',
            $qcms
        );

        $uniteApprentissageService = app(UniteApprentissageService::class);
        $uniteApprentissageIds = $this->getAvailableFilterValues('unite_apprentissage_id');
        $uniteApprentissages = $uniteApprentissageService->getByIds($uniteApprentissageIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::uniteApprentissage.plural'),
            'unite_apprentissage_id',
            UniteApprentissage::class,
            'nom',
            $uniteApprentissages
        );
    }

    /**
     * Importe un lot de questions et leurs propositions depuis un JSON généré par IA.
     *
     * @throws Exception
     */
    public function importFromJson(string $jsonPayload, ?int $qcmId = null): int
    {
        $data = json_decode($jsonPayload, true);
        if (!is_array($data)) {
            throw new Exception('Le format JSON est invalide.');
        }

        $count = 0;
        DB::transaction(function () use ($data, &$count, $qcmId): void {
            foreach ($data as $item) {
                if (!is_array($item) || !isset($item['question'], $item['reponses'], $item['bonneReponse']) || !is_array($item['reponses'])) {
                    continue;
                }

                $uaId = null;
                if (!empty($item['unite_apprentissage_code'])) {
                    $uaId = UniteApprentissage::where('code', $item['unite_apprentissage_code'])->value('id');
                }

                $question = $this->create([
                    'enonce' => $item['question'],
                    'type' => QuestionTypeEnum::CHOIX_UNIQUE,
                    'bareme' => $item['points'] ?? 1,
                    'is_actif' => true,
                    'unite_apprentissage_id' => $uaId,
                    'qcm_id' => $qcmId,
                ]);

                foreach ($item['reponses'] as $index => $reponseTexte) {
                    $question->propositionReponses()->create([
                        'libelle' => $reponseTexte,
                        'is_correcte' => (($index + 1) == $item['bonneReponse']),
                    ]);
                }

                $count++;
            }
        });

        return $count;
    }
}
