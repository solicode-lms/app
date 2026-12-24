<?php
// Gapp v3



namespace Modules\Core\App\Exports\Base;

use Modules\Core\Models\MenuItem;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseMenuItemExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'role_reference' => 'role_reference',
                'label' => 'label',
                'parent_reference' => 'menu_item_reference',
                'icon' => 'icon',
                'route_name' => 'route_name',
                'permission_name' => 'permission_name',
                'is_active' => 'is_active',
                'sys_module_reference' => 'sys_module_reference',
                'url_pattern' => 'url_pattern',
                'route_params' => 'route_params',
                'is_custom' => 'is_custom',
                'reference' => 'reference',
            ];
        } else {
            return [
                'ordre' => __('Core::menuItem.ordre'),
                'role_reference' => __('PkgAutorisation::role.singular'),
                'label' => __('Core::menuItem.label'),
                'parent_reference' => __('Core::menuItem.singular'),
                'icon' => __('Core::menuItem.icon'),
                'route_name' => __('Core::menuItem.route_name'),
                'permission_name' => __('Core::menuItem.permission_name'),
                'is_active' => __('Core::menuItem.is_active'),
                'sys_module_reference' => __('Core::sysModule.singular'),
                'url_pattern' => __('Core::menuItem.url_pattern'),
                'route_params' => __('Core::menuItem.route_params'),
                'is_custom' => __('Core::menuItem.is_custom'),
                'reference' => __('Core::msg.reference'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($menuItem) {
            return [
                'ordre' => (string) $menuItem->ordre,
                'role_reference' => $menuItem->role?->reference,
                'label' => $menuItem->label,
                'menu_item_reference' => $menuItem->parent?->reference,
                'icon' => $menuItem->icon,
                'route_name' => $menuItem->route_name,
                'permission_name' => $menuItem->permission_name,
                'is_active' => $menuItem->is_active ? '1' : '0',
                'sys_module_reference' => $menuItem->sysModule?->reference,
                'url_pattern' => $menuItem->url_pattern,
                'route_params' => $menuItem->route_params,
                'is_custom' => $menuItem->is_custom ? '1' : '0',
                'reference' => $menuItem->reference,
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
