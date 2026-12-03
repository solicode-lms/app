<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Exports\Base;

use Modules\PkgAbsences\Models\SeanceFormation;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseSeanceFormationExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'reference' => 'reference',
                'seance_planning_reference' => 'seance_planning_reference',
                'date_seance' => 'date_seance',
                'remarque' => 'remarque',
                'est_cloturee' => 'est_cloturee',
                'forcer_confirmation_apprenant' => 'forcer_confirmation_apprenant',
                'est_creee_automatiquement' => 'est_creee_automatiquement',
            ];
        } else {
            return [
                'reference' => __('Core::msg.reference'),
                'seance_planning_reference' => __('PkgAbsences::seancePlanning.singular'),
                'date_seance' => __('PkgAbsences::seanceFormation.date_seance'),
                'remarque' => __('PkgAbsences::seanceFormation.remarque'),
                'est_cloturee' => __('PkgAbsences::seanceFormation.est_cloturee'),
                'forcer_confirmation_apprenant' => __('PkgAbsences::seanceFormation.forcer_confirmation_apprenant'),
                'est_creee_automatiquement' => __('PkgAbsences::seanceFormation.est_creee_automatiquement'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($seanceFormation) {
            return [
                'reference' => $seanceFormation->reference,
                'seance_planning_reference' => $seanceFormation->seancePlanning?->reference,
                'date_seance' => $seanceFormation->date_seance,
                'remarque' => $seanceFormation->remarque,
                'est_cloturee' => $seanceFormation->est_cloturee ? '1' : '0',
                'forcer_confirmation_apprenant' => $seanceFormation->forcer_confirmation_apprenant ? '1' : '0',
                'est_creee_automatiquement' => $seanceFormation->est_creee_automatiquement ? '1' : '0',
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
