<?php
// Gapp v3



namespace Modules\PkgAbsences\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service de base généré par Gapp pour l'entité PresenceTacheAbsence.
 *
 * @gapp-version V3
 */
class BasePresenceTacheAbsenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour PresenceTacheAbsence.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'presence_id',
        'realisation_tache_id',
        'ancien_etat_realisation_tache_id',
    ];

    protected array $index_with_relations = ['presence', 'realisationTache', 'ancienEtatRealisationTache.sysColor'];
    protected array $manyToOneMeta = ['presence' => 'id', 'realisationTache' => 'id', 'ancienEtatRealisationTache' => 'nom'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'presence_id',
        'realisation_tache_id',
        'ancien_etat_realisation_tache_id',
    ];

    protected array $inlineFieldTypes = [
        'presence_id' => 'select',
        'realisation_tache_id' => 'select',
        'ancien_etat_realisation_tache_id' => 'select',
    ];

    /**
     * Constructeur de BasePresenceTacheAbsenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new PresenceTacheAbsence());
        $this->title = __('PkgAbsences::presenceTacheAbsence.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $presenceService = new PresenceService();
        $presenceIds = $this->getAvailableFilterValues('presence_id');
        $presences = $presenceService->getByIds($presenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAbsences::presence.plural'),
            'presence_id',
            Presence::class,
            'id',
            $presences
        );

        $realisationTacheService = new RealisationTacheService();
        $realisationTacheIds = $this->getAvailableFilterValues('realisation_tache_id');
        $realisationTaches = $realisationTacheService->getByIds($realisationTacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::realisationTache.plural'),
            'realisation_tache_id',
            RealisationTache::class,
            'id',
            $realisationTaches
        );

        $etatRealisationTacheService = new EtatRealisationTacheService();
        $etatRealisationTacheIds = $this->getAvailableFilterValues('ancien_etat_realisation_tache_id');
        $etatRealisationTaches = $etatRealisationTacheService->getByIds($etatRealisationTacheIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgRealisationTache::etatRealisationTache.plural'),
            'ancien_etat_realisation_tache_id',
            EtatRealisationTache::class,
            'nom',
            $etatRealisationTaches
        );
    }
}
