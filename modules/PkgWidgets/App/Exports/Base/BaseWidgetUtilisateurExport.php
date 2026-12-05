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
 * Export Excel/CSV généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
            return ['ordre', 'user_reference', 'widget_reference', 'titre', 'sous_titre', 'visible'];
        }

        return [
            __('PkgWidgets::widgetUtilisateur.ordre'),
            __('PkgAutorisation::user.singular'),
            __('PkgWidgets::widget.singular'),
            __('PkgWidgets::widgetUtilisateur.titre'),
            __('PkgWidgets::widgetUtilisateur.sous_titre'),
            __('PkgWidgets::widgetUtilisateur.visible'),
        ];
    }

    public function collection()
    {
        return $this->data->map(static function ($item) {
            return [
                'ordre' => (string) $item->ordre,
                'user_reference' => $item->user?->reference,
                'widget_reference' => $item->widget?->reference,
                'titre' => $item->titre,
                'sous_titre' => $item->sous_titre,
                'visible' => $item->visible ? '1' : '0',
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
            'font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => '4F81BD']],
        ]);
    }
}
