<?php

namespace Modules\PkgCreationProjet\Services\Traits\Projet;

use Modules\PkgSessions\Models\SessionFormation;

/**
 * Trait ProjetCalculTrait
 *
 * Calculs et pré-remplissage dynamique V3 depuis `session_formation_id`.
 */
trait ProjetCalculTrait
{
    /**
     * Enrichit les données du formulaire projet à la création lorsqu'une session est choisie.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $calculated = parent::dataCalcul($data);
        $sessionId = $calculated['session_formation_id'] ?? ($data['session_formation_id'] ?? null);

        if (empty($data['id']) && !empty($sessionId)) {
            $session = SessionFormation::find($sessionId);

            if ($session) {
                $calculated['titre'] = $session->titre;
                $calculated['travail_a_faire'] = $session->description_projet;
                $calculated['critere_de_travail'] = $session->contraintes_projet;
                $calculated['is_auto_insert_chapitres'] = true;
                $calculated['is_auto_calcule_note_realisation'] = true;

                if (!empty($session->filiere_id)) {
                    $calculated['filiere_id'] = (int) $session->filiere_id;
                }
            }
        }

        return $calculated;
    }
}
