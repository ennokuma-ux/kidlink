<?php

namespace Tests\Unit;

use App\Modules\Expert\Facts\Fact;
use App\Modules\Expert\Facts\FactSet;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Services\InferenceEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InferenceEngineTest extends TestCase
{
    #[DataProvider('operators')]
    // Checks both matching and non-matching operands for each supported operator.
    public function test_operators(string $operator, mixed $expected, mixed $matching, mixed $different): void
    {
        $rule = $this->rule('TEST-01', [['fact' => 'attendance.rate', 'op' => $operator, 'value' => $expected]]);
        $engine = new InferenceEngine;
        $facts = new FactSet;
        $facts->put('attendance.rate', new Fact($matching, []));
        $this->assertArrayHasKey('TEST-01:', $engine->infer($facts, [$rule], 1));

        $facts->put('attendance.rate', new Fact($different, []));
        $this->assertSame([], $engine->infer($facts, [$rule], 1));
        $this->assertSame([], $engine->infer(new FactSet, [$rule], 1));
    }

    // Provides inclusive boundaries and counterexamples for all operators.
    public static function operators(): array
    {
        return [
            ['<', 10, 9, 10], ['<=', 10, 10, 11], ['>', 10, 11, 10], ['>=', 10, 10, 9],
            ['=', 10, 10.0, 9], ['!=', 10, 9, 10], ['in', [9, 10], 10.0, 11],
            ['between', [9, 10], 10, 11], ['exists', null, 0, null],
        ];
    }

    // Checks independent subject firings, pure input, provenance, and the pass limit.
    public function test_per_subject_and_forward_chaining_require_a_second_pass(): void
    {
        $linked = $this->rule('LINK-01', [
            ['fact' => 'eccd.supervisor_report', 'op' => '=', 'value' => true],
            ['fact' => 'attendance.rate', 'op' => '<', 'value' => 80],
        ]);
        $eccd = $this->rule('ECCD-01', [['fact' => 'eccd.domain.scaled_score', 'op' => '<=', 'value' => 6]], 'domain',
            [['fact' => 'eccd.supervisor_report', 'value' => true]]);
        $facts = new FactSet;
        $facts->put('attendance.rate', new Fact(79, []));
        $facts->put('eccd.domain.scaled_score', new Fact(6, ['evaluation_id' => 12]), 'gross_motor');
        $facts->put('eccd.domain.scaled_score', new Fact(2, ['evaluation_id' => 12]), 'fine_motor');
        $facts->put('eccd.domain.scaled_score', new Fact(7, ['evaluation_id' => 12]), 'cognitive');

        $engine = new InferenceEngine;
        $this->assertSame([], $engine->infer($facts, [$linked], 5));
        $this->assertSame([], $engine->infer($facts, [$linked, $eccd], 0));
        $this->assertSame(['ECCD-01:gross_motor', 'ECCD-01:fine_motor'], array_keys($engine->infer($facts, [$linked, $eccd], 1)));
        $firings = $engine->infer($facts, [$linked, $eccd], 2);
        $this->assertArrayHasKey('LINK-01:', $firings);
        $chain = $firings['LINK-01:']['matched']['eccd.supervisor_report']->derivedFrom;
        $this->assertSame(['ECCD-01', 'ECCD-01'], array_column($chain, 'code'));
        $this->assertNull($facts->get('eccd.supervisor_report', null));
    }

    // Builds an in-memory rule with no database connection.
    private function rule(string $code, array $conditions, ?string $per = null, array $assertions = []): ExpertRule
    {
        return (new ExpertRule)->forceFill(['code' => $code, 'conditions' => ['all' => $conditions], 'actions' => ['assert' => $assertions],
            'active' => true, 'per' => $per]);
    }
}
