<?php

namespace Modules\PkgQcm\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Services\Base\BaseAffectationQcmProjetService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;

/**
 * Service métier AffectationQcmProjet — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class AffectationQcmProjetService extends BaseAffectationQcmProjetService
{
    /**
     * Vérifie que l'affectation de projet appartient bien au formateur du QCM.
     *
     * @param array<string, mixed> $data
     * @throws BlException
     */
    protected function beforeCreateRules(array &$data): void
    {
        $this->assertSameFormateurAsQcm(
            isset($data['qcm_id']) ? (int) $data['qcm_id'] : null,
            isset($data['affectation_projet_id']) ? (int) $data['affectation_projet_id'] : null
        );
    }

    /**
     * Vérifie la cohérence formateur lors d'une mise à jour d'affectation QCM.
     *
     * @param array<string, mixed> $data
     * @throws BlException
     */
    protected function beforeUpdateRules(array &$data, ?int $id = null): void
    {
        $existing = $id ? $this->find($id) : null;
        $qcmId = array_key_exists('qcm_id', $data) ? (int) $data['qcm_id'] : ($existing?->qcm_id ? (int) $existing->qcm_id : null);
        $affProjetId = array_key_exists('affectation_projet_id', $data)
            ? (int) $data['affectation_projet_id']
            : ($existing?->affectation_projet_id ? (int) $existing->affectation_projet_id : null);

        $this->assertSameFormateurAsQcm($qcmId, $affProjetId);
    }

    /**
     * @throws BlException
     */
    private function assertSameFormateurAsQcm(?int $qcmId, ?int $affectationProjetId): void
    {
        if (!$qcmId || !$affectationProjetId) {
            return;
        }

        $qcm = Qcm::find($qcmId);
        $affectationProjet = AffectationProjet::with('projet:id,formateur_id')->find($affectationProjetId);

        if (
            $qcm && $qcm->formateur_id
            && $affectationProjet?->projet?->formateur_id
            && (int) $qcm->formateur_id !== (int) $affectationProjet->projet->formateur_id
        ) {
            throw new BlException(__('Cette affectation de projet n\'appartient pas au formateur de ce QCM.'));
        }
    }

    /**
     * Génère automatiquement les réalisations QCM « À faire » pour chaque apprenant du groupe.
     *
     * @param mixed $item
     */
    public function afterCreateRules($item): void
    {
        $affectationProjet = $item->affectationProjet;
        if (!$affectationProjet) {
            return;
        }

        $apprenants = $affectationProjet->groupe_id && $affectationProjet->groupe
            ? $affectationProjet->groupe->apprenants
            : collect();

        if ($apprenants->isEmpty()) {
            return;
        }

        $etatId = EtatRealisationQcm::where('reference', 'A_FAIRE')->value('id');
        $item->loadMissing('qcm:id,titre,is_publie');
        $qcm = $item->qcm;
        $shouldNotify = (bool) ($qcm?->is_publie ?? false);
        $qcmLink = Route::has('realisationQcms.index')
            ? route('realisationQcms.index')
            : '/admin/PkgQcm/realisationQcms';
        $notifService = $shouldNotify ? app(NotificationService::class) : null;

        foreach ($apprenants as $apprenant) {
            RealisationQcm::create([
                'affectation_qcm_projet_id' => $item->id,
                'qcm_id' => $item->qcm_id,
                'apprenant_id' => $apprenant->id,
                'etat_realisation_qcm_id' => $etatId,
                'reference' => (string) Str::uuid(),
            ]);

            if ($notifService && $apprenant->user_id) {
                $qcmTitre = (string) ($qcm->titre ?? __('QCM'));
                $notifService->notifyLearnerSafe(
                    (int) $apprenant->user_id,
                    __('Nouveau QCM disponible : :titre', ['titre' => $qcmTitre]),
                    __('Un nouveau QCM « :titre » vous a été assigné.', ['titre' => $qcmTitre]),
                    ['lien' => $qcmLink, 'affectationQcmProjet' => (int) $item->id],
                    NotificationType::QCM_ASSIGNE->value,
                    NotificationService::PRIORITY_NORMAL,
                    false,
                    "qcm_assigne:{$item->id}:{$apprenant->user_id}"
                );
            }
        }
    }

    /**
     * Extrait le contenu textuel d'un tutoriel externe pour enrichir le prompt IA.
     */
    public function getTutoContent(string $url): string
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }

        return Cache::remember('tuto_scrape_v4_' . md5($url), 86400, static function () use ($url): string {
            try {
                $response = Http::timeout(5)->get($url);
                if (!$response->successful()) {
                    return 'Contenu non accessible. Voici le lien à consulter : ' . $url;
                }

                $html = $response->body();
                $dom = new \DOMDocument();
                libxml_use_internal_errors(true);
                @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
                libxml_clear_errors();

                $xpath = new \DOMXPath($dom);

                $menus = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " tuto-domain-menu ")]');
                if ($menus !== false) {
                    foreach ($menus as $menu) {
                        $menu->parentNode?->removeChild($menu);
                    }
                }

                $nodes = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " tuto-page ") or contains(concat(" ", normalize-space(@class), " "), " layout-page ")]');
                if ($nodes !== false && $nodes->length > 0) {
                    $text = '';
                    foreach ($nodes as $node) {
                        $text .= $node->textContent . "\n";
                    }

                    $text = preg_replace('/\s+/', ' ', $text) ?? $text;
                    if (str_contains($text, 'Tutoriels du même domaine')) {
                        $text = explode('Tutoriels du même domaine', $text)[0];
                    }

                    $text = trim($text);
                    return $text !== '' ? $text : 'Contenu non trouvé. Voici le lien à consulter : ' . $url;
                }
            } catch (\Throwable) {
                // Retourne le lien en secours si le tutoriel distant ne répond pas.
            }

            return 'Erreur lors de la récupération. Voici le lien à consulter : ' . $url;
        });
    }
}
