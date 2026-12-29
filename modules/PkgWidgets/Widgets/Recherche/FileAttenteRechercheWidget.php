<?php

namespace Modules\PkgWidgets\Widgets\Recherche;

use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

class FileAttenteRechercheWidget extends AbstractRechercheWidget
{
    public function codeIndicateur(): string
    {
        return 'IND-104';
    }

    public function defaultName(): string
    {
        return 'Attente avant passage Live Coding';
    }

    public function defaultLabel(): string
    {
        return 'Délai moyen d\'attente avant soutenance Prototype';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure le temps d\'attente moyen entre la mise en file d\'un Prototype prêt et son passage en soutenance Live Coding.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Moyenne(délais d\'attente terminés et attentes en cours)';
    }

    public function defaultIcon(): string
    {
        return 'fas fa-hourglass-half';
    }

    public function defaultOrder(): int
    {
        return 104;
    }

    protected function detailRouteName(): string
    {
        return 'admin.PkgTableauBord.indicateurs.file-attente';
    }

    protected function computeWidgetData(WidgetFilterContext $context, User $user): array
    {
        $res = app(RealisationTacheService::class)->getWidgetFileAttenteKpi($this->scopeFromContext($context));
        if (($res['etat'] ?? '') !== 'DISPONIBLE') {
            return $res;
        }

        $d = $res['data'];
        $min = (int) ($d['delai_moyen_minutes'] ?? 0);
        $fluide = (int) ($d['seuil_fluide_minutes'] ?? 30);
        $vigilance = (int) ($d['seuil_vigilance_minutes'] ?? 60);

        if ($min <= $fluide) {
            $tone = 'success';
            $etatFile = __('Fluide');
        } elseif ($min <= $vigilance) {
            $tone = 'warning';
            $etatFile = __('Vigilance');
        } else {
            $tone = 'danger';
            $etatFile = __('Saturée');
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['delai_moyen_formate'],
                'highlight' => __(':etat · :att en attente', [
                    'etat' => $etatFile,
                    'att' => $d['total_en_attente'],
                ]),
                'highlight_tone' => $tone,
                'highlight_title' => __('Délai d\'attente cible : Fluide (<= :fl min), Vigilance (:fl - :vg min), Saturée (> :vg min).', [
                    'fl' => $fluide,
                    'vg' => $vigilance,
                ]),
                'note' => __(':enc en passage · :n mesure(s)', [
                    'enc' => $d['total_en_cours'],
                    'n' => $d['sample_size'],
                ]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
