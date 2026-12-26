<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Exports\Base;

use Modules\PkgCompetences\Models\Chapitre;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseChapitreExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'nom' => 'nom',
                'unite_apprentissage_reference' => 'unite_apprentissage_reference',
                'duree_en_heure' => 'duree_en_heure',
                'isOfficiel' => 'isOfficiel',
                'lien' => 'lien',
                'description' => 'description',
                'etape' => 'etape',
                'type_chapitre' => 'type_chapitre',
                'formateur_reference' => 'formateur_reference',
                'reference' => 'reference',
                'is_imitation_ua' => 'is_imitation_ua',
            ];
        } else {
            return [
                'ordre' => __('PkgCompetences::chapitre.ordre'),
                'code' => __('PkgCompetences::chapitre.code'),
                'nom' => __('PkgCompetences::chapitre.nom'),
                'unite_apprentissage_reference' => __('PkgCompetences::uniteApprentissage.singular'),
                'duree_en_heure' => __('PkgCompetences::chapitre.duree_en_heure'),
                'isOfficiel' => __('PkgCompetences::chapitre.isOfficiel'),
                'lien' => __('PkgCompetences::chapitre.lien'),
                'description' => __('PkgCompetences::chapitre.description'),
                'etape' => __('PkgCompetences::chapitre.etape'),
                'type_chapitre' => __('PkgCompetences::chapitre.type_chapitre'),
                'formateur_reference' => __('PkgFormation::formateur.singular'),
                'reference' => __('Core::msg.reference'),
                'is_imitation_ua' => __('PkgCompetences::chapitre.is_imitation_ua'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($chapitre) {
            return [
                'ordre' => (string) $chapitre->ordre,
                'code' => $chapitre->code,
                'nom' => $chapitre->nom,
                'unite_apprentissage_reference' => $chapitre->uniteApprentissage?->reference,
                'duree_en_heure' => $chapitre->duree_en_heure,
                'isOfficiel' => $chapitre->isOfficiel ? '1' : '0',
                'lien' => $chapitre->lien,
                'description' => $chapitre->description,
                'etape' => (string) $chapitre->etape,
                'type_chapitre' => $chapitre->type_chapitre,
                'formateur_reference' => $chapitre->formateur?->reference,
                'reference' => $chapitre->reference,
                'is_imitation_ua' => $chapitre->is_imitation_ua ? '1' : '0',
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
