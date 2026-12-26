<?php

namespace Modules\PkgQcm\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Models\RealisationQcm;
use Modules\PkgQcm\Services\Base\BaseAffectationQcmProjetService;

/**
 * Service métier AffectationQcmProjet — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class AffectationQcmProjetService extends BaseAffectationQcmProjetService
{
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

        foreach ($apprenants as $apprenant) {
            RealisationQcm::create([
                'affectation_qcm_projet_id' => $item->id,
                'qcm_id' => $item->qcm_id,
                'apprenant_id' => $apprenant->id,
                'etat_realisation_qcm_id' => $etatId,
                'reference' => (string) Str::uuid(),
            ]);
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
