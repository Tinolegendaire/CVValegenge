<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Entity;

use App\Modules\Shared\Domain\Enum\PlanTier;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'plans')]
#[ORM\UniqueConstraint(name: 'uniq_plan_code', columns: ['code'])]
class Plan
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: PlanTier::class)]
    private PlanTier $code;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column(name: 'price_monthly_cents', type: Types::INTEGER)]
    private int $priceMonthlyCents;

    #[ORM\Column(name: 'price_yearly_cents', type: Types::INTEGER)]
    private int $priceYearlyCents;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(name: 'stripe_price_id_monthly', length: 120, nullable: true)]
    private ?string $stripePriceIdMonthly = null;

    #[ORM\Column(name: 'stripe_price_id_yearly', length: 120, nullable: true)]
    private ?string $stripePriceIdYearly = null;

    /** @var array<string, int> */
    #[ORM\Column(name: 'quotas_json', type: Types::JSON)]
    private array $quotas;

    /** @var array<string, bool> */
    #[ORM\Column(name: 'features_json', type: Types::JSON)]
    private array $features;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN)]
    private bool $isActive = true;

    /**
     * @param array<string, int> $quotas
     * @param array<string, bool> $features
     */
    public function __construct(
        PlanTier $code,
        string $name,
        int $priceMonthlyCents,
        int $priceYearlyCents,
        array $quotas,
        array $features,
        ?string $stripePriceIdMonthly = null,
        ?string $stripePriceIdYearly = null,
        string $currency = 'EUR',
    ) {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->name = $name;
        $this->priceMonthlyCents = $priceMonthlyCents;
        $this->priceYearlyCents = $priceYearlyCents;
        $this->quotas = $quotas;
        $this->features = $features;
        $this->stripePriceIdMonthly = $stripePriceIdMonthly;
        $this->stripePriceIdYearly = $stripePriceIdYearly;
        $this->currency = strtoupper($currency);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): PlanTier
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPriceMonthlyCents(): int
    {
        return $this->priceMonthlyCents;
    }

    public function getPriceYearlyCents(): int
    {
        return $this->priceYearlyCents;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStripePriceIdMonthly(): ?string
    {
        return $this->stripePriceIdMonthly;
    }

    public function getStripePriceIdYearly(): ?string
    {
        return $this->stripePriceIdYearly;
    }

    public function getExpectedAmountCents(string $interval): int
    {
        return $interval === 'yearly' ? $this->priceYearlyCents : $this->priceMonthlyCents;
    }

    /** @return array<string, int> */
    public function getQuotas(): array
    {
        return $this->quotas;
    }

    public function getQuotaLimit(string $metric): int
    {
        return $this->quotas[$metric] ?? 0;
    }

    /** @return array<string, bool> */
    public function getFeatures(): array
    {
        return $this->features;
    }

    public function hasFeature(string $feature): bool
    {
        return $this->features[$feature] ?? false;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    /**
     * @param array<string, int> $quotas
     * @param array<string, bool> $features
     */
    public function updateConfiguration(
        string $name,
        int $priceMonthlyCents,
        int $priceYearlyCents,
        array $quotas,
        array $features,
        ?string $stripePriceIdMonthly,
        ?string $stripePriceIdYearly,
        bool $isActive,
    ): void {
        $this->name = $name;
        $this->priceMonthlyCents = $priceMonthlyCents;
        $this->priceYearlyCents = $priceYearlyCents;
        $this->quotas = $quotas;
        $this->features = $features;
        $this->stripePriceIdMonthly = $stripePriceIdMonthly;
        $this->stripePriceIdYearly = $stripePriceIdYearly;
        $this->isActive = $isActive;
    }
}
