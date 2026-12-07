<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Exports\Base;

use Modules\PkgWidgets\Models\Widget;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseWidgetExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'icon' => 'icon',
                'name' => 'name',
                'label' => 'label',
                'definition_metier' => 'definition_metier',
                'type' => 'type',
                'model_reference' => 'sys_model_reference',
                'formule_label' => 'formule_label',
                'section' => 'section',
                'is_default_visible' => 'is_default_visible',
                'color' => 'color',
                'sys_color_reference' => 'sys_color_reference',
                'roles' => 'roles',
                'reference' => 'reference',
            ];
        } else {
            return [
                'ordre' => __('PkgWidgets::widget.ordre'),
                'icon' => __('PkgWidgets::widget.icon'),
                'name' => __('PkgWidgets::widget.name'),
                'label' => __('PkgWidgets::widget.label'),
                'definition_metier' => __('PkgWidgets::widget.definition_metier'),
                'type' => __('PkgWidgets::widget.type'),
                'model_reference' => __('Core::sysModel.singular'),
                'formule_label' => __('PkgWidgets::widget.formule_label'),
                'section' => __('PkgWidgets::widget.section'),
                'is_default_visible' => __('PkgWidgets::widget.is_default_visible'),
                'color' => __('PkgWidgets::widget.color'),
                'sys_color_reference' => __('Core::sysColor.singular'),
                    'roles' => __('PkgAutorisation::role.plural'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($widget) {
            return [
                'ordre' => (string) $widget->ordre,
                'icon' => $widget->icon,
                'name' => $widget->name,
                'label' => $widget->label,
                'definition_metier' => $widget->definition_metier,
                'type' => $widget->type,
                'sys_model_reference' => $widget->model?->reference,
                'formule_label' => $widget->formule_label,
                'section' => $widget->section,
                'is_default_visible' => $widget->is_default_visible ? '1' : '0',
                'color' => $widget->color,
                'sys_color_reference' => $widget->sysColor?->reference,
                'roles' => $widget->roles
                    ->pluck('reference')
                    ->implode('|'),
                'reference' => $widget->reference,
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
