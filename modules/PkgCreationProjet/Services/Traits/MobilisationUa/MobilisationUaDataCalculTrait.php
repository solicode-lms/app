<?php

namespace Modules\PkgCreationProjet\Services\Traits\MobilisationUa;

trait MobilisationUaDataCalculTrait
{
    /**
     * Enrichit les données avant traitement via `Base3Service::dataCalcul()`.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $computed = parent::dataCalcul($data);

        // Calcul automatique des critères si une UA est sélectionnée
        if (!empty($computed['unite_apprentissage_id'])) {
            $this->enrichDataWithUaCriteriaAndBareme($computed);

            // Appliquer les valeurs par défaut pour l'affichage (UX) si l'UA n'a pas de barème défini
            $totalBareme = (float) ($computed['bareme_evaluation_prototype'] ?? 0)
                + (float) ($computed['bareme_evaluation_projet'] ?? 0);

            if ($totalBareme <= 0) {
                $computed['bareme_evaluation_prototype'] = 4;
                $computed['bareme_evaluation_projet'] = 2;
            }
        }

        return $computed;
    }
}
