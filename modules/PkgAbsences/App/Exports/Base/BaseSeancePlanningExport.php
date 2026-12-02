<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Exports\Base;

use Modules\PkgAbsences\Models\SeancePlanning;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseSeancePlanningExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'emploi_temps_reference' => 'emploi_temp_reference',
                'groupe_reference' => 'groupe_reference',
                'jour_semaine' => 'jour_semaine',
                'code_seance' => 'code_seance',
                'est_confirmee' => 'est_confirmee',
                'remarque' => 'remarque',
            ];
        } else {
            return [
                'reference' => __('Core::msg.reference'),
                'emploi_temps_reference' => __('PkgAbsences::emploiTemp.singular'),
                'groupe_reference' => __('PkgApprenants::groupe.singular'),
                'jour_semaine' => __('PkgAbsences::seancePlanning.jour_semaine'),
                'code_seance' => __('PkgAbsences::seancePlanning.code_seance'),
                'est_confirmee' => __('PkgAbsences::seancePlanning.est_confirmee'),
                'remarque' => __('PkgAbsences::seancePlanning.remarque'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($seancePlanning) {
            return [
                'reference' => $seancePlanning->reference,
                'emploi_temp_reference' => $seancePlanning->emploiTemps?->reference,
                'groupe_reference' => $seancePlanning->groupe?->reference,
                'jour_semaine' => $seancePlanning->jour_semaine ? '1' : '0',
                'code_seance' => $seancePlanning->code_seance,
                'est_confirmee' => $seancePlanning->est_confirmee ? '1' : '0',
                'remarque' => $seancePlanning->remarque,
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
