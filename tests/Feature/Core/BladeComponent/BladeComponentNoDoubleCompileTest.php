<?php

namespace Tests\Feature\Core\BladeComponent;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Tests\TestCase;

class BladeComponentNoDoubleCompileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::share('errors', new ViewErrorBag());
        Component::flushCache();
    }

    protected function tearDown(): void
    {
        Component::flushCache();

        parent::tearDown();
    }

    private function makeInMemoryTache(array $attributes = []): Tache
    {
        $tache = new Tache(array_merge([
            'titre' => 'Tache par defaut',
            'priorite' => 1,
            'is_live_coding_task' => false,
            'seuil_live_coding' => 75,
        ], $attributes));

        $projet = new Projet(['titre' => 'Projet Memoire']);
        $tache->setRelation('projet', $projet);
        $tache->setRelation('equipeProjet', null);
        $tache->setRelation('chapitre', null);
        $tache->setRelation('phaseEvaluation', null);
        $tache->setRelation('mobilisationUa', null);

        return $tache;
    }

    /**
     * @return array<int, string>
     */
    private function listCompiledBladeTemplates(): array
    {
        $compiledDir = config('view.compiled');
        if (!is_string($compiledDir) || !is_dir($compiledDir)) {
            return [];
        }

        $files = glob($compiledDir . DIRECTORY_SEPARATOR . '*.blade.php');

        return is_array($files) ? $files : [];
    }

    public function test_form_field_default_slot_does_not_double_compile_or_execute_ssti(): void
    {
        $this->assertFalse(View::exists('PkgCreationTache::tache.custom.forms.chapitre_id'));

        $tache = $this->makeInMemoryTache();
        $payload = "Chapitre @forelse @php(throw new \\RuntimeException('SSTI')) {{ 1 + 1 }}";

        $before = $this->listCompiledBladeTemplates();

        $html = Blade::render(
            <<<'BLADE'
<x-form-field :defined_vars="get_defined_vars()" :entity="$tache" field="chapitre_id" :bulkEdit="false">
    <select name="chapitre_id">
        <option value="1">{{ $payload }}</option>
    </select>
</x-form-field>
BLADE,
            ['tache' => $tache, 'payload' => $payload],
            deleteCachedView: true
        );

        $after = $this->listCompiledBladeTemplates();

        $this->assertStringContainsString('<select name="chapitre_id">', $html);
        $this->assertStringContainsString('@forelse', $html);
        $this->assertStringContainsString('{{ 1 + 1 }}', $html);
        $this->assertStringContainsString('@php(throw new \RuntimeException(&#039;SSTI&#039;))', $html);
        $this->assertStringNotContainsString('>Chapitre @forelse  2<', $html);
        $this->assertSame([], array_values(array_diff($after, $before)));
    }

    public function test_form_field_existing_partial_renders_without_recompiling(): void
    {
        $this->assertTrue(View::exists('PkgCreationTache::tache.custom.forms.seuil_live_coding'));

        $tache = $this->makeInMemoryTache(['seuil_live_coding' => 75]);

        $before = $this->listCompiledBladeTemplates();

        $html = Blade::render(
            <<<'BLADE'
<x-form-field :defined_vars="get_defined_vars()" :entity="$tache" field="seuil_live_coding" :bulkEdit="false">
    <div>Slot par defaut ignore</div>
</x-form-field>
BLADE,
            ['tache' => $tache],
            deleteCachedView: true
        );

        $after = $this->listCompiledBladeTemplates();

        $this->assertStringContainsString('id="container_seuil_live_coding"', $html);
        $this->assertStringContainsString('name="seuil_live_coding"', $html);
        $this->assertStringContainsString('value="75"', $html);
        $this->assertStringNotContainsString('Slot par defaut ignore', $html);
        $this->assertSame([], array_values(array_diff($after, $before)));
    }

    public function test_field_default_slot_and_existing_partial_do_not_double_compile(): void
    {
        $this->assertFalse(View::exists('PkgCreationTache::tache.custom.fields.priorite'));
        $this->assertTrue(View::exists('PkgCreationTache::tache.custom.fields.titre'));

        $payload = "Titre @forelse @php(throw new \\RuntimeException('SSTI')) {{ 2 + 2 }}";
        $tache = $this->makeInMemoryTache(['titre' => $payload]);

        $before = $this->listCompiledBladeTemplates();

        $defaultSlotHtml = Blade::render(
            <<<'BLADE'
<x-field :entity="$tache" field="priorite">
    <span class="custom-default-cell">{{ $payload }}</span>
</x-field>
BLADE,
            ['tache' => $tache, 'payload' => $payload],
            deleteCachedView: true
        );

        $partialHtml = Blade::render(
            <<<'BLADE'
<x-field :entity="$tache" field="titre">
    <span>Fallback titre</span>
</x-field>
BLADE,
            ['tache' => $tache],
            deleteCachedView: true
        );

        $after = $this->listCompiledBladeTemplates();

        $this->assertStringContainsString('custom-default-cell', $defaultSlotHtml);
        $this->assertStringContainsString('@forelse', $defaultSlotHtml);
        $this->assertStringContainsString('{{ 2 + 2 }}', $defaultSlotHtml);
        $this->assertStringNotContainsString(' 4<', $defaultSlotHtml);

        $this->assertStringContainsString('tache-card', $partialHtml);
        $this->assertStringContainsString('@forelse', $partialHtml);
        $this->assertStringContainsString('{{ 2 + 2 }}', $partialHtml);
        $this->assertStringContainsString('Projet Memoire', $partialHtml);
        $this->assertStringNotContainsString('Fallback titre', $partialHtml);
        $this->assertSame([], array_values(array_diff($after, $before)));
    }

    public function test_action_button_default_slot_does_not_double_compile(): void
    {
        $this->assertFalse(View::exists('PkgCreationTache::tache.custom.actions.edit'));

        $tache = $this->makeInMemoryTache();
        $titlePayload = "Action @forelse @php(throw new \\RuntimeException('SSTI')) {{ 3 + 3 }}";

        $before = $this->listCompiledBladeTemplates();

        $html = Blade::render(
            <<<'BLADE'
<x-action-button :entity="$tache" actionName="edit">
    <a href="#edit" title="{{ $titlePayload }}" class="btn btn-sm btn-default">Editer</a>
</x-action-button>
BLADE,
            ['tache' => $tache, 'titlePayload' => $titlePayload],
            deleteCachedView: true
        );

        $after = $this->listCompiledBladeTemplates();

        $this->assertStringContainsString('class="btn btn-sm btn-default"', $html);
        $this->assertStringContainsString('@forelse', $html);
        $this->assertStringContainsString('{{ 3 + 3 }}', $html);
        $this->assertStringNotContainsString(' 6"', $html);
        $this->assertSame([], array_values(array_diff($after, $before)));
    }

    public function test_rendering_components_creates_no_temporary_blade_files_in_storage_views(): void
    {
        $tache = $this->makeInMemoryTache([
            'titre' => 'Tache @forelse {{ 4 + 4 }}',
            'seuil_live_coding' => 60,
        ]);

        $before = $this->listCompiledBladeTemplates();

        Blade::render(
            <<<'BLADE'
<x-form-field :defined_vars="get_defined_vars()" :entity="$tache" field="chapitre_id" :bulkEdit="false">
    <input type="text" value="{{ $tache->titre }}">
</x-form-field>
<x-form-field :defined_vars="get_defined_vars()" :entity="$tache" field="seuil_live_coding" :bulkEdit="false">
    <input type="number" value="60">
</x-form-field>
<x-field :entity="$tache" field="priorite">
    <span>{{ $tache->titre }}</span>
</x-field>
<x-field :entity="$tache" field="titre">
    <span>Fallback</span>
</x-field>
<x-action-button :entity="$tache" actionName="edit">
    <a href="#edit" title="{{ $tache->titre }}">Edit</a>
</x-action-button>
BLADE,
            ['tache' => $tache],
            deleteCachedView: true
        );

        $after = $this->listCompiledBladeTemplates();

        $this->assertSame(
            [],
            array_values(array_diff($after, $before)),
            'Aucun fichier temporaire *.blade.php ne doit etre cree dans storage/framework/views/.'
        );
    }
}
