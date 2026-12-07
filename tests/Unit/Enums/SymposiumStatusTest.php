<?php

namespace Tests\Unit\Enums;

use App\Enums\SymposiumStatus;
use PHPUnit\Framework\TestCase;

class SymposiumStatusTest extends TestCase
{
    public function test_enum_cases_and_backing_values(): void
    {
        $this->assertSame('draft', SymposiumStatus::Draft->value);
        $this->assertSame('active', SymposiumStatus::Active->value);
        $this->assertSame('closed', SymposiumStatus::Closed->value);
    }

    public function test_labels_in_portuguese(): void
    {
        $this->assertSame('Rascunho', SymposiumStatus::Draft->label());
        $this->assertSame('Ativo', SymposiumStatus::Active->label());
        $this->assertSame('Encerrado', SymposiumStatus::Closed->label());
    }

    public function test_accepts_evaluations_only_when_active(): void
    {
        $this->assertFalse(SymposiumStatus::Draft->acceptsEvaluations());
        $this->assertTrue(SymposiumStatus::Active->acceptsEvaluations());
        $this->assertFalse(SymposiumStatus::Closed->acceptsEvaluations());
    }

    public function test_is_read_only_only_when_closed(): void
    {
        $this->assertFalse(SymposiumStatus::Draft->isReadOnly());
        $this->assertFalse(SymposiumStatus::Active->isReadOnly());
        $this->assertTrue(SymposiumStatus::Closed->isReadOnly());
    }
}
