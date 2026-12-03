<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Exports\Base;

use Modules\PkgAbsences\Models\EmploiTemp;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseEmploiTempExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'titre' => 'titre',
                'date_debut' => 'date_debut',
                'date_fin' => 'date_fin',
                'formateur_reference' => 'formateur_reference',
                'annee_formation_reference' => 'annee_formation_reference',
                'remarque' => 'remarque',
                'est_actif' => 'est_actif',
                'gestion_automatique_absence' => 'gestion_automatique_absence',
            ];
        } else {
            return [
                'reference' => __('Core::msg.reference'),
                'titre' => __('PkgAbsences::emploiTemp.titre'),
                'date_debut' => __('PkgAbsences::emploiTemp.date_debut'),
                'date_fin' => __('PkgAbsences::emploiTemp.date_fin'),
                'formateur_reference' => __('PkgFormation::formateur.singular'),
                'annee_formation_reference' => __('PkgFormation::anneeFormation.singular'),
                'remarque' => __('PkgAbsences::emploiTemp.remarque'),
                'est_actif' => __('PkgAbsences::emploiTemp.est_actif'),
                'gestion_automatique_absence' => __('PkgAbsences::emploiTemp.gestion_automatique_absence'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($emploiTemp) {
            return [
                'reference' => $emploiTemp->reference,
                'titre' => $emploiTemp->titre,
                'date_debut' => $emploiTemp->date_debut,
                'date_fin' => $emploiTemp->date_fin,
                'formateur_reference' => $emploiTemp->formateur?->reference,
                'annee_formation_reference' => $emploiTemp->anneeFormation?->reference,
                'remarque' => $emploiTemp->remarque,
                'est_actif' => $emploiTemp->est_actif ? '1' : '0',
                'gestion_automatique_absence' => $emploiTemp->gestion_automatique_absence ? '1' : '0',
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
