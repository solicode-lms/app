<?php

namespace Modules\PkgGapp\App\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\Core\Models\YamlRecord;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\App\Providers\Base\BasePkgGappServiceProvider;
use Modules\PkgGapp\Services\FicheIaDirectiveService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;
use Modules\PkgGapp\Services\VsDirectives\PendingGenerationService;

class PkgGappServiceProvider extends BasePkgGappServiceProvider
{
    private const GAPP_YAML_ENTITIES = [
        'catalogueDirective',
        'gappPackage',
        'gappEntity',
        'gappAttribute',
        'gappRelation',
        'gappAppliedDirective',
        'gappMixin',
        'ficheIaDirective',
    ];

    public function register()
    {
        parent::register();

        $this->app->singleton(YamlGappRepository::class, static fn () => new YamlGappRepository());
        $this->app->singleton(FicheIaDirectiveService::class);
        $this->app->singleton(PendingGenerationService::class);
    }

    public function boot()
    {
        parent::boot();

        // Autoriser nativement les rôles `root` et `gapp` (et `admin` sur les 7 CRUDs existants hors FicheIaDirective).
        Gate::before(function ($user, string $ability, array $arguments = []) {
            if (!$user instanceof User) {
                return null;
            }

            $isGappOrRoot = $user->hasAnyRole(['root', Role::GAPP_ROLE]);
            $isAdmin = $user->hasRole(Role::ADMIN_ROLE);
            if (!$isGappOrRoot && !$isAdmin) {
                return null;
            }

            foreach (self::GAPP_YAML_ENTITIES as $entity) {
                if (str_ends_with($ability, "-{$entity}")) {
                    if ($entity === 'ficheIaDirective' && !$isGappOrRoot) {
                        return null;
                    }
                    return true;
                }
            }

            $target = $arguments[0] ?? null;
            if (
                $target instanceof YamlRecord
                && in_array($target->getTable(), self::GAPP_YAML_ENTITIES, true)
                && in_array($ability, ['view', 'update', 'delete'], true)
            ) {
                if ($target->getTable() === 'ficheIaDirective' && !$isGappOrRoot) {
                    return null;
                }
                return true;
            }

            return null;
        });
    }
}
