<?php

namespace Tests\Unit\PkgRealisationTache;

use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use PHPUnit\Framework\TestCase;

class WorkflowTacheEnumTest extends TestCase
{
    public function test_enum_declares_exact_15_canonical_workflow_codes(): void
    {
        $expected = [
            'TODO',
            'PAUSED',
            'IN_PROGRESS',
            'REVISION_NECESSAIRE',
            'READY_FOR_LIVE_CODING',
            'IN_LIVE_CODING',
            'TO_APPROVE',
            'LATE',
            'NOT_VALIDATED',
            'APPROVED',
            'BESOIN_AIDE',
            'A_VALIDER_LIVE_CODING',
            'VALIDE_INTERMEDIAIRE',
            'ABSENT',
            'EN_EVALUATION',
        ];

        $this->assertCount(15, WorkflowTacheEnum::cases());
        $this->assertSame($expected, WorkflowTacheEnum::values());
        $this->assertNull(WorkflowTacheEnum::fromCode('EN_REMEDIATION'));
    }

    public function test_metadata_labels_orders_colors_and_formateur_flags(): void
    {
        $formateurOnly = [];
        foreach (WorkflowTacheEnum::cases() as $case) {
            $this->assertNotSame('', trim($case->label()), "Label manquant pour {$case->value}");
            $this->assertNotSame('', trim($case->description()), "Description manquante pour {$case->value}");
            $this->assertNotSame('', trim($case->defaultColorReference()), "Couleur manquante pour {$case->value}");
            $this->assertGreaterThanOrEqual(1, $case->defaultOrdre());
            $this->assertLessThanOrEqual(15, $case->defaultOrdre());

            if ($case->isEditableOnlyByFormateur()) {
                $formateurOnly[] = $case->value;
            }
        }

        $this->assertSame(
            ['LATE', 'NOT_VALIDATED', 'APPROVED', 'VALIDE_INTERMEDIAIRE', 'EN_EVALUATION'],
            $formateurOnly
        );

        $options = WorkflowTacheEnum::options();
        $this->assertCount(15, $options);
        $this->assertSame('TODO', array_key_first($options));
        $this->assertSame('EN_EVALUATION', array_key_last($options));
    }

    public function test_from_code_handles_normalization_and_invalid_values(): void
    {
        $this->assertSame(WorkflowTacheEnum::IN_PROGRESS, WorkflowTacheEnum::fromCode(' in_progress '));
        $this->assertSame(WorkflowTacheEnum::BESOIN_AIDE, WorkflowTacheEnum::fromCode('BESOIN_AIDE'));
        $this->assertNull(WorkflowTacheEnum::fromCode(null));
        $this->assertNull(WorkflowTacheEnum::fromCode('   '));
        $this->assertNull(WorkflowTacheEnum::fromCode('UNKNOWN_CODE'));
    }

