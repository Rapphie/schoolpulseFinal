<?php

namespace Tests\Unit;

use App\Support\GradeEvaluation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradeEvaluationTest extends TestCase
{
    public static function remarkProvider(): array
    {
        return [
            'null is ungraded' => [null, ''],
            'null with custom label' => [null, 'No Grade'],
            'threshold passes' => [75.0, 'Passed'],
            'above threshold passes' => [98.4, 'Passed'],
            'just below threshold fails' => [74.9, 'Failed'],
            'zero fails' => [0.0, 'Failed'],
        ];
    }

    #[DataProvider('remarkProvider')]
    public function test_remarks_follow_deped_threshold(?float $grade, string $expected): void
    {
        $ungraded = $grade === null && $expected === 'No Grade' ? 'No Grade' : '';

        $this->assertSame($expected, GradeEvaluation::remark($grade, $ungraded));
    }

    public function test_status_vocabulary(): void
    {
        $this->assertSame('Passing', GradeEvaluation::status(80.0));
        $this->assertSame('Failing', GradeEvaluation::status(70.0));
        $this->assertSame('Failing', GradeEvaluation::status(null));
    }

    public function test_is_passing(): void
    {
        $this->assertTrue(GradeEvaluation::isPassing(75.0));
        $this->assertFalse(GradeEvaluation::isPassing(74.99));
        $this->assertFalse(GradeEvaluation::isPassing(null));
    }
}
