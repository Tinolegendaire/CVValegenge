<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Modules\Shared\Domain\Enum\PlanTier;
use PHPUnit\Framework\TestCase;

final class PlanTierTest extends TestCase
{
    public function testHierarchyAllowsEqualAndLowerTiersOnly(): void
    {
        self::assertTrue(PlanTier::FREE->allows(PlanTier::FREE));
        self::assertFalse(PlanTier::FREE->allows(PlanTier::PRO));
        self::assertFalse(PlanTier::FREE->allows(PlanTier::PREMIUM));

        self::assertTrue(PlanTier::PRO->allows(PlanTier::FREE));
        self::assertTrue(PlanTier::PRO->allows(PlanTier::PRO));
        self::assertFalse(PlanTier::PRO->allows(PlanTier::PREMIUM));

        self::assertTrue(PlanTier::PREMIUM->allows(PlanTier::FREE));
        self::assertTrue(PlanTier::PREMIUM->allows(PlanTier::PRO));
        self::assertTrue(PlanTier::PREMIUM->allows(PlanTier::PREMIUM));
    }
}
