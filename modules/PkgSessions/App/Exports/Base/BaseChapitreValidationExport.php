<?php
// Gapp v3



namespace Modules\PkgSessions\App\Exports\Base;

use Modules\PkgSessions\Models\ChapitreValidation;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseChapitreValidationExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'chapitre_reference' => 'chapitre_reference',
                'workflow_validation_session_reference' => 'workflow_validation_session_reference',
                'user_reference' => 'user_reference',
                'formateur_reference' => 'formateur_reference',
                'validated_at' => 'validated_at',
                'remarques' => 'remarques',
                'reference' => 'reference',
            ];
        } else {
            return [
                'chapitre_reference' => __('PkgCompetences::chapitre.singular'),
                'workflow_validation_session_reference' => __('PkgSessions::workflowValidationSession.singular'),
                'user_reference' => __('PkgAutorisation::user.singular'),
                'formateur_reference' => __('PkgFormation::formateur.singular'),
                'validated_at' => __('PkgSessions::chapitreValidation.validated_at'),
                'remarques' => __('PkgSessions::chapitreValidation.remarques'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($chapitreValidation) {
            return [
                'chapitre_reference' => $chapitreValidation->chapitre?->reference,
                'workflow_validation_session_reference' => $chapitreValidation->workflowValidationSession?->reference,
                'user_reference' => $chapitreValidation->user?->reference,
                'formateur_reference' => $chapitreValidation->formateur?->reference,
                'validated_at' => $chapitreValidation->validated_at,
                'remarques' => $chapitreValidation->remarques,
                'reference' => $chapitreValidation->reference,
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
