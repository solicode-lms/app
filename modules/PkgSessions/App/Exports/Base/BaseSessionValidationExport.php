<?php
// Gapp v3



namespace Modules\PkgSessions\App\Exports\Base;

use Modules\PkgSessions\Models\SessionValidation;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseSessionValidationExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'session_formation_reference' => 'session_formation_reference',
                'workflow_validation_session_reference' => 'workflow_validation_session_reference',
                'user_reference' => 'user_reference',
                'validated_at' => 'validated_at',
                'remarques' => 'remarques',
                'reference' => 'reference',
            ];
        } else {
            return [
                'session_formation_reference' => __('PkgSessions::sessionFormation.singular'),
                'workflow_validation_session_reference' => __('PkgSessions::workflowValidationSession.singular'),
                'user_reference' => __('PkgAutorisation::user.singular'),
                'validated_at' => __('PkgSessions::sessionValidation.validated_at'),
                'remarques' => __('PkgSessions::sessionValidation.remarques'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($sessionValidation) {
            return [
                'session_formation_reference' => $sessionValidation->sessionFormation?->reference,
                'workflow_validation_session_reference' => $sessionValidation->workflowValidationSession?->reference,
                'user_reference' => $sessionValidation->user?->reference,
                'validated_at' => $sessionValidation->validated_at,
                'remarques' => $sessionValidation->remarques,
                'reference' => $sessionValidation->reference,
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
