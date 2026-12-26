<?php

namespace Modules\PkgQcm\Services;

use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Core\App\Exceptions\BlException;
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
     * Inclut systématiquement le compteur `propositionReponses` en pagination stateless.
     *
     * @param array<string, mixed> $params
     * @param array<int, string> $withCount
     * @param array<int, string> $columns
     */
    public function paginateStateless(
        array $params = [],
        int $perPage = 0,
        array $withCount = [],
        array $columns = ['*']
    ): LengthAwarePaginator {
        if (empty($withCount)) {
            $withCount = ['propositionReponses'];
        }

        return parent::paginateStateless($params, $perPage, $withCount, $columns);
    }

    /**
     * Expose le libellé Enum et le compteur de propositions sans N+1.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        if (!$item instanceof Question) {
            return $data;
        }

        if ($item->proposition_reponses_count === null) {
            $item->loadCount('propositionReponses');
        }

        $data['type_label'] = $item->type ? $item->type->label() : null;
        $data['proposition_reponses_count'] = (int) ($item->proposition_reponses_count ?? 0);

        return $data;
    }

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
     * Interdit la suppression d'une question déjà répondue par des apprenants.
     *
     * @param mixed $entity
     * @throws BlException
     */
    protected function beforeDeleteRules($entity, ?int $id = null): void
    {
        if (!$entity) {
            return;
        }

        if ($entity->reponseQcms()->exists()) {
            throw new BlException(
                __('Impossible de supprimer cette question car des apprenants y ont déjà répondu. Désactivez-la (« Actif = Non ») à la place.')
            );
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
    public function importFromJson(string $jsonPayload, ?int $qcmId = null, ?int $defaultUaId = null): int
    {
        return count($this->importFromJsonReturningIds($jsonPayload, $qcmId, $defaultUaId));
    }

    /**
     * Importe un lot de questions depuis un JSON généré par IA et retourne leurs IDs créés.
     *
     * @return array<int, int>
     * @throws Exception
     */
    public function importFromJsonReturningIds(string $jsonPayload, ?int $qcmId = null, ?int $defaultUaId = null): array
    {
        $data = json_decode($jsonPayload, true);
        if (!is_array($data)) {
            throw new Exception('Le format JSON est invalide.');
        }

        $createdIds = [];
        DB::transaction(function () use ($data, &$createdIds, $qcmId, $defaultUaId): void {
            foreach ($data as $item) {
                if (!is_array($item) || !isset($item['question'], $item['reponses'], $item['bonneReponse']) || !is_array($item['reponses'])) {
                    continue;
                }

                $uaId = $defaultUaId;
                if (!empty($item['unite_apprentissage_code'])) {
                    $uaId = UniteApprentissage::where('code', $item['unite_apprentissage_code'])->value('id') ?: $defaultUaId;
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

                $createdIds[] = (int) $question->id;
            }
        });

        return $createdIds;
    }
}
