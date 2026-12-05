<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Exports\Base;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Excel/CSV généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    protected $data;
    protected $format;

    public function __construct($data, $format)
    {
        $this->data = $data;
        $this->format = $format;
    }

    public function headings(): array
    {
        if ($this->format === 'csv') {
            return [
                'ordre',
                'icon',
                'name',
                'label',
                'type',
                'section',
                'is_default_visible',
                'sys_model_reference',
                'sys_color_reference',
                'roles',
                'reference',
            ];
        }

        return [
            __('PkgWidgets::widget.ordre'),
            __('PkgWidgets::widget.icon'),
            __('PkgWidgets::widget.name'),
            __('PkgWidgets::widget.label'),
            __('PkgWidgets::widget.type'),
            __('PkgWidgets::widget.section'),
            __('PkgWidgets::widget.is_default_visible'),
            __('Core::sysModel.singular'),
            __('Core::sysColor.singular'),
            __('PkgAutorisation::role.plural'),
            __('Core::msg.reference'),
        ];
    }

    public function collection()
    {
        return $this->data->map(static function ($widget) {
            return [
                'ordre' => (string) $widget->ordre,
                'icon' => $widget->icon,
                'name' => $widget->name,
                'label' => $widget->label,
                'type' => $widget->type?->value ?? $widget->type,
                'section' => $widget->section?->value ?? $widget->section,
                'is_default_visible' => $widget->is_default_visible ? '1' : '0',
                'sys_model_reference' => $widget->model?->reference,
                'sys_color_reference' => $widget->sysColor?->reference,
                'roles' => $widget->roles->pluck('reference')->implode('|'),
                'reference' => $widget->reference,
            ];
        });
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastColumn = $sheet->getHighestColumn();

        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => '000000'],
                ],
            ],
        ]);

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
        ]);
    }
}
