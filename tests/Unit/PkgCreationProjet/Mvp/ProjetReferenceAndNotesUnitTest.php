<?php

namespace Tests\Unit\PkgCreationProjet\Mvp;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use Modules\PkgCreationProjet\Models\Livrable;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Formateur;
use Tests\TestCase;

class ProjetReferenceAndNotesUnitTest extends TestCase
{
    public function test_projet_generate_reference_with_and_without_formateur(): void
    {
        $projetSansFormateur = new Projet(['titre' => 'Projet Alpha']);
        $this->assertSame('Projet Alpha', $projetSansFormateur->generateReference());

        $formateur = new Formateur(['reference' => 'FORM-42']);
        $projetAvecFormateur = new Projet(['titre' => 'Projet Alpha']);
        $projetAvecFormateur->setRelation('formateur', $formateur);

        $this->assertSame('Projet Alpha-FORM-42', $projetAvecFormateur->generateReference());
    }

    public function test_projet_total_notes_attribute_sums_taches_notes(): void
    {
        $hasMany = Mockery::mock(HasMany::class);
        $hasMany->shouldReceive('sum')->once()->with('note')->andReturn(18.5);

        $projet = new class(['titre' => 'Projet Notes']) extends Projet {
            public HasMany $mockedTachesRelation;

            public function taches(): HasMany
            {
                return $this->mockedTachesRelation;
            }
        };
        $projet->mockedTachesRelation = $hasMany;

        $this->assertSame(18.5, $projet->total_notes);
    }

    public function test_livrable_generate_reference_uses_projet_reference_and_titre(): void
    {
        $projet = new Projet(['reference' => 'PRJ-2026']);
        $livrable = new Livrable(['titre' => 'Code source']);
        $livrable->setRelation('projet', $projet);

        $this->assertSame('PRJ-2026-Code source', $livrable->generateReference());
    }
}
