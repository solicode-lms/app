<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationUa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\SysColorThemeResolver;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

/**
 * Trait partagé entre RealisationUaProjetService et RealisationUaPrototypeService :
 * filtres en cascade stateless, tri par défaut sans double join et sérialisation ActiveUI.
 */
trait RealisationUaEvaluationFilterTrait
{
    /**
     * Déclare les clés de filtres stateless autorisées sans requêter la BDD.
     *
     * @return array<int, string>
     */
    public function getFilterableFieldNames(): array
    {
        return array_values(array_unique(array_merge(parent::getFilterableFieldNames(), [
            'RealisationTache.RealisationProjet.AffectationProjet.Groupe_id',
            'RealisationTache.RealisationProjet.Affectation_projet_id',
            'RealisationUa.Unite_apprentissage_id',
            'RealisationUa.RealisationMicroCompetence.Apprenant_id',
            'RealisationTache.realisation_projet_id',
            'realisation_tache_id',
        ])));
    }

    /**
     * Initialise les 4 filtres relationnels stateless (Groupe -> AffectationProjet -> UA -> Apprenant).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];
        $user = Auth::user();
        $activeRoleService = app(ActiveRoleService::class);
        $isFormateur = $user instanceof User && $activeRoleService->hasActiveUiRole($user, Role::FORMATEUR_ROLE);
        $isApprenant = $user instanceof User && $activeRoleService->hasActiveUiRole($user, Role::APPRENANT_ROLE);

        $requestFilters = request()->input('filters', []);
        $groupeFilter = $requestFilters['RealisationTache.RealisationProjet.AffectationProjet.Groupe_id'] ?? null;
        $affFilter = $requestFilters['RealisationTache.RealisationProjet.Affectation_projet_id'] ?? null;

        if (($user && $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])) || (!$isFormateur && !$isApprenant) || !empty($groupeFilter)) {
            $groupes = (new GroupeService())->allForSelect();
            $this->fieldsFilterable[] = $this->generateRelationFilter(
                __('PkgApprenants::Groupe.plural'),
                'RealisationTache.RealisationProjet.AffectationProjet.Groupe_id',
                Groupe::class,
                'code',
                'id',
                $groupes,
                "[name='RealisationTache.RealisationProjet.Affectation_projet_id']",
                route('affectationProjets.getData'),
                'groupe_id'
            );
        }

        $affectationService = new AffectationProjetService();
        $affectationProjets = match (true) {
            $isFormateur && $user->formateurs()->first() !== null => $affectationService->getAffectationProjetsByFormateurId($user->formateurs()->first()->id),
            $isApprenant && $user->apprenant !== null => $affectationService->getAffectationProjetsByApprenantId($user->apprenant->id),
            default => AffectationProjet::all(),
        };

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgRealisationProjets::affectationProjet.plural'),
            'RealisationTache.RealisationProjet.Affectation_projet_id',
            AffectationProjet::class,
            'id',
            'id',
            $affectationProjets,
            "[name='RealisationUa.Unite_apprentissage_id']",
            route('uniteApprentissages.getData'),
            'mobilisationUas.projet.affectationProjets.id'
        );

        $affectationProjet = !empty($affFilter) ? $affectationService->find((int) $affFilter) : null;
        if ($affectationProjet && $affectationProjet->projet) {
            $uniteApprentissages = $affectationProjet->projet->mobilisationUas
                ->map(fn ($mobilisation) => $mobilisation->uniteApprentissage)
                ->filter()
                ->unique('id');
        } else {
            $uniteApprentissages = UniteApprentissage::all();
        }

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::uniteApprentissage.plural'),
            'RealisationUa.Unite_apprentissage_id',
            UniteApprentissage::class,
            'nom',
            $uniteApprentissages
        );

        $apprenants = Apprenant::orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::apprenant.plural'),
            'RealisationUa.RealisationMicroCompetence.Apprenant_id',
            Apprenant::class,
            'id',
            'id',
            $apprenants
        );
    }

    /**
     * Trie par défaut par l'ordre de l'Unité d'Apprentissage sans dupliquer les joins.
     */
    public function defaultSort($query)
    {
        $table = $this->model->getTable();
        $joins = collect($query->getQuery()->joins ?? [])->pluck('table')->all();

        if (!in_array('realisation_uas', $joins, true)) {
            $query->join('realisation_uas', "{$table}.realisation_ua_id", '=', 'realisation_uas.id');
        }
        if (!in_array('unite_apprentissages', $joins, true)) {
            $query->join('unite_apprentissages', 'realisation_uas.unite_apprentissage_id', '=', 'unite_apprentissages.id');
        }

        return $query
            ->orderBy('unite_apprentissages.ordre', 'asc')
            ->select("{$table}.*");
    }

