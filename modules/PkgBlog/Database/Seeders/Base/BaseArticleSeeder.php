<?php
// Gapp v3

namespace Modules\PkgBlog\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Models\Tag;
use Modules\PkgBlog\Services\ArticleService;

class BaseArticleSeeder extends Seeder
{
    public static int $order = 130;

    /**
     * Permissions V3 associées à chaque fonctionnalité par défaut.
     *
     * @var array<string, array<int, string>>
     */
    protected array $featurePermissions = [
        'Afficher' => ['show', 'getData'],
        'Lecture' => ['index', 'show', 'getData'],
        'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'bulkUpdate', 'getData'],
        'Édition ' => ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'bulkUpdate', 'bulkDelete', 'getData'],
        'Extraction' => ['import', 'export'],
        'Import' => ['import'],
        'Export' => ['export'],
    ];

    public function run(): void
    {
        $this->seedFromCsv();
        $this->addDefaultControllerDomainFeatures();
    }

    public function seedFromCsv(): void
    {
        $filePath = base_path('modules/PkgBlog/Database/data/articles.csv');

        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return;
        }

        $csvFile = fopen($filePath, 'r');
        if (!$csvFile) {
            return;
        }

        $headers = fgetcsv($csvFile);
        if (!$headers) {
            fclose($csvFile);

            return;
        }

        $articleService = new ArticleService();

        while (($data = fgetcsv($csvFile)) !== false) {
            if (count($data) !== count($headers)) {
                continue;
            }

            $row = array_combine($headers, $data);
            if (!$row) {
                continue;
            }

            $categorieId = null;
            if (!empty($row['categorie_reference'])) {
                $categorieId = Categorie::where('reference', $row['categorie_reference'])->value('id');
            }

            $articleData = [
                'titre' => isset($row['titre']) && $row['titre'] !== '' ? $row['titre'] : null,
                'contenu' => isset($row['contenu']) && $row['contenu'] !== '' ? $row['contenu'] : null,
                'est_publie' => isset($row['est_publie']) && $row['est_publie'] !== '' ? (bool) $row['est_publie'] : false,
                'date_publication' => isset($row['date_publication']) && $row['date_publication'] !== '' ? $row['date_publication'] : null,
                'categorie_id' => $categorieId,
                'reference' => $row['reference'] ?? null,
            ];

            $article = !empty($row['reference'])
                ? $articleService->updateOrCreate(['reference' => $row['reference']], $articleData)
                : $articleService->create($articleData);

            if ($article && !empty($row['tags'])) {
                $tagReferences = array_filter(array_map('trim', explode('|', $row['tags'])));
                $tagIds = Tag::whereIn('reference', $tagReferences)->pluck('id')->toArray();

                if (!empty($tagIds)) {
                    $article->tags()->sync($tagIds);
                    $article->touch();
                }
            }
        }

        fclose($csvFile);
    }

    public function addDefaultControllerDomainFeatures(): void
    {
        $moduleSlug = 'PkgBlog';
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            $sysModuleSeeder = new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        $controllerName = 'ArticleController';
        $controllerBaseName = 'article';
        $domainName = 'Article';

        $sysController = SysController::firstOrCreate(
            ['name' => $controllerName],
            [
                'slug' => Str::slug($controllerName),
                'description' => "Controller for $domainName",
                'sys_module_id' => $sysModule->id,
            ]
        );

        $featureDomain = FeatureDomain::firstOrCreate(
            ['slug' => Str::slug($domainName)],
            [
                'name' => $domainName,
                'description' => "Gestion des $domainName",
                'sys_module_id' => $sysModule->id,
            ]
        );

        foreach ($this->featurePermissions as $featureName => $actions) {
            $feature = Feature::firstOrCreate(
                ['name' => "$domainName - $featureName"],
                [
                    'description' => "Feature $featureName for $domainName",
                    'feature_domain_id' => $featureDomain->id,
                ]
            );

            $permissionIds = [];
            foreach ($actions as $action) {
                $permission = Permission::firstOrCreate(
                    ['name' => "$action-$controllerBaseName"],
                    [
                        'guard_name' => 'web',
                        'controller_id' => $sysController->id,
                    ]
                );

                $permissionIds[] = $permission->id;
            }

            $feature->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
