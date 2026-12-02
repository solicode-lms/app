<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Exports\Base;

use Modules\PkgAbsences\Models\Presence;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BasePresenceExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'seance_formation_reference' => 'seance_formation_reference',
                'apprenant_reference' => 'apprenant_reference',
                'confirme_apprenant_at' => 'confirme_apprenant_at',
                'est_present' => 'est_present',
                'remarque' => 'remarque',
            ];
        } else {
            return [
                'reference' => __('Core::msg.reference'),
                'seance_formation_reference' => __('PkgAbsences::seanceFormation.singular'),
                'apprenant_reference' => __('PkgApprenants::apprenant.singular'),
                'confirme_apprenant_at' => __('PkgAbsences::presence.confirme_apprenant_at'),
                'est_present' => __('PkgAbsences::presence.est_present'),
                'remarque' => __('PkgAbsences::presence.remarque'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($presence) {
            return [
                'reference' => $presence->reference,
                'seance_formation_reference' => $presence->seanceFormation?->reference,
                'apprenant_reference' => $presence->apprenant?->reference,
                'confirme_apprenant_at' => $presence->confirme_apprenant_at,
                'est_present' => $presence->est_present ? '1' : '0',
                'remarque' => $presence->remarque,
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