    /**
     * Sérialise le contexte pédagogique complet (UA, chapitres, tâches, critères et livrables) pour ActiveUI.
     *
     * @return array<string, mixed>
     */
    protected function buildUaTaskPayload(Model $item): array
    {
        $item->loadMissing([
            'realisationTache.etatRealisationTache.sysColor',
            'realisationTache.tache',
            'realisationTache.realisationProjet.apprenant',
            'realisationTache.realisationProjet.realisationTaches.etatRealisationTache.sysColor',
            'realisationTache.realisationProjet.affectationProjet.projet.formateur',
            'realisationTache.livrablesRealisations.livrable.natureLivrable',
            'realisationTache.livrablesRealisations.livrable.taches',
            'realisationUa.uniteApprentissage.mobilisationUas.taches',
            'realisationUa.realisationChapitres.chapitre',
            'realisationUa.realisationChapitres.etatRealisationChapitre.sysColor',
            'realisationUa.realisationChapitres.realisationTache.tache',
            'realisationUa.realisationChapitres.realisationTache.etatRealisationTache.sysColor',
            'realisationUa.realisationChapitres.realisationTache.etatRealisationTache.workflowTache',
            'realisationUa.realisationMicroCompetence.apprenant',
        ]);

        $rt = $item->realisationTache;
        $realisationProjet = $rt?->realisationProjet;
        $projet = $realisationProjet?->affectationProjet?->projet;
        $ua = $item->realisationUa?->uniteApprentissage;

        $mobilisation = ($projet && $ua)
            ? $ua->mobilisationUas->where('projet_id', $projet->id)->first()
            : null;
        $taches = $mobilisation ? $mobilisation->taches->sortBy('ordre') : collect();

        $chapitresList = ($item->realisationUa?->realisationChapitres ?? collect())
            ->sortBy(fn ($rc) => $rc->realisationTache?->tache?->ordre ?? $rc->chapitre?->ordre ?? 0)
            ->map(function ($rc) {
                $rcRt = $rc->realisationTache;
                $raw = $rcRt?->remarques_formateur;
                $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $raw), ENT_QUOTES, 'UTF-8')) ?? '');
                if ($plain === '' && !empty($rc->commentaire_formateur)) {
                    $raw = $rc->commentaire_formateur;
                    $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $raw), ENT_QUOTES, 'UTF-8')) ?? '');
                }

                $wfCode = $rcRt?->etatRealisationTache?->resolveWorkflowCode();
                $isValidated = $rcRt
                    ? in_array($wfCode, WorkflowTacheEnum::validatedValues(), true)
                    : ($rc->etatRealisationChapitre?->code === 'DONE');
                $sysColor = $rcRt?->etatRealisationTache?->sysColor ?? $rc->etatRealisationChapitre?->sysColor;
                $rawTitle = $rcRt?->tache?->titre ?? $rc->chapitre?->nom ?? 'Tutoriel';

                return [
                    'id' => (int) $rc->id,
                    'tache_id' => $rcRt?->tache_id ? (int) $rcRt->tache_id : null,
                    'realisation_tache_id' => $rcRt?->id ? (int) $rcRt->id : null,
                    'titre' => Tache::formatDisplayTitle($rawTitle),
                    'chapitre_nom' => $rc->chapitre?->nom,
                    'etat_nom' => $rcRt?->etatRealisationTache?->nom ?? $rc->etatRealisationChapitre?->nom ?? 'Non défini',
                    'etat_color' => $sysColor?->hex ?? '#6c757d',
                    'etat_color_slug' => SysColorThemeResolver::resolveSlug($sysColor),
                    'is_validated' => $isValidated,
                    'validation_label' => $isValidated ? 'Validé' : 'Non Validé',
                    'remarque_fixee' => $plain !== '' ? $plain : null,
                    'comment_excerpt' => $plain !== '' ? Str::limit($plain, 220) : null,
                    'comment_html' => $plain !== '' ? $raw : null,
                    'is_live_coding' => (bool) ($rcRt?->is_live_coding ?? false),
                ];
            })
            ->values()
            ->all();

        $projetTachesList = $taches->map(function ($tache) use ($realisationProjet) {
            $taskRt = $realisationProjet?->realisationTaches->where('tache_id', $tache->id)->first();
            $raw = $taskRt?->remarques_formateur;
            $plain = trim(strip_tags((string) $raw));

            return [
                'id' => (int) $tache->id,
                'titre' => (string) $tache->titre,
                'etat_nom' => $taskRt?->etatRealisationTache?->nom ?? 'Non défini',
                'etat_color' => $taskRt?->etatRealisationTache?->sysColor?->hex ?? '#6c757d',
                'comment_excerpt' => $plain !== '' ? Str::limit($plain, 160) : null,
                'comment_html' => $plain !== '' && Str::length($plain) > 160 ? $raw : null,
                'is_live_coding' => (bool) ($taskRt?->is_live_coding ?? false),
            ];
        })->values()->all();

        $user = Auth::user();
        $isFormateur = (bool) ($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['formateur', 'responsable-formation', 'root']));
        $livrables = ($rt?->livrablesRealisations ?? collect())
            ->filter(fn ($lr) => $lr->livrable?->taches?->pluck('id')->contains($rt?->tache_id))
            ->map(function ($lr) use ($isFormateur) {
                $liv = $lr->livrable;
                $formateurOnly = (bool) ($liv?->is_affichable_seulement_par_formateur ?? false);

                return [
                    'id' => (int) $lr->id,
                    'titre' => (string) ($liv?->titre ?? $lr->titre ?? 'Livrable'),
                    'lien' => (!$formateurOnly || $isFormateur) ? $lr->lien : null,
                    'nature' => (string) ($liv?->natureLivrable?->nom ?? ''),
                ];
            })->values()->all();

        $remarquePlain = trim(strip_tags((string) $item->remarque_formateur));

        return [
            'realisation_ua_id' => $item->realisation_ua_id ? (int) $item->realisation_ua_id : null,
            'realisation_tache_id' => $item->realisation_tache_id ? (int) $item->realisation_tache_id : null,
            'ua_label' => (string) ($ua ?? '—'),
            'apprenant_label' => (string) ($realisationProjet?->apprenant ?? ($item->realisationUa?->realisationMicroCompetence?->apprenant ?? 'Non défini')),
            'projet_label' => $projet?->titre ?? 'Non défini',
            'formateur_label' => (string) ($projet?->formateur ?? 'Non défini'),
            'tache_titre' => $rt?->tache?->titre ?? 'Non défini',
            'tache_etat_nom' => $rt?->etatRealisationTache?->nom ?? 'Non défini',
            'tache_etat_color' => $rt?->etatRealisationTache?->sysColor?->hex ?? '#6c757d',
            'remarque_html' => $remarquePlain !== '' ? $item->remarque_formateur : null,
            'chapitres_list' => $chapitresList,
            'projet_taches_list' => $projetTachesList,
            'livrables_realises' => $livrables,
            'mobilisation_bareme_projet' => $mobilisation?->bareme_evaluation_projet,
            'criteres_projet_html' => $mobilisation?->criteres_evaluation_projet,
            'criteres_prototype_html' => $mobilisation?->criteres_evaluation_prototype,
        ];
    }
}
