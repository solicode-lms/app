<?php

namespace Tests\Unit\PkgCreationProjet\Mvp;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Modules\PkgCompetences\Models\CritereEvaluation;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Tests\TestCase;

class MobilisationUaBaremesUnitTest extends TestCase
{
    public function test_before_create_rules_applies_fallback_baremes_4_and_2_when_total_is_zero(): void
    {
        $service = new MobilisationUaService();

        $data = [
            'bareme_evaluation_prototype' => 0,
            'bareme_evaluation_projet' => 0,
        ];
        $service->beforeCreateRules($data);

        $this->assertSame(4, $data['bareme_evaluation_prototype']);
        $this->assertSame(2, $data['bareme_evaluation_projet']);
    }

    public function test_before_create_rules_preserves_custom_baremes_when_positive(): void
    {
        $service = new MobilisationUaService();

        $data = [
            'bareme_evaluation_prototype' => 6,
            'bareme_evaluation_projet' => 4,
        ];
        $service->beforeCreateRules($data);

        $this->assertSame(6, $data['bareme_evaluation_prototype']);
        $this->assertSame(4, $data['bareme_evaluation_projet']);
    }

    public function test_build_ua_defaults_payload_computes_criteria_and_fallback_without_db(): void
    {
        $service = new MobilisationUaService();

        $uaVide = new UniteApprentissage(['code' => 'UA-1', 'nom' => 'UA Sans Critère']);
        $uaVide->setRelation('critereEvaluations', new EloquentCollection());

        $payloadVide = $service->buildUaDefaultsPayload($uaVide);
        $this->assertSame(4, $payloadVide['bareme_evaluation_prototype']);
        $this->assertSame(2, $payloadVide['bareme_evaluation_projet']);
        $this->assertSame('', $payloadVide['criteres_evaluation_prototype']);
        $this->assertSame('', $payloadVide['criteres_evaluation_projet']);

        $n2 = new PhaseEvaluation(['code' => 'N2']);
        $n3 = new PhaseEvaluation(['code' => 'N3']);

        $c1 = new CritereEvaluation(['intitule' => 'Critère Proto', 'bareme' => 5]);
        $c1->setRelation('phaseEvaluation', $n2);
        $c2 = new CritereEvaluation(['intitule' => 'Critère Projet', 'bareme' => 3]);
        $c2->setRelation('phaseEvaluation', $n3);

        $uaAvecCriteres = new UniteApprentissage(['code' => 'UA-2', 'nom' => 'UA Avec Critères']);
        $uaAvecCriteres->setRelation('critereEvaluations', new EloquentCollection([$c1, $c2]));

        $payload = $service->buildUaDefaultsPayload($uaAvecCriteres);
        $this->assertEquals(5, $payload['bareme_evaluation_prototype']);
        $this->assertEquals(3, $payload['bareme_evaluation_projet']);
        $this->assertSame('<ul><li>Critère Proto</li></ul>', $payload['criteres_evaluation_prototype']);
        $this->assertSame('<ul><li>Critère Projet</li></ul>', $payload['criteres_evaluation_projet']);
    }

    public function test_mobilisation_ua_to_string_returns_ua_label_or_empty(): void
    {
        $mobSansUa = new MobilisationUa();
        $this->assertSame('', (string) $mobSansUa);

        $ua = new UniteApprentissage(['code' => 'UA-3', 'nom' => 'Modélisation']);
        $mobAvecUa = new MobilisationUa();
        $mobAvecUa->setRelation('uniteApprentissage', $ua);

        $this->assertSame((string) $ua, (string) $mobAvecUa);
    }
}
