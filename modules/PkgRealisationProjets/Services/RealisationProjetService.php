<?php

namespace Modules\PkgRealisationProjets\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\LivrablesRealisation;
use Modules\PkgRealisationProjets\Services\Base\BaseRealisationProjetService;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetActionsTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetCalculTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetCrudTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetGetterTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetJobTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetStatsTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetWidgetAmorcageDetailTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetWidgetAmorcagePresenceTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetWidgetAmorcageTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetWidgetGatingStatusTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetWidgetGatingTrait;
use Modules\PkgRealisationProjets\Services\Traits\RealisationProjet\RealisationProjetWidgetTrvsTrait;

/**
 * Service métier RealisationProjet — architecture V3 (Base3Service / V1CompatibilityTrait) et traits métier.
 *
 * @gapp-version V3
 */
class RealisationProjetService extends BaseRealisationProjetService
{
    use RealisationProjetGetterTrait;
    use RealisationProjetCrudTrait;
    use RealisationProjetJobTrait;
    use RealisationProjetStatsTrait;
    use RealisationProjetActionsTrait;
    use RealisationProjetCalculTrait;
    use RealisationProjetWidgetAmorcagePresenceTrait;
    use RealisationProjetWidgetAmorcageDetailTrait;
    use RealisationProjetWidgetAmorcageTrait;
    use RealisationProjetWidgetGatingStatusTrait;
    use RealisationProjetWidgetGatingTrait;
    use RealisationProjetWidgetTrvsTrait;

    protected array $index_with_relations = [
        'affectationProjet.groupe',
        'affectationProjet.projet.sessionFormation',
        'affectationProjet.projet.livrables.natureLivrable',
        'affectationProjet.projet.resources',
        'apprenant',
        'livrablesRealisations.livrable.natureLivrable',
        'etatsRealisationProjet.sysColor',
    ];

    /** @var array<int, int> */
    protected array $uaProjetCountsByRp = [];

    /** @var array<int, int> */
    protected array $uaPrototypeCountsByRp = [];

    /**
     * Précharge en lot le nombre d'évaluations UA (Projet et Prototype) par réalisation de projet.
     */
    public function paginateStateless(
        array $params = [],
        int $perPage = 0,
        array $withCount = [],
        array $columns = ['*']
    ): LengthAwarePaginator {
        $paginator = parent::paginateStateless($params, $perPage, $withCount, $columns);
        $rpIds = $paginator->getCollection()->pluck('id')->filter()->map(static fn ($id) => (int) $id)->values()->all();

        $this->uaProjetCountsByRp = [];
        $this->uaPrototypeCountsByRp = [];

        if (!empty($rpIds)) {
            $this->uaProjetCountsByRp = DB::table('realisation_ua_projets as uap')
                ->join('realisation_taches as rt', 'rt.id', '=', 'uap.realisation_tache_id')
                ->whereIn('rt.realisation_projet_id', $rpIds)
                ->groupBy('rt.realisation_projet_id')
                ->selectRaw('rt.realisation_projet_id as rp_id, COUNT(*) as aggregate_count')
                ->pluck('aggregate_count', 'rp_id')
                ->map(static fn ($count) => (int) $count)
                ->all();

            $this->uaPrototypeCountsByRp = DB::table('realisation_ua_prototypes as uap')
                ->join('realisation_taches as rt', 'rt.id', '=', 'uap.realisation_tache_id')
                ->whereIn('rt.realisation_projet_id', $rpIds)
                ->groupBy('rt.realisation_projet_id')
                ->selectRaw('rt.realisation_projet_id as rp_id, COUNT(*) as aggregate_count')
                ->pluck('aggregate_count', 'rp_id')
                ->map(static fn ($count) => (int) $count)
                ->all();
        }

        return $paginator;
    }

    /**
     * Trie par défaut par note_cache décroissante.
     */
    public function defaultSort($query)
    {
        return $query->orderBy('note_cache', 'desc');
    }

    /**
     * Scopage multi-rôles stateless :
     * - Formateur : réalisations des projets qu'il encadre (`affectationProjet.projet.formateur.user`).
     * - Apprenant : réalisations des apprenants de son groupe (ou ses réalisations à défaut de groupe).
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']);
        if (!$user || $isAdmin) {
            return $query;
        }

        if ($user->hasRole(Role::FORMATEUR_ROLE)) {
            return $query->whereHas('affectationProjet.projet.formateur', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        if ($user->hasRole(Role::EVALUATEUR_ROLE)) {
            return $query->whereHas('evaluationRealisationProjets.evaluateur', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        if ($user->hasRole(Role::APPRENANT_ROLE)) {
            $apprenant = Apprenant::where('user_id', $user->id)->first();
            if ($apprenant && $apprenant->groupes()->exists()) {
                return $query->whereHas('apprenant.groupes.apprenants', function (Builder $q) use ($apprenant) {
                    $q->where('apprenants.id', $apprenant->id);
                });
            }

            return $query->whereHas('apprenant', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        return parent::applyOwnershipScope($query);
    }

    /**
     * Retourne les collections `affectationProjets` et `apprenants` scopées au rôle connecté.
     *
     * @return array{affectationProjets: \Illuminate\Support\Collection, apprenants: \Illuminate\Support\Collection}
     */
    public function getScopedSelectCollections(): array
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']);

