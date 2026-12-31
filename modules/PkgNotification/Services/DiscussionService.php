<?php

namespace Modules\PkgNotification\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\Concerns\HasChatTypingTrait;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgBlog\Models\Article;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgNotification\App\Enums\DiscussionStatutEnum;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgNotification\Services\Base\BaseDiscussionService;
use Modules\PkgNotification\Services\Traits\Discussion\DiscussionStatsTrait;
use Modules\PkgSessions\Models\SessionFormation;
use Symfony\Component\Yaml\Yaml;

/**
 * Service métier générique de gestion des fils de discussion sur tout objet/aspect autorisé.
 *
 * @gapp-version V3
 */
class DiscussionService extends BaseDiscussionService
{
    use HasChatTypingTrait;
    use DiscussionStatsTrait;

    /**
     * Registre des cibles polymorphiques autorisées et de leurs aspects par défaut.
     *
     * @var array<string, array{class: class-string<Model>, alias: string, label: string, roles: array<int, string>, aspects: array<int, array{id: string, label: string}>}>
     */
    public const ALLOWED_TARGETS = [
        'session_formation' => [
            'class' => SessionFormation::class,
            'alias' => 'session_formation',
            'label' => 'Session de formation',
            'roles' => [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'],
            'aspects' => [
                ['id' => 'session', 'label' => 'Aspect global de la session'],
                ['id' => 'programme', 'label' => 'Objectifs & Programme'],
                ['id' => 'prototype', 'label' => 'Prototype'],
                ['id' => 'projet', 'label' => 'Projet'],
                ['id' => 'calendrier', 'label' => 'Calendrier & Dates'],
                ['id' => 'reunion', 'label' => 'Demande de réunion'],
                ['id' => 'autre', 'label' => 'Autre aspect'],
            ],
        ],
        'unite_apprentissage' => [
            'class' => UniteApprentissage::class,
            'alias' => 'unite_apprentissage',
            'label' => 'Unité d’apprentissage (UA)',
            'roles' => [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'],
            'aspects' => [
                ['id' => 'ua', 'label' => 'Unité d’apprentissage (UA)'],
                ['id' => 'programme', 'label' => 'Alignement & Compétences'],
                ['id' => 'autre', 'label' => 'Autre aspect'],
            ],
        ],
        'chapitre' => [
            'class' => Chapitre::class,
            'alias' => 'chapitre',
            'label' => 'Tutoriel (Chapitre)',
            'roles' => [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'],
            'aspects' => [
                ['id' => 'tutoriel', 'label' => 'Tutoriel'],
                ['id' => 'lecture', 'label' => 'Relecture (V2)'],
                ['id' => 'realisation', 'label' => 'Réalisation manuelle (V3)'],
                ['id' => 'autre', 'label' => 'Autre aspect'],
            ],
        ],
        'article' => [
            'class' => Article::class,
            'alias' => 'article',
            'label' => 'Article',
            'roles' => [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'],
            'aspects' => [
                ['id' => 'general', 'label' => 'Général'],
                ['id' => 'contenu', 'label' => 'Contenu'],
            ],
        ],
    ];

    protected array $index_with_relations = ['user'];

    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        $this->fieldsFilterable[] = [
            'label' => __('Statut'),
            'field' => 'statut',
            'type' => 'Select',
            'placeholder' => __('Tous statuts'),
            'options' => DiscussionStatutEnum::options(),
        ];
    }

    /**
     * Résout un alias ou FQCN vers sa définition de cible autorisée (statique ou directive Gapp `discussions`).
     *
     * @return array{class: class-string<Model>, alias: string, label: string, roles: array<int, string>, aspects: array<int, array{id: string, label: string}>}|null
     */
    public function resolveTargetConfig(?string $type): ?array
    {
        $clean = trim((string) $type);
        if ($clean === '') {
            return null;
        }

        if (isset(self::ALLOWED_TARGETS[$clean])) {
            return $this->mergeDiscussableAttributesFromYaml(self::ALLOWED_TARGETS[$clean]);
        }

        foreach (self::ALLOWED_TARGETS as $cfg) {
            if ($cfg['class'] === $clean || class_basename($cfg['class']) === $clean) {
                return $this->mergeDiscussableAttributesFromYaml($cfg);
            }
        }

        return $this->resolveDynamicGappTargetConfig($clean);
    }

    /**
     * Enrichit la liste des aspects d'une cible avec les attributs marqués `discussable: true` dans `gapp/entities/`.
     *
     * @param  array{class: class-string<Model>, alias: string, label: string, roles: array<int, string>, aspects: array<int, array{id: string, label: string}>}  $cfg
     * @return array{class: class-string<Model>, alias: string, label: string, roles: array<int, string>, aspects: array<int, array{id: string, label: string}>}
     */
    protected function mergeDiscussableAttributesFromYaml(array $cfg): array
    {
        if (!preg_match('/^Modules\\\\([^\\\\]+)\\\\Models\\\\([^\\\\]+)$/', $cfg['class'], $m)) {
            return $cfg;
        }

        $yamlPath = base_path("gapp/entities/{$m[1]}/{$m[2]}.yaml");
        if (!is_file($yamlPath)) {
            return $cfg;
        }

        try {
            $parsed = Yaml::parseFile($yamlPath);
        } catch (\Throwable) {
            return $cfg;
        }

        $attributes = is_array($parsed['attributes'] ?? null) ? $parsed['attributes'] : [];
        $existingIds = array_column($cfg['aspects'], 'id');

        foreach ($attributes as $attrName => $attrDirs) {
            if (is_array($attrDirs) && !empty($attrDirs['discussable']) && !in_array((string) $attrName, $existingIds, true)) {
                $cfg['aspects'][] = [
                    'id' => (string) $attrName,
                    'label' => ucfirst(str_replace('_', ' ', (string) $attrName)),
                ];
                $existingIds[] = (string) $attrName;
            }
        }

        return $cfg;
    }

    /**
     * Permet d'autoriser dynamiquement toute entité activant `entity.discussions` ou `attribute.discussable` dans `gapp/entities/`.
     *
     * @return array{class: class-string<Model>, alias: string, label: string, roles: array<int, string>, aspects: array<int, array{id: string, label: string}>}|null
     */
    protected function resolveDynamicGappTargetConfig(string $type): ?array
    {
        if (!class_exists($type) || !is_subclass_of($type, Model::class)) {
            return null;
        }

        if (!preg_match('/^Modules\\\\([^\\\\]+)\\\\Models\\\\([^\\\\]+)$/', $type, $m)) {
            return null;
        }

        $yamlPath = base_path("gapp/entities/{$m[1]}/{$m[2]}.yaml");
        if (!is_file($yamlPath)) {
            return null;
        }

        try {
            $parsed = Yaml::parseFile($yamlPath);
        } catch (\Throwable) {
            return null;
        }

        $discussionsCfg = $parsed['entity']['discussions'] ?? null;
        $attributes = is_array($parsed['attributes'] ?? null) ? $parsed['attributes'] : [];
        $hasDiscussableAttr = false;
        foreach ($attributes as $attrDirs) {
            if (is_array($attrDirs) && !empty($attrDirs['discussable'])) {
                $hasDiscussableAttr = true;
                break;
            }
        }

        $enabled = is_bool($discussionsCfg)
            ? $discussionsCfg
            : (is_array($discussionsCfg)
                ? (bool) ($discussionsCfg['enabled'] ?? true)
                : $hasDiscussableAttr);

        if (!$enabled) {
            return null;
        }

        $rawAspects = is_array($discussionsCfg) && !empty($discussionsCfg['aspects'])
            ? (array) $discussionsCfg['aspects']
            : ['general'];

        $aspects = array_map(
            static fn ($a) => is_array($a)
                ? ['id' => (string) ($a['id'] ?? 'general'), 'label' => (string) ($a['label'] ?? $a['id'] ?? 'Général')]
                : ['id' => (string) $a, 'label' => ucfirst(str_replace('_', ' ', (string) $a))],
            $rawAspects
        );

        return $this->mergeDiscussableAttributesFromYaml([
            'class' => $type,
            'alias' => Str::snake($m[2]),
            'label' => $m[2],
            'roles' => [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'],
            'aspects' => $aspects,
        ]);
    }

    /**
     * Vérifie que l'utilisateur a le droit d'accéder à la discussion.
     *
     * @throws AuthorizationException
     */
    public function assertCanAccessDiscussion(Discussion $discussion, ?User $user): void
    {
        $this->assertUserAuthenticated($user);

        $cfg = $this->resolveTargetConfig($discussion->discussable_type);
        $allowedRoles = $cfg['roles'] ?? [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'];

        if (!$user->hasAnyRole($allowedRoles)) {
            throw new AuthorizationException(__('Vous n’êtes pas autorisé à accéder à cette discussion.'));
        }
    }

    /**
     * Vérifie que l'utilisateur a le droit d'accéder à une cible polymorphique donnée.
     *
     * @throws AuthorizationException
     */
    public function assertCanAccessTarget(string $type, ?User $user): array
    {
        $this->assertUserAuthenticated($user);

        $cfg = $this->resolveTargetConfig($type);
        if (!$cfg) {
            throw new AuthorizationException(__('Type d’objet non autorisé pour la discussion.'));
        }

        if (!$user->hasAnyRole($cfg['roles'])) {
            throw new AuthorizationException(__('Vous n’êtes pas autorisé à discuter sur cet objet.'));
        }

        return $cfg;
    }

    /**
     * @throws AuthorizationException
     */
    protected function assertUserAuthenticated(?User $user): void
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if (!session()->has('impersonated_by_id') && $user->must_change_password) {
            throw new AuthorizationException(__('Vous devez changer votre mot de passe avant d’accéder à l’application.'));
        }
    }

    /**
     * Retourne la charge complète du workspace `<x-ui.discussion-panel>` pour un contexte et/ou objet.
     *
     * @return array<string, mixed>
     * @throws AuthorizationException
     */
    public function getWorkspacePayload(
        ?string $contextType,
        ?int $contextId,
        ?string $discussableType,
        ?int $discussableId,
        User $user
    ): array {
        $contextCfg = $contextType ? $this->assertCanAccessTarget($contextType, $user) : null;
        $targetCfg = $discussableType ? $this->assertCanAccessTarget($discussableType, $user) : $contextCfg;

        if (!$targetCfg) {
            $this->assertUserAuthenticated($user);
            if (!$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
                throw new AuthorizationException(__('Accès non autorisé aux discussions.'));
            }
        }

        $resolvedContextClass = $contextCfg['class'] ?? null;
        $resolvedTargetClass = $targetCfg['class'] ?? null;

        $targetOptions = $this->buildContextualTargetOptions($resolvedContextClass, $contextId, $resolvedTargetClass, $discussableId);
        $discussions = $this->queryWorkspaceDiscussions(
            $resolvedContextClass,
            $contextId,
            $resolvedTargetClass,
            $discussableId,
            $targetOptions
        );

        $serializedThreads = $discussions
            ->map(fn (Discussion $d) => $this->serializeDiscussionSummary($d, $user))
            ->values()
            ->all();

        $aspectsCollection = collect($targetCfg['aspects'] ?? [['id' => 'general', 'label' => __('Général')]]);
        if (in_array($resolvedContextClass ?? $resolvedTargetClass, [SessionFormation::class, UniteApprentissage::class, Chapitre::class], true)) {
            $aspectsCollection = $aspectsCollection
                ->merge(self::ALLOWED_TARGETS['unite_apprentissage']['aspects'])
                ->merge(self::ALLOWED_TARGETS['chapitre']['aspects']);
        }
        $allAspects = $aspectsCollection
            ->unique('id')
            ->values()
            ->all();

        return [
            'context' => [
                'type' => $resolvedContextClass,
                'alias' => $contextCfg['alias'] ?? null,
                'id' => $contextId,
                'label' => $this->resolveEntityLabel($resolvedContextClass, $contextId),
            ],
            'default_target' => [
                'type' => $resolvedTargetClass ?? $resolvedContextClass,
                'alias' => $targetCfg['alias'] ?? ($contextCfg['alias'] ?? null),
                'id' => $discussableId ?? $contextId,
                'label' => $this->resolveEntityLabel($resolvedTargetClass ?? $resolvedContextClass, $discussableId ?? $contextId),
            ],
            'target_options' => $targetOptions,
            'aspect_options' => $allAspects,
            'statut_options' => DiscussionStatutEnum::options(),
            'discussions' => $serializedThreads,
        ];
    }

    /**
     * Crée un nouveau fil de discussion contextuel (et optionnellement son premier message).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws AuthorizationException
     * @throws BlException
     */
    public function createContextualDiscussion(array $data, User $user): array
    {
        $targetCfg = $this->assertCanAccessTarget((string) ($data['discussable_type'] ?? ''), $user);
        $targetId = (int) ($data['discussable_id'] ?? 0);
        if ($targetId <= 0 || !$targetCfg['class']::query()->whereKey($targetId)->exists()) {
            throw new BlException(__('L’objet ciblé pour la discussion est introuvable.'));
        }

        $contextClass = null;
        $contextId = !empty($data['context_id']) ? (int) $data['context_id'] : null;
        if (!empty($data['context_type'])) {
            $ctxCfg = $this->assertCanAccessTarget((string) $data['context_type'], $user);
            $contextClass = $ctxCfg['class'];
        }

        $aspect = trim((string) ($data['aspect'] ?? 'general')) ?: 'general';
        $statut = trim((string) ($data['statut'] ?? DiscussionStatutEnum::OUVERTE->value));
        if (!DiscussionStatutEnum::tryFrom($statut)) {
            $statut = DiscussionStatutEnum::OUVERTE->value;
        }

        $discussion = Discussion::create([
            'reference' => 'DISC-' . Str::upper(Str::random(10)),
            'discussable_type' => $targetCfg['class'],
            'discussable_id' => $targetId,
            'context_type' => $contextClass,
            'context_id' => $contextId,
            'aspect' => Str::limit($aspect, 50, ''),
            'titre' => trim((string) ($data['titre'] ?? __('Nouvelle discussion'))),
            'statut' => $statut,
            'reunion_demandee_at' => $statut === DiscussionStatutEnum::REUNION_DEMANDEE->value ? now() : null,
            'user_id' => (int) $user->id,
        ]);

        $premierMessage = trim((string) ($data['premier_message'] ?? ''));
        if ($premierMessage !== '') {
            app(DiscussionMessageService::class)->createMessage($discussion, $user, $premierMessage);
        }

        $discussion->loadCount('discussionMessages')->load(['user', 'discussionMessages' => static fn ($q) => $q->latest('id')->limit(1)]);

        return $this->serializeDiscussionSummary($discussion, $user);
    }

    /**
     * Met à jour le statut d'une discussion (auteur ou Admin-Formateur/Admin/Root).
     *
     * @return array<string, mixed>
     * @throws AuthorizationException
     * @throws BlException
     */
    public function updateStatut(Discussion $discussion, string $statut, User $user): array
    {
        $this->assertCanAccessDiscussion($discussion, $user);

        $isManager = $user->hasAnyRole([Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        if (!$isManager && (int) $discussion->user_id !== (int) $user->id) {
            throw new AuthorizationException(__('Seul l’auteur ou un Admin-Formateur peut modifier le statut de cette discussion.'));
        }

        $enum = DiscussionStatutEnum::tryFrom($statut);
        if (!$enum) {
            throw new BlException(__('Statut de discussion invalide.'));
        }

        $discussion->statut = $enum->value;
        if ($enum === DiscussionStatutEnum::REUNION_DEMANDEE && !$discussion->reunion_demandee_at) {
            $discussion->reunion_demandee_at = now();
        }
        $discussion->save();

        $discussion->loadCount('discussionMessages')->load(['user']);

        return $this->serializeDiscussionSummary($discussion, $user);
    }

    /**
     * Retourne le nombre de discussions ouvertes par ID de SessionFormation (session + UAs + tutos rattachés).
     *
     * @param array<int, int> $sessionIds
     * @return array<int, int>
     */
    public function countOpenDiscussionsForSessionIds(array $sessionIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $sessionIds))));
        if (empty($ids)) {
            return [];
        }

        $openStatuts = [
            DiscussionStatutEnum::OUVERTE->value,
            DiscussionStatutEnum::EN_DISCUSSION->value,
            DiscussionStatutEnum::REUNION_DEMANDEE->value,
        ];

        $rows = Discussion::query()
            ->whereIn('statut', $openStatuts)
            ->where(static function ($q) use ($ids) {
                $q->where(static function ($sub) use ($ids) {
                    $sub->where('discussable_type', SessionFormation::class)
                        ->whereIn('discussable_id', $ids);
                })->orWhere(static function ($sub) use ($ids) {
                    $sub->where('context_type', SessionFormation::class)
                        ->whereIn('context_id', $ids);
                });
            })
            ->get(['id', 'discussable_type', 'discussable_id', 'context_type', 'context_id']);

        $counts = array_fill_keys($ids, 0);
        foreach ($rows as $row) {
            $sid = ($row->context_type === SessionFormation::class && $row->context_id)
                ? (int) $row->context_id
                : (int) $row->discussable_id;
            if (array_key_exists($sid, $counts)) {
                $counts[$sid]++;
            }
        }

        return $counts;
    }

    /**
     * @param array<int, array<string, mixed>> $targetOptions
     * @return Collection<int, Discussion>
     */
    protected function queryWorkspaceDiscussions(
        ?string $contextClass,
        ?int $contextId,
        ?string $targetClass,
        ?int $targetId,
        array $targetOptions
    ): Collection {
        $query = Discussion::query()
            ->with(['user', 'discussionMessages' => static fn ($q) => $q->latest('id')->limit(1)])
            ->withCount('discussionMessages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($contextClass && $contextId) {
            $uaIds = collect($targetOptions)->where('type', UniteApprentissage::class)->pluck('id')->all();
            $chapIds = collect($targetOptions)->where('type', Chapitre::class)->pluck('id')->all();

            $query->where(static function ($q) use ($contextClass, $contextId, $uaIds, $chapIds) {
                $q->where(static function ($sub) use ($contextClass, $contextId) {
                    $sub->where('context_type', $contextClass)->where('context_id', $contextId);
                })->orWhere(static function ($sub) use ($contextClass, $contextId) {
                    $sub->where('discussable_type', $contextClass)->where('discussable_id', $contextId);
                });

                if (!empty($uaIds)) {
                    $q->orWhere(static function ($sub) use ($uaIds) {
                        $sub->where('discussable_type', UniteApprentissage::class)->whereIn('discussable_id', $uaIds);
                    });
                }
                if (!empty($chapIds)) {
                    $q->orWhere(static function ($sub) use ($chapIds) {
                        $sub->where('discussable_type', Chapitre::class)->whereIn('discussable_id', $chapIds);
                    });
                }
            });
        } elseif ($targetClass && $targetId) {
            $query->where('discussable_type', $targetClass)->where('discussable_id', $targetId);
        }

        return $query->limit(100)->get();
    }

    /**
     * @return array<int, array{type: string, alias: string, id: int, group: string, label: string}>
     */
    protected function buildContextualTargetOptions(
        ?string $contextClass,
        ?int $contextId,
        ?string $targetClass,
        ?int $targetId
    ): array {
        $options = [];

        if ($contextClass === SessionFormation::class && $contextId) {
            $session = SessionFormation::with([
                'alignementUas.uniteApprentissage.chapitres' => static fn ($q) => $q->orderBy('ordre')->orderBy('id'),
            ])->find($contextId);

            if ($session) {
                $options[] = [
                    'type' => SessionFormation::class,
                    'alias' => 'session_formation',
                    'id' => (int) $session->id,
                    'group' => __('Session'),
                    'label' => 'Session : ' . trim((string) ($session->titre ?: $session->code ?: ('#' . $session->id))),
                ];

                $seenUas = [];
                $seenChaps = [];
                foreach ($session->alignementUas as $alignement) {
                    $ua = $alignement->uniteApprentissage;
                    if (!$ua || isset($seenUas[$ua->id])) {
                        continue;
                    }
                    $seenUas[$ua->id] = true;
                    $options[] = [
                        'type' => UniteApprentissage::class,
                        'alias' => 'unite_apprentissage',
                        'id' => (int) $ua->id,
                        'group' => __('Unités d’apprentissage (UA)'),
                        'label' => 'UA : ' . trim((string) (($ua->code ? $ua->code . ' — ' : '') . $ua->nom)),
                    ];

                    foreach ($ua->chapitres as $chapitre) {
                        if (isset($seenChaps[$chapitre->id])) {
                            continue;
                        }
                        $seenChaps[$chapitre->id] = true;
                        $options[] = [
                            'type' => Chapitre::class,
                            'alias' => 'chapitre',
                            'id' => (int) $chapitre->id,
                            'group' => __('Tutoriels (Chapitres)'),
                            'label' => 'Tuto : ' . trim((string) (($chapitre->code ? $chapitre->code . ' — ' : '') . $chapitre->nom)),
                        ];
                    }
                }
            }

            return $options;
        }

        if ($targetClass && $targetId) {
            $cfg = $this->resolveTargetConfig($targetClass);
            $options[] = [
                'type' => $targetClass,
                'alias' => $cfg['alias'] ?? Str::snake(class_basename($targetClass)),
                'id' => $targetId,
                'group' => $cfg['label'] ?? class_basename($targetClass),
                'label' => $this->resolveEntityLabel($targetClass, $targetId) ?? (class_basename($targetClass) . ' #' . $targetId),
            ];
        }

        return $options;
    }

    protected function resolveEntityLabel(?string $class, ?int $id): ?string
    {
        if (!$class || !$id || !class_exists($class)) {
            return null;
        }

        $model = $class::query()->find($id);
        if (!$model) {
            return null;
        }

        return trim((string) ($model->titre ?? $model->nom ?? $model->code ?? (string) $model)) ?: (class_basename($class) . ' #' . $id);
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeDiscussionSummary(Discussion $discussion, User $currentUser): array
    {
        $statutEnum = DiscussionStatutEnum::tryFrom((string) $discussion->statut) ?? DiscussionStatutEnum::OUVERTE;
        $lastMessage = $discussion->relationLoaded('discussionMessages')
            ? $discussion->discussionMessages->first()
            : null;
        $dateParts = $this->formatChatDateParts($lastMessage?->created_at ?? $discussion->updated_at ?? $discussion->created_at);
        $isManager = $currentUser->hasAnyRole([Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);

        return [
            'id' => (int) $discussion->id,
            'titre' => (string) $discussion->titre,
            'aspect' => (string) $discussion->aspect,
            'aspect_label' => ucfirst(str_replace('_', ' ', (string) $discussion->aspect)),
            'statut' => $statutEnum->value,
            'statut_label' => $statutEnum->label(),
            'statut_badge_class' => $statutEnum->badgeClass(),
            'is_open' => $statutEnum->isOpen(),
            'discussable_type' => (string) $discussion->discussable_type,
            'discussable_short' => class_basename((string) $discussion->discussable_type),
            'discussable_id' => (int) $discussion->discussable_id,
            'target_label' => $this->resolveEntityLabel($discussion->discussable_type, (int) $discussion->discussable_id),
            'author_name' => $this->resolveChatDisplayName($discussion->user),
            'messages_count' => (int) ($discussion->discussion_messages_count ?? 0),
            'last_preview' => $lastMessage ? Str::limit((string) $lastMessage->contenu, 80) : '',
            'last_date_label' => $dateParts['date_label'],
            'last_time_label' => $dateParts['time_label'],
            'can_change_statut' => $isManager || (int) $discussion->user_id === (int) $currentUser->id,
        ];
    }
}
