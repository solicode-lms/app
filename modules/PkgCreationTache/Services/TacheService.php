<?php

namespace Modules\PkgCreationTache\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\PkgCreationTache\Services\Base\BaseTacheService;
use Modules\PkgCreationTache\Services\Traits\Tache\TacheActionsTrait;
use Modules\PkgCreationTache\Services\Traits\Tache\TacheCrudTrait;
use Modules\PkgCreationTache\Services\Traits\Tache\TacheGetterTrait;
use Modules\PkgCreationTache\Services\Traits\Tache\TacheRelationsTrait;

/**
 * Service métier Tache — architecture V3 (Base3Service / V1CompatibilityTrait) et traits métier.
 *
 * @gapp-version V3
 */
class TacheService extends BaseTacheService
{
    use TacheCrudTrait;
    use TacheGetterTrait;
    use TacheRelationsTrait;
    use TacheActionsTrait;

    protected array $index_with_relations = [
        'projet',
        'equipeProjet.sysColor',
        'phaseProjet',
        'phaseEvaluation',
        'chapitre',
        'mobilisationUa.uniteApprentissage',
        'projetOrigineNote',
        'livrables',
    ];

    protected ?string $ordreGroupColumn = 'projet_id';

    /**
     * Enrichit la sérialisation JSON pour le rendu complet de `tache-card` et du barème en V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'projet',
            'equipeProjet.sysColor',
            'phaseEvaluation',
            'chapitre',
            'mobilisationUa.uniteApprentissage',
        ]);

        $data = parent::serializeItem($item);

        $data['titre'] = \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($data['titre'] ?? $item->titre);
        $data['projet_total_notes'] = $item->projet?->total_notes;
        $data['phaseEvaluation_label'] = $item->phaseEvaluation ? (string) $item->phaseEvaluation : null;
        $data['chapitre_lien'] = $item->chapitre?->lien;
        $data['chapitre_duree_en_heure'] = $item->chapitre?->duree_en_heure;
        $data['description_excerpt'] = $item->description
            ? Str::limit(html_entity_decode(strip_tags($item->description)), 150)
            : null;
        $data['dateDebut_short'] = $item->dateDebut
            ? Carbon::parse($item->dateDebut)->format('d/m')
            : null;
        $data['dateFin_short'] = $item->dateFin
            ? Carbon::parse($item->dateFin)->format('d/m/Y')
            : null;
        $data['equipeProjet_description'] = $item->equipeProjet?->description;
        $data['mobilisationUa_label'] = $item->mobilisationUa ? (string) $item->mobilisationUa : null;

        return $data;
    }
}
