<?php

declare(strict_types=1);

namespace App\Modules\Template\Infrastructure\Repository;

use App\Modules\Template\Domain\Entity\ResumeTemplate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ResumeTemplate>
 */
final class ResumeTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResumeTemplate::class);
    }

    /**
     * @return list<ResumeTemplate>
     */
    public function findAllActive(): array
    {
        /** @var list<ResumeTemplate> $results */
        $results = $this->createQueryBuilder('t')
            ->where('t.isActive = true')
            ->orderBy('t.requiredTier', 'ASC')
            ->addOrderBy('t.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $results;
    }

    public function findByCode(string $code): ?ResumeTemplate
    {
        return $this->findOneBy(['code' => $code]);
    }
}
