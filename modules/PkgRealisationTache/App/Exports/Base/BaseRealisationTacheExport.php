<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Exports\Base;

use Modules\PkgRealisationTache\Models\RealisationTache;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseRealisationTacheExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    protected $data;
    protected $format;

    public function __construct($data, $format)
    {
        $this->data = $data;
        $this->format = $format;
    }

    /**
     * Génère les en-têtes du fichier exporté
     */
    public function headings(): array
    {
        if ($this->format === 'csv') {
            return [
                'dateDebut' => 'dateDebut',
                'dateFin' => 'dateFin',
                'is_parallel_allowed' => 'is_parallel_allowed',
                'reference' => 'reference',
                'realisation_projet_reference' => 'realisation_projet_reference',
                'tache_reference' => 'tache_reference',
                'etat_realisation_tache_reference' => 'etat_realisation_tache_reference',
                'note' => 'note',
                'is_live_coding' => 'is_live_coding',
                'cache_nombre_revisions' => 'cache_nombre_revisions',
                'is_rattrapage' => 'is_rattrapage',
                'cache_date_entree_file' => 'cache_date_entree_file',
                'remarques_formateur' => 'remarques_formateur',
                'remarque_evaluateur' => 'remarque_evaluateur',
                'cache_date_debut_live_coding' => 'cache_date_debut_live_coding',
                'remarques_apprenant' => 'remarques_apprenant',
                'cache_delai_attente_minutes' => 'cache_delai_attente_minutes',
                'cache_session_live_coding_id' => 'cache_session_live_coding_id',
                'tache_affectation_reference' => 'tache_affectation_reference',
            ];
        } else {
            return [
                'dateDebut' => __('PkgRealisationTache::realisationTache.dateDebut'),
                'dateFin' => __('PkgRealisationTache::realisationTache.dateFin'),
                'is_parallel_allowed' => __('PkgRealisationTache::realisationTache.is_parallel_allowed'),
                'reference' => __('Core::msg.reference'),
                'realisation_projet_reference' => __('PkgRealisationProjets::realisationProjet.singular'),
                'tache_reference' => __('PkgCreationTache::tache.singular'),
                'etat_realisation_tache_reference' => __('PkgRealisationTache::etatRealisationTache.singular'),
                'note' => __('PkgRealisationTache::realisationTache.note'),
                'is_live_coding' => __('PkgRealisationTache::realisationTache.is_live_coding'),
                'cache_nombre_revisions' => __('PkgRealisationTache::realisationTache.cache_nombre_revisions'),
                'is_rattrapage' => __('PkgRealisationTache::realisationTache.is_rattrapage'),
                'cache_date_entree_file' => __('PkgRealisationTache::realisationTache.cache_date_entree_file'),
                'remarques_formateur' => __('PkgRealisationTache::realisationTache.remarques_formateur'),
                'remarque_evaluateur' => __('PkgRealisationTache::realisationTache.remarque_evaluateur'),
                'cache_date_debut_live_coding' => __('PkgRealisationTache::realisationTache.cache_date_debut_live_coding'),
                'remarques_apprenant' => __('PkgRealisationTache::realisationTache.remarques_apprenant'),
                'cache_delai_attente_minutes' => __('PkgRealisationTache::realisationTache.cache_delai_attente_minutes'),
                'cache_session_live_coding_id' => __('PkgRealisationTache::realisationTache.cache_session_live_coding_id'),
                'tache_affectation_reference' => __('PkgRealisationTache::tacheAffectation.singular'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($realisationTache) {
            return [
                'dateDebut' => $realisationTache->dateDebut,
                'dateFin' => $realisationTache->dateFin,
                'is_parallel_allowed' => $realisationTache->is_parallel_allowed ? '1' : '0',
                'reference' => $realisationTache->reference,
                'realisation_projet_reference' => $realisationTache->realisationProjet?->reference,
                'tache_reference' => $realisationTache->tache?->reference,
                'etat_realisation_tache_reference' => $realisationTache->etatRealisationTache?->reference,
                'note' => $realisationTache->note,
                'is_live_coding' => $realisationTache->is_live_coding ? '1' : '0',
                'cache_nombre_revisions' => (string) $realisationTache->cache_nombre_revisions,
                'is_rattrapage' => $realisationTache->is_rattrapage ? '1' : '0',
                'cache_date_entree_file' => $realisationTache->cache_date_entree_file,
                'remarques_formateur' => $realisationTache->remarques_formateur,
                'remarque_evaluateur' => $realisationTache->remarque_evaluateur,
                'cache_date_debut_live_coding' => $realisationTache->cache_date_debut_live_coding,
                'remarques_apprenant' => $realisationTache->remarques_apprenant,
                'cache_delai_attente_minutes' => (string) $realisationTache->cache_delai_attente_minutes,
                'cache_session_live_coding_id' => $realisationTache->cache_session_live_coding_id,
                'tache_affectation_reference' => $realisationTache->tacheAffectation?->reference,
            ];
        });
    }

    /**
     * Applique le style au fichier exporté
     */
    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastColumn = $sheet->getHighestColumn();

        // Bordures pour toutes les cellules contenant des données
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

        // Style spécifique pour les en-têtes
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['argb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => '4F81BD'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Largeur automatique pour toutes les colonnes
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }
}
