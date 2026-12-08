<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Exports\Base;

use Modules\PkgWidgets\Models\SnapshotIndicateurRecherche;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BaseSnapshotIndicateurRechercheExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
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
                'code_indicateur' => 'code_indicateur',
                'widget_reference' => 'widget_reference',
                'periode_label' => 'periode_label',
                'date_capture' => 'date_capture',
                'valeur_calculee' => 'valeur_calculee',
                'donnees_detail_json' => 'donnees_detail_json',
                'taille_echantillon' => 'taille_echantillon',
                'regle_appliquee' => 'regle_appliquee',
                'etat_donnee' => 'etat_donnee',
                'annee_formation_reference' => 'annee_formation_reference',
                'filiere_reference' => 'filiere_reference',
                'groupe_reference' => 'groupe_reference',
                'projet_reference' => 'projet_reference',
            ];
        } else {
            return [
                'reference' => __('Core::msg.reference'),
                'code_indicateur' => __('PkgWidgets::snapshotIndicateurRecherche.code_indicateur'),
                'widget_reference' => __('PkgWidgets::snapshotIndicateurRecherche.widget_reference'),
                'periode_label' => __('PkgWidgets::snapshotIndicateurRecherche.periode_label'),
                'date_capture' => __('PkgWidgets::snapshotIndicateurRecherche.date_capture'),
                'valeur_calculee' => __('PkgWidgets::snapshotIndicateurRecherche.valeur_calculee'),
                'donnees_detail_json' => __('PkgWidgets::snapshotIndicateurRecherche.donnees_detail_json'),
                'taille_echantillon' => __('PkgWidgets::snapshotIndicateurRecherche.taille_echantillon'),
                'regle_appliquee' => __('PkgWidgets::snapshotIndicateurRecherche.regle_appliquee'),
                'etat_donnee' => __('PkgWidgets::snapshotIndicateurRecherche.etat_donnee'),
                'annee_formation_reference' => __('PkgFormation::anneeFormation.singular'),
                'filiere_reference' => __('PkgFormation::filiere.singular'),
                'groupe_reference' => __('PkgApprenants::groupe.singular'),
                'projet_reference' => __('PkgCreationProjet::projet.singular'),
            ];
        }
    }

    /**
     * Prépare les données à exporter
     */
    public function collection()
    {
        return $this->data->map(function ($snapshotIndicateurRecherche) {
            return [
                'reference' => $snapshotIndicateurRecherche->reference,
                'code_indicateur' => $snapshotIndicateurRecherche->code_indicateur,
                'widget_reference' => $snapshotIndicateurRecherche->widget_reference,
                'periode_label' => $snapshotIndicateurRecherche->periode_label,
                'date_capture' => $snapshotIndicateurRecherche->date_capture,
                'valeur_calculee' => $snapshotIndicateurRecherche->valeur_calculee,
                'donnees_detail_json' => $snapshotIndicateurRecherche->donnees_detail_json,
                'taille_echantillon' => (string) $snapshotIndicateurRecherche->taille_echantillon,
                'regle_appliquee' => $snapshotIndicateurRecherche->regle_appliquee,
                'etat_donnee' => $snapshotIndicateurRecherche->etat_donnee,
                'annee_formation_reference' => $snapshotIndicateurRecherche->anneeFormation?->reference,
                'filiere_reference' => $snapshotIndicateurRecherche->filiere?->reference,
                'groupe_reference' => $snapshotIndicateurRecherche->groupe?->reference,
                'projet_reference' => $snapshotIndicateurRecherche->projet?->reference,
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
