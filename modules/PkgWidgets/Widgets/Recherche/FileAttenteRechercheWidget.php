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
        return 'IND-104 — File d\'attente FIFO (N2)';
    }

    public function defaultLabel(): string
    {
        return 'Délai moyen en file d\'attente Live Coding';
    }

    public function defaultDefinitionMetier(): ?string
    {
        return 'Mesure la latence moyenne d\'attente en file FIFO avant la prise en charge Live Coding des prototypes Niveau 2.';
    }

    public function defaultFormuleLabel(): ?string
    {
        return 'Moyenne(délais_terminés + attente_en_file_active)';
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

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'payload' => [
                'display' => $d['delai_moyen_formate'],
                'highlight' => __(':att en attente / :enc en cours', [
                    'att' => $d['total_en_attente'],
                    'enc' => $d['total_en_cours'],
                ]),
                'note' => __('Basé sur :n passage(s) / attentes N2', ['n' => $d['sample_size']]),
                'sample_size' => $d['sample_size'],
            ],
        ];
    }
}
