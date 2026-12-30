<?php
// Gapp v3



namespace Modules\PkgNotification\App\Exports\Base;

use Modules\PkgNotification\Models\Discussion;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseDiscussionExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'titre' => 'titre',
                'aspect' => 'aspect',
                'statut' => 'statut',
                'user_reference' => 'user_reference',
                'discussable_type' => 'discussable_type',
                'discussable_id' => 'discussable_id',
                'context_type' => 'context_type',
                'context_id' => 'context_id',
                'reunion_demandee_at' => 'reunion_demandee_at',
                'reference' => 'reference',
            ];
        } else {
            return [
                'titre' => __('PkgNotification::discussion.titre'),
                'aspect' => __('PkgNotification::discussion.aspect'),
                'statut' => __('PkgNotification::discussion.statut'),
                'user_reference' => __('PkgAutorisation::user.singular'),
                'discussable_type' => __('PkgNotification::discussion.discussable_type'),
                'discussable_id' => __('PkgNotification::discussion.discussable_id'),
                'context_type' => __('PkgNotification::discussion.context_type'),
                'context_id' => __('PkgNotification::discussion.context_id'),
                'reunion_demandee_at' => __('PkgNotification::discussion.reunion_demandee_at'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($discussion) {
            return [
                'titre' => $discussion->titre,
                'aspect' => $discussion->aspect,
                'statut' => $discussion->statut,
                'user_reference' => $discussion->user?->reference,
                'discussable_type' => $discussion->discussable_type,
                'discussable_id' => (string) $discussion->discussable_id,
                'context_type' => $discussion->context_type,
                'context_id' => (string) $discussion->context_id,
                'reunion_demandee_at' => $discussion->reunion_demandee_at,
                'reference' => $discussion->reference,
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
