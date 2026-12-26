<?php

namespace Modules\PkgCompetences\Services;

use Modules\Core\Services\Traits\V1CompatibilityTrait;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\Base\BaseChapitreService;

/**
 * Service métier Chapitre — architecture V3 (Base3Service + V1CompatibilityTrait).
 */
class ChapitreService extends BaseChapitreService
{
    use V1CompatibilityTrait;

    public function __construct()
    {
        parent::__construct();
        $this->ordreGroupColumn = 'unite_apprentissage_id';
    }

    /**
     * Création d'un chapitre avec génération automatique du code si vide.
     */
    public function create(array|object $data)
    {
        $chapitre = parent::create($data);

        if (empty($chapitre->code)) {
            $chapitre->code = $this->generateChapitreCode($chapitre);
            $chapitre->save();
        }

        return $chapitre;
    }

    /**
     * Mise à jour d'un chapitre avec recalcul du code si vide.
     */
    public function update($id, array $data)
    {
        $chapitre = parent::update($id, $data);

        if (empty($chapitre->code)) {
            $chapitre->code = $this->generateChapitreCode($chapitre);
            $chapitre->save();
        }

        return $chapitre;
    }

    /**
     * Génère un code unique pour un chapitre (ex. UA-1.1-2).
     */
    protected function generateChapitreCode($chapitre): string
    {
        $uaCode = $chapitre->uniteApprentissage?->code ?? 'X';
        return "{$uaCode}-{$chapitre->ordre}";
    }

    /**
     * Récupère ou crée le chapitre d'imitation d'une Unité d'Apprentissage.
     */
    public function getOrCreateImitationChapitre(int $uniteApprentissageId)
    {
        $ua = UniteApprentissage::find($uniteApprentissageId);
        $titre = $ua ? 'Tutoriel ' . $ua->code . ' : ' . $ua->nom : 'Tutoriel UA';
        $code = $ua ? 'TUTO-' . $ua->code : 'TUTO-UA-' . $uniteApprentissageId;

        $chapitre = $this->model
            ->where('code', $code)
            ->first();

        if (!$chapitre) {
            $chapitre = $this->create([
                'unite_apprentissage_id' => $uniteApprentissageId,
                'is_imitation_ua' => true,
                'nom' => $titre,
                'code' => $code,
                'description' => "Chapitre d'imitation de l'unité d'apprentissage.",
            ]);
        }

        return $chapitre;
    }
}
