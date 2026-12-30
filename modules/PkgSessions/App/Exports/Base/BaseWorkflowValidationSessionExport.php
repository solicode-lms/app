<?php
// Gapp v3



namespace Modules\PkgSessions\App\Exports\Base;

use Modules\PkgSessions\Models\WorkflowValidationSession;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseWorkflowValidationSessionExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'ordre' => 'ordre',
                'code' => 'code',
                'titre' => 'titre',
                'cible' => 'cible',
                'roles_autorises' => 'roles_autorises',
                'is_obligatoire_affectation' => 'is_obligatoire_affectation',
                'statut_proposition' => 'statut_proposition',
                'is_active' => 'is_active',
                'propose_par_user_reference' => 'user_reference',
                'description' => 'description',
                'reference' => 'reference',
            ];
        } else {
            return [
                'ordre' => __('PkgSessions::workflowValidationSession.ordre'),
                'code' => __('PkgSessions::workflowValidationSession.code'),
                'titre' => __('PkgSessions::workflowValidationSession.titre'),
                'cible' => __('PkgSessions::workflowValidationSession.cible'),
                'roles_autorises' => __('PkgSessions::workflowValidationSession.roles_autorises'),
                'is_obligatoire_affectation' => __('PkgSessions::workflowValidationSession.is_obligatoire_affectation'),
                'statut_proposition' => __('PkgSessions::workflowValidationSession.statut_proposition'),
                'is_active' => __('PkgSessions::workflowValidationSession.is_active'),
                'propose_par_user_reference' => __('PkgAutorisation::user.singular'),
                'description' => __('PkgSessions::workflowValidationSession.description'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($workflowValidationSession) {
            return [
                'ordre' => (string) $workflowValidationSession->ordre,
                'code' => $workflowValidationSession->code,
                'titre' => $workflowValidationSession->titre,
                'cible' => $workflowValidationSession->cible,
                'roles_autorises' => $workflowValidationSession->roles_autorises,
                'is_obligatoire_affectation' => $workflowValidationSession->is_obligatoire_affectation ? '1' : '0',
                'statut_proposition' => $workflowValidationSession->statut_proposition,
                'is_active' => $workflowValidationSession->is_active ? '1' : '0',
                'user_reference' => $workflowValidationSession->proposeParUser?->reference,
                'description' => $workflowValidationSession->description,
                'reference' => $workflowValidationSession->reference,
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
