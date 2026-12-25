<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Exports\Base;

use Modules\PkgRealisationTache\Models\TacheAffectation;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseTacheAffectationExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'tache_reference' => 'tache_reference',
                'affectation_projet_reference' => 'affectation_projet_reference',
                'pourcentage_realisation_cache' => 'pourcentage_realisation_cache',
                'seuil_live_coding' => 'seuil_live_coding',
                'apprenant_live_coding_cache' => 'apprenant_live_coding_cache',
                'reference' => 'reference',
                'date_fin_live_coding_collectif' => 'date_fin_live_coding_collectif',
            ];
        } else {
            return [
                'tache_reference' => __('PkgCreationTache::tache.singular'),
                'affectation_projet_reference' => __('PkgRealisationProjets::affectationProjet.singular'),
                'pourcentage_realisation_cache' => __('PkgRealisationTache::tacheAffectation.pourcentage_realisation_cache'),
                'seuil_live_coding' => __('PkgRealisationTache::tacheAffectation.seuil_live_coding'),
                'apprenant_live_coding_cache' => __('PkgRealisationTache::tacheAffectation.apprenant_live_coding_cache'),
                'reference' => __('Core::msg.reference'),
                'date_fin_live_coding_collectif' => __('PkgRealisationTache::tacheAffectation.date_fin_live_coding_collectif'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($tacheAffectation) {
            return [
                'tache_reference' => $tacheAffectation->tache?->reference,
                'affectation_projet_reference' => $tacheAffectation->affectationProjet?->reference,
                'pourcentage_realisation_cache' => $tacheAffectation->pourcentage_realisation_cache,
                'seuil_live_coding' => (string) $tacheAffectation->seuil_live_coding,
                'apprenant_live_coding_cache' => $tacheAffectation->apprenant_live_coding_cache,
                'reference' => $tacheAffectation->reference,
                'date_fin_live_coding_collectif' => $tacheAffectation->date_fin_live_coding_collectif,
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
