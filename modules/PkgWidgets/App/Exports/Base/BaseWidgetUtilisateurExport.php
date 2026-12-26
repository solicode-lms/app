<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Exports\Base;

use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseWidgetUtilisateurExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'user_reference' => 'user_reference',
                'widget_reference' => 'widget_reference',
                'titre' => 'titre',
                'sous_titre' => 'sous_titre',
                'visible' => 'visible',
                'is_expanded' => 'is_expanded',
                'parametres' => 'parametres',
            ];
        } else {
            return [
                'ordre' => __('PkgWidgets::widgetUtilisateur.ordre'),
                'user_reference' => __('PkgAutorisation::user.singular'),
                'widget_reference' => __('PkgWidgets::widget.singular'),
                'titre' => __('PkgWidgets::widgetUtilisateur.titre'),
                'sous_titre' => __('PkgWidgets::widgetUtilisateur.sous_titre'),
                'visible' => __('PkgWidgets::widgetUtilisateur.visible'),
                'is_expanded' => __('PkgWidgets::widgetUtilisateur.is_expanded'),
                'parametres' => __('PkgWidgets::widgetUtilisateur.parametres'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($widgetUtilisateur) {
            return [
                'ordre' => (string) $widgetUtilisateur->ordre,
                'user_reference' => $widgetUtilisateur->user?->reference,
                'widget_reference' => $widgetUtilisateur->widget?->reference,
                'titre' => $widgetUtilisateur->titre,
                'sous_titre' => $widgetUtilisateur->sous_titre,
                'visible' => $widgetUtilisateur->visible ? '1' : '0',
                'is_expanded' => $widgetUtilisateur->is_expanded ? '1' : '0',
                'parametres' => $widgetUtilisateur->parametres,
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
