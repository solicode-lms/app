<?php
// Gapp v3



namespace Modules\PkgTableauBord\App\Exports\Base;

use Modules\PkgTableauBord\Models\SuiviAccompagnement;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseSuiviAccompagnementExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'realisation_tache_reference' => 'realisation_tache_reference',
                'type_remediation' => 'type_remediation',
                'formateur_reference' => 'formateur_reference',
                'est_traite' => 'est_traite',
                'diagnostic' => 'diagnostic',
                'traite_le' => 'traite_le',
                'constat_accompagnement' => 'constat_accompagnement',
                'est_resolu' => 'est_resolu',
                'reference' => 'reference',
            ];
        } else {
            return [
                'realisation_tache_reference' => __('PkgRealisationTache::realisationTache.singular'),
                'type_remediation' => __('PkgTableauBord::suiviAccompagnement.type_remediation'),
                'formateur_reference' => __('PkgFormation::formateur.singular'),
                'est_traite' => __('PkgTableauBord::suiviAccompagnement.est_traite'),
                'diagnostic' => __('PkgTableauBord::suiviAccompagnement.diagnostic'),
                'traite_le' => __('PkgTableauBord::suiviAccompagnement.traite_le'),
                'constat_accompagnement' => __('PkgTableauBord::suiviAccompagnement.constat_accompagnement'),
                'est_resolu' => __('PkgTableauBord::suiviAccompagnement.est_resolu'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($suiviAccompagnement) {
            return [
                'realisation_tache_reference' => $suiviAccompagnement->realisationTache?->reference,
                'type_remediation' => $suiviAccompagnement->type_remediation,
                'formateur_reference' => $suiviAccompagnement->formateur?->reference,
                'est_traite' => $suiviAccompagnement->est_traite ? '1' : '0',
                'diagnostic' => $suiviAccompagnement->diagnostic,
                'traite_le' => $suiviAccompagnement->traite_le,
                'constat_accompagnement' => $suiviAccompagnement->constat_accompagnement,
                'est_resolu' => $suiviAccompagnement->est_resolu ? '1' : '0',
                'reference' => $suiviAccompagnement->reference,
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
