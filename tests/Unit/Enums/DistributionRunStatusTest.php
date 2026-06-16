<?php

namespace Tests\Unit\Enums;

use App\Enums\DistributionRunStatus;
use PHPUnit\Framework\TestCase;

class DistributionRunStatusTest extends TestCase
{
    public function test_it_exposes_expected_status_values(): void
    {
        $this->assertSame(['success', 'failed'], DistributionRunStatus::values());
    }

    public function test_it_returns_portuguese_labels(): void
    {
        $this->assertSame('Sucesso', DistributionRunStatus::Success->label());
        $this->assertSame('Falha', DistributionRunStatus::Failed->label());
    }
}

