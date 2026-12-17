<?php

declare(strict_types=1);

namespace App\Modules\JobAnalysis\Infrastructure\Repository;

use App\Modules\JobAnalysis\Domain\Entity\Keyword;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Keyword>
 */
final class KeywordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Keyword::class);
    }

    /**
     * @return list<Keyword>
     */
    public function findAllActive(): array
    {
        /** @var list<Keyword> $keywords */
        $keywords = $this->createQueryBuilder('k')
            ->where('k.isActive = true')
            ->orderBy('k.canonicalName', 'ASC')
            ->getQuery()
            ->getResult();

        return $keywords;
    }
}