        if ($user && !$isAdmin && $user->hasRole(Role::FORMATEUR_ROLE)) {
            $formateurId = Formateur::where('user_id', $user->id)->value('id');
            return [
                'affectationProjets' => $formateurId
                    ? app(AffectationProjetService::class)->getAffectationProjetsByFormateurId($formateurId)
                    : collect(),
                'apprenants' => $formateurId
                    ? app(FormateurService::class)->getApprenants($formateurId)
                    : collect(),
            ];
        }

        if ($user && !$isAdmin && $user->hasRole(Role::APPRENANT_ROLE)) {
            $apprenantId = Apprenant::where('user_id', $user->id)->value('id');
            return [
                'affectationProjets' => $apprenantId
                    ? app(AffectationProjetService::class)->getAffectationProjetsByApprenantId($apprenantId)
                    : collect(),
                'apprenants' => $apprenantId
                    ? app(ApprenantService::class)->getApprenantsDeGroupe($apprenantId)
                    : collect(),
            ];
        }

        return [
            'affectationProjets' => AffectationProjet::all(),
            'apprenants' => Apprenant::all(),
        ];
    }

    /**
     * Sérialise la carte affectation/projet, la progression, la note recalibrée et les livrables pour gapp-ui V3.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'affectationProjet.groupe',
            'affectationProjet.projet.sessionFormation',
            'affectationProjet.projet.livrables.natureLivrable',
            'affectationProjet.projet.resources',
            'apprenant',
            'livrablesRealisations.livrable.natureLivrable',
            'etatsRealisationProjet.sysColor',
        ]);

        $data = parent::serializeItem($item);

        $affectation = $item->affectationProjet;
        $projet = $affectation?->projet;
        $etat = $item->etatsRealisationProjet;

        $deadlineRaw = $affectation?->date_fin ?? $item->date_fin;
        $deadlineHuman = $deadlineRaw ? Carbon::parse($deadlineRaw)->diffForHumans() : null;
        $deadlineFormatted = $deadlineRaw ? Carbon::parse($deadlineRaw)->format('d/m/Y H:i') : null;

        $validation = (float) ($item->progression_validation_cache ?? 0);
        $execution = (float) ($item->progression_execution_cache ?? 0);
        $nonValide = max(0, round($execution - $validation, 2));

        $note = $item->note_cache !== null ? (float) $item->note_cache : null;
        $bareme = (float) ($item->bareme_cache ?? 0);
        $echelle = $affectation?->echelle_note_cible ? (int) $affectation->echelle_note_cible : null;
        $noteSurEchelle = ($bareme > 0 && $echelle > 0 && method_exists($item, 'calculerNoteAvecEchelle'))
            ? $item->calculerNoteAvecEchelle()
            : null;
        $pourcentage = $bareme > 0 ? round(((float) ($note ?? 0)) / $bareme * 100, 2) : null;

        $livrablesRealisesCollection = $item->livrablesRealisations ?? collect();
        $livrablesRealisesIds = $livrablesRealisesCollection->pluck('livrable_id')->filter()->all();
        $livrablesAttendus = $projet?->livrables ?? collect();

        $livrablesRealises = $livrablesRealisesCollection->map(function ($lr) {
            $livrable = $lr->livrable;
            $titre1 = (string) ($livrable?->titre ?? '');
            $titre2 = (string) ($lr->titre ?? 'Livrable');
            $lien = (string) ($lr->lien ?? '');
            $devUrl = method_exists($lr, 'getGithubDevUrl')
                ? $lr->getGithubDevUrl()
                : $this->resolveGithubDevUrl($lien);

            return [
                'id' => (int) $lr->id,
                'titre' => $titre1 !== '' ? $titre1 : $titre2,
                'sous_titre' => $this->normalizeLabel($titre1) !== $this->normalizeLabel($titre2) ? $titre2 : null,
                'lien' => $lien,
                'dev_url' => $devUrl,
                'icon' => $this->resolveLivrableIcon($livrable?->natureLivrable?->nom ?? ''),
            ];
        })->values()->all();

        $livrablesManquants = $livrablesAttendus
            ->filter(static fn ($liv) => !in_array($liv->id, $livrablesRealisesIds, true))
            ->map(fn ($liv) => [
                'id' => (int) $liv->id,
                'titre' => (string) ($liv->titre ?? 'Livrable'),
                'icon' => $this->resolveLivrableIcon($liv->natureLivrable?->nom ?? ''),
            ])
            ->values()
            ->all();

        $resources = ($projet?->resources ?? collect())->map(static function ($res) {
            $lien = (string) ($res->lien ?? '');
            return [
                'id' => (int) $res->id,
                'nom' => (string) ($res->nom ?? basename($lien)),
                'lien' => $lien,
                'is_url' => Str::startsWith($lien, ['http://', 'https://']),
            ];
        })->values()->all();

        $travailHtml = (string) ($projet?->travail_a_faire ?? '');
        $criteresHtml = (string) ($projet?->critere_de_travail ?? '');

        $data['affectation_label'] = $affectation ? trim((string) $affectation) : '—';
        $data['apprenant_label'] = $item->apprenant ? trim((string) $item->apprenant) : '—';
        $data['deadline'] = $deadlineFormatted;
        $data['deadline_human'] = $deadlineHuman;
        $data['updated_at_human'] = $item->updated_at ? $item->updated_at->diffForHumans() : null;
        $data['etat_badge'] = [
            'code' => $etat?->code,
            'titre' => $etat?->titre ?? $etat?->code ?? '—',
            'hex' => $etat?->sysColor?->hex ?? '#6c757d',
        ];
        $data['progression'] = [
            'validation' => $validation,
            'execution' => $execution,
            'non_valide' => $nonValide,
        ];
        $data['note_summary'] = [
            'note' => $note,
            'bareme' => $bareme,
            'echelle' => $echelle,
            'note_sur_echelle' => $noteSurEchelle,
            'pourcentage' => $pourcentage,
        ];
        $data['livrables_realises'] = $livrablesRealises;
        $data['livrables_manquants'] = $livrablesManquants;
        $user = Auth::user();
        $activeRoleService = app(ActiveRoleService::class);
        $canIndexLivrables = $user instanceof User
            && $activeRoleService->uiCan($user, 'index-livrablesRealisation');
        $canMutateLivrables = $user instanceof User && (
            $activeRoleService->uiCan($user, 'create-livrablesRealisation')
            || $activeRoleService->uiCan($user, 'edit-livrablesRealisation')
        );
        $isPrivilegedLivrablesManager = $user instanceof User
            && $activeRoleService->hasActiveUiRole($user, [
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                'root',
            ]);
        $isOwnerApprenant = $user instanceof User
            && (int) ($item->apprenant?->user_id) === (int) $user->id;
        $data['can_manage_livrables'] = $canIndexLivrables
            && ($isPrivilegedLivrablesManager || ($isOwnerApprenant && $canMutateLivrables));
        $rpId = (int) $item->getKey();
        $data['realisation_ua_projets_count'] = array_key_exists($rpId, $this->uaProjetCountsByRp)
            ? $this->uaProjetCountsByRp[$rpId]
            : (int) DB::table('realisation_ua_projets as uap')
                ->join('realisation_taches as rt', 'rt.id', '=', 'uap.realisation_tache_id')
                ->where('rt.realisation_projet_id', $rpId)
                ->count();
        $data['realisation_ua_prototypes_count'] = array_key_exists($rpId, $this->uaPrototypeCountsByRp)
            ? $this->uaPrototypeCountsByRp[$rpId]
            : (int) DB::table('realisation_ua_prototypes as uap')
                ->join('realisation_taches as rt', 'rt.id', '=', 'uap.realisation_tache_id')
                ->where('rt.realisation_projet_id', $rpId)
                ->count();

        $data['realisation_taches_url'] = Route::has('realisationTaches.index')
            ? route('realisationTaches.index') . '?filters[realisation_projet_id]=' . $item->id
            : null;
        $data['projet_card'] = [
            'titre' => (string) ($projet?->titre ?: $data['affectation_label']),
            'session_titre' => $projet?->sessionFormation?->titre,
            'travail_a_faire' => Str::of($travailHtml)->stripTags()->trim()->isNotEmpty() ? $travailHtml : null,
            'critere_de_travail' => Str::of($criteresHtml)->stripTags()->trim()->isNotEmpty() ? $criteresHtml : null,
            'resources' => $resources,
            'deadline' => $deadlineFormatted,
            'deadline_human' => $deadlineHuman,
            'apprenant_label' => $data['apprenant_label'],
        ];

        return $data;
    }

    protected function resolveLivrableIcon(string $natureNom): string
    {
        return [
            'code' => 'fas fa-code',
            'rapport' => 'fas fa-file-alt',
            'présentation' => 'fas fa-chalkboard',
            'documentation' => 'fas fa-book',
            'prototype' => 'fas fa-cube',
            'vidéo' => 'fas fa-video',
            'diagramme' => 'fas fa-project-diagram',
            'test' => 'fas fa-vial',
        ][mb_strtolower(trim($natureNom))] ?? 'fas fa-file';
    }

    protected function normalizeLabel(string $value): string
    {
        $clean = mb_strtolower($value);
        $clean = preg_replace('/\s+/', '', $clean) ?? $clean;
        $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $clean);
        if (is_string($translit)) {
            $clean = $translit;
        }

        return preg_replace('/[^a-z0-9]/', '', $clean) ?? $clean;
    }

    protected function resolveGithubDevUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }
        $trimmed = trim($url);
        if (!preg_match('#^(https?://)?(www\.)?github\.com(/.*)?$#i', $trimmed)) {
            return null;
        }
        if (!preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://' . $trimmed;
        }

        return preg_replace('#^https?://(www\.)?github\.com#i', 'https://github.dev', $trimmed);
    }
}