    public function test_semantic_groups_are_consistent_and_only_use_valid_cases(): void
    {
        $all = WorkflowTacheEnum::values();
        $groups = [
            WorkflowTacheEnum::apprenantSelectableValues(),
            WorkflowTacheEnum::activeWorkValues(),
            WorkflowTacheEnum::liveCodingValues(),
            WorkflowTacheEnum::liveCodingActiveValues(),
            WorkflowTacheEnum::validationQueueValues(),
            WorkflowTacheEnum::presentationPendingValues(),
            WorkflowTacheEnum::validatedValues(),
            WorkflowTacheEnum::finalValues(),
            WorkflowTacheEnum::rattrapageValues(),
            WorkflowTacheEnum::blockingValues(),
            WorkflowTacheEnum::excludedFromThresholdValues(),
            WorkflowTacheEnum::excludedFromProgressionValues(),
            WorkflowTacheEnum::completedForProgressionValues(),
            WorkflowTacheEnum::encadrementActiveValues(),
            WorkflowTacheEnum::liveCodingN2PendingValues(),
        ];

        foreach ($groups as $group) {
            $this->assertNotEmpty($group);
            foreach ($group as $code) {
                $this->assertContains($code, $all);
            }
        }

        // File d'évaluation W-04 : TO_APPROVE + EN_EVALUATION uniquement (sans VALIDE_INTERMEDIAIRE)
        $this->assertSame(
            [WorkflowTacheEnum::TO_APPROVE->value, WorkflowTacheEnum::EN_EVALUATION->value],
            WorkflowTacheEnum::validationQueueValues()
        );
        $this->assertNotContains(WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value, WorkflowTacheEnum::validationQueueValues());

        $this->assertTrue(WorkflowTacheEnum::APPROVED->isValidated());
        $this->assertTrue(WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->isValidated());
        $this->assertFalse(WorkflowTacheEnum::TO_APPROVE->isValidated());
        $this->assertTrue(WorkflowTacheEnum::NOT_VALIDATED->isFinal());
        $this->assertTrue(WorkflowTacheEnum::IN_LIVE_CODING->isLiveCoding());
        $this->assertTrue(WorkflowTacheEnum::IN_PROGRESS->isActiveWork());
        $this->assertTrue(WorkflowTacheEnum::TO_APPROVE->isValidationQueue());

        $this->assertSame(
            "'APPROVED', 'VALIDE_INTERMEDIAIRE'",
            WorkflowTacheEnum::toSqlInList([WorkflowTacheEnum::APPROVED, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE])
        );
    }

    public function test_etat_realisation_tache_resolves_enum_from_workflow_code_or_legacy_relation(): void
    {
        $etatWithCode = new EtatRealisationTache();
        $etatWithCode->setRawAttributes(['workflow_code' => WorkflowTacheEnum::BESOIN_AIDE->value], true);

        $this->assertSame(WorkflowTacheEnum::BESOIN_AIDE, $etatWithCode->resolveWorkflowEnum());
        $this->assertSame(WorkflowTacheEnum::BESOIN_AIDE->value, $etatWithCode->resolveWorkflowCode());

        $etatLegacy = new EtatRealisationTache();
        $legacyWorkflow = new WorkflowTache();
        $legacyWorkflow->setRawAttributes(['code' => WorkflowTacheEnum::IN_PROGRESS->value], true);
        $etatLegacy->setRelation('workflowTache', $legacyWorkflow);

        $this->assertSame(WorkflowTacheEnum::IN_PROGRESS, $etatLegacy->resolveWorkflowEnum());
        $this->assertSame(WorkflowTacheEnum::IN_PROGRESS->value, $etatLegacy->resolveWorkflowCode());
    }

    public function test_no_hardcoded_workflow_state_literals_in_core_services_controllers_and_widgets(): void
    {
        $projectRoot = dirname(__DIR__, 3);
        $scanDirs = [
            $projectRoot . '/modules/PkgRealisationTache/Services',
            $projectRoot . '/modules/PkgRealisationTache/Controllers',
            $projectRoot . '/modules/PkgWidgets/Widgets',
            $projectRoot . '/modules/PkgStatistiques/Services',
        ];

        $codes = array_merge(WorkflowTacheEnum::values(), ['EN_REMEDIATION']);
        $pattern = "/(['\"])(" . implode('|', $codes) . ")\\1/";

        $violations = [];
        foreach ($scanDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $path = str_replace('\\', '/', $file->getPathname());
                if (str_contains($path, '/Base/')) {
                    continue;
                }
                $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];
                foreach ($lines as $idx => $line) {
                    $trimmed = ltrim($line);
                    if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '/*')) {
                        continue;
                    }
                    if (preg_match($pattern, $line, $m)) {
                        $relPath = ltrim(str_replace(str_replace('\\', '/', $projectRoot), '', $path), '/');
                        $violations[] = sprintf('%s:%d (%s)', $relPath, $idx + 1, $m[0]);
                    }
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Chaînes d'état WorkflowTache en dur interdites (utiliser WorkflowTacheEnum) :\n" . implode("\n", $violations)
        );
    }
}
