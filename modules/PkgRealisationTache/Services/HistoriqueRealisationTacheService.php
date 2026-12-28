<?php

namespace Modules\PkgRealisationTache\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Utils\DateUtil;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\Base\BaseHistoriqueRealisationTacheService;

/**
 * Service métier HistoriqueRealisationTache — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class HistoriqueRealisationTacheService extends BaseHistoriqueRealisationTacheService
{
    /**
     * Restreint l'accès aux entrées d'historique selon les droits sur la RealisationTache parente.
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if (!$user || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::ADMIN, 'root']))) {
            return $query;
        }

        $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $isEvaluateur = $user->hasRole(Role::EVALUATEUR_ROLE);
        $isApprenant = $user->hasRole(Role::APPRENANT_ROLE);

        if (!$isFormateur && !$isEvaluateur && !$isApprenant) {
            return parent::applyOwnershipScope($query);
        }

        return $query->whereHas('realisationTache', function (Builder $rtQuery) use ($user, $isFormateur, $isEvaluateur, $isApprenant) {
            $rtQuery->where(function (Builder $scoped) use ($user, $isFormateur, $isEvaluateur, $isApprenant) {
                $first = true;
                $addScope = static function (string $relation, \Closure $callback) use ($scoped, &$first): void {
                    $method = $first ? 'whereHas' : 'orWhereHas';
                    $first = false;
                    $scoped->{$method}($relation, $callback);
                };

                if ($isFormateur) {
                    $addScope('realisationProjet.affectationProjet.projet.formateur', static function (Builder $q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
                }

                if ($isEvaluateur || $isFormateur) {
                    $addScope('realisationProjet.affectationProjet.evaluateurs', static function (Builder $q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
                }

                if ($isApprenant) {
                    $addScope('realisationProjet.apprenant', static function (Builder $q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
                }
            });
        });
    }

    /**
     * Impose un `realisation_tache_id` explicite dans l'index : aucune entrée globale n'est exposée hors contexte.
     *
     * @param array<string, mixed> $params
     */
    protected function scopeIndexQuery(Builder $query, array $params): void
    {
        $realisationTacheId = (int) ($params['filters']['realisation_tache_id'] ?? 0);
        if ($realisationTacheId <= 0) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where($this->model->getTable() . '.realisation_tache_id', $realisationTacheId);
    }

    /**
     * Vérifie si l'utilisateur authentifié a le droit de consulter cette entrée d'historique.
     */
    public function canAccessItem(HistoriqueRealisationTache $item): bool
    {
        if (!$this->shouldScopeByOwnership()) {
            return true;
        }

        return $this->model::withScope(
            fn () => $this->applyOwnershipScope(
                $this->model->newQuery()->whereKey($item->getKey())
            )->exists()
        );
    }

    /**
     * Initialise uniquement le filtre léger `user_id` scopé sur la réalisation de tâche courante.
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $realisationTacheId = (int) (request()->query('realisation_tache_id') ?? request()->input('filters.realisation_tache_id') ?? 0);
        $userIds = $realisationTacheId > 0
            ? $this->model::withScope(
                fn () => $this->applyOwnershipScope($this->model->newQuery())
                    ->where('realisation_tache_id', $realisationTacheId)
                    ->whereNotNull('user_id')
                    ->distinct()
                    ->pluck('user_id')
                    ->all()
            )
            : [];

        $users = !empty($userIds)
            ? User::query()->whereIn('id', $userIds)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgAutorisation::user.plural'),
            'user_id',
            User::class,
            'name',
            $users
        );
    }
    /**
     * Sérialise une entrée d'historique avec les champs formatés pour le rendu Alpine V3 sans XSS.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);

        $dateModification = $item->dateModification
            ? Carbon::parse($item->dateModification)
            : null;

        $data['dateModification_humain'] = $dateModification?->diffForHumans();
        $data['dateModification_tooltip'] = $dateModification?->format('Y-m-d H:i:s');

        $rawChangement = (string) ($item->changement ?? '');
        $normalized = preg_replace('/<\s*\/?\s*br\s*\/?\s*>/i', "\n", $rawChangement) ?? $rawChangement;
        $lines = array_values(array_filter(
            array_map(
                static fn (string $line): string => trim(strip_tags(html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
                explode("\n", $normalized)
            ),
            static fn (string $line): bool => $line !== ''
        ));

        $data['changement_lines'] = $lines;
        $data['changement_text'] = implode("\n", $lines);

        return $data;
    }

    /**
     * Enregistrer les changements effectués sur un objet RealisationTache.
     *
     * @param RealisationTache $realisationTache
     * @param array<string, mixed> $nouveauxChamps
     * @return void
     */
    public function enregistrerChangement(RealisationTache $realisationTache, array $nouveauxChamps): void
    {
        $champsModifies = [];
        $fillable = array_flip($realisationTache->getFillable());
        $excluded = ['note' => true, 'reference' => true];

        foreach ($nouveauxChamps as $champ => $nouvelleValeur) {
            if (!isset($fillable[$champ]) || isset($excluded[$champ]) || (!is_scalar($nouvelleValeur) && $nouvelleValeur !== null)) {
                continue;
            }

            $ancienneValeur = $realisationTache->$champ ?? null;

            if (DateUtil::estDateOuDateTime($ancienneValeur) || DateUtil::estDateOuDateTime($nouvelleValeur)) {
                $ancienneFormatee = DateUtil::formatterDate($ancienneValeur);
                $nouvelleFormatee = DateUtil::formatterDate($nouvelleValeur);

                if ($ancienneFormatee !== $nouvelleFormatee) {
                    $champsModifies[$champ] = $nouvelleValeur;
                }
            } else {
                if ($ancienneValeur != $nouvelleValeur) {
                    $champsModifies[$champ] = $nouvelleValeur;
                }
            }
        }

        if (!empty($champsModifies)) {
            $isFeedback = isset($champsModifies['remarques_formateur']);

            $changement = collect($champsModifies)
                ->map(function ($value, $key) use ($realisationTache) {
                    $label = ucfirst(__("PkgRealisationTache::realisationTache.$key"));

                    if (isset($realisationTache->manyToOne)) {
                        foreach ($realisationTache->manyToOne as $relationName => $relationData) {
                            if (array_key_exists('foreign_key', $relationData) && $relationData['foreign_key'] === $key) {
                                $modelClass = $relationData['model'];
                                $nouvelObjet = $modelClass::find($value);
                                if ($nouvelObjet) {
                                    return "$label : " . $nouvelObjet->__toString();
                                }
                            }
                        }
                    }

                    return "$label : " . (is_scalar($value) ? $value : json_encode($value));
                })
                ->implode(' </br> ');

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $realisationTache->id,
                'dateModification' => now(),
                'changement' => $changement,
                'user_id' => Auth::user()?->id,
                'isFeedback' => $isFeedback,
            ]);

            if ($isFeedback) {
                $userId = $realisationTache->realisationProjet?->apprenant?->user_id;

                if ($userId) {
                    $tacheTitre = $realisationTache->tache?->titre ?? 'Tâche';
                    (new NotificationService())->sendNotification(
                        $userId,
                        'Feedback sur :' . $tacheTitre,
                        'Le formateur a ajouté un feedback sur votre tâche "' . $tacheTitre . '".',
                        [
                            'lien' => route('realisationTaches.index', [
                                'contextKey' => 'realisationTache.index',
                                'modal' => 'edit',
                                'id' => $realisationTache->id,
                            ]),
                            'realisationTache' => $realisationTache->id,
                        ],
                        NotificationType::FEEDBACK_FORMATEUR->value
                    );
                }
            }
        }
    }

    /**
     * Vérifie si un utilisateur a enregistré au moins un changement de tâche sur une plage horaire.
     */
    public function hasUserActivityBetween(int $userId, Carbon $start, Carbon $end): bool
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->whereBetween('dateModification', [$start, $end])
            ->exists();
    }
}

