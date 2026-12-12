<?php
namespace Madj2k\SiteDefault\EventListener;

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use GeorgRinger\News\Domain\Model\Dto\NewsDemand;
use GeorgRinger\News\Event\ModifyDemandRepositoryEvent;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Class NewsEventRestrictionListener
 *
 * Adds the next upcoming event to a chronologically sorted news list.
 *
 * @author Steffen Kroggel <developer@steffenkroggel.de>
 * @copyright Steffen Kroggel <developer@steffenkroggel.de>
 * @package Madj2k_SiteDefault
 * @license http://www.gnu.org/licenses/gpl.html GNU General Public License, version 3 or later
 */
class NewsEventRestrictionListener
{

    /**
     * @param ConnectionPool $connectionPool
     */
    public function __construct(
        protected readonly ConnectionPool $connectionPool
    ) {
    }


    /**
     * Adds the next upcoming event to the news demand.
     *
     * @param ModifyDemandRepositoryEvent $event
     * @return void
     * @throws \Doctrine\DBAL\Exception
     * @throws \TYPO3\CMS\Core\Context\Exception\AspectNotFoundException
     */
    public function __invoke(ModifyDemandRepositoryEvent $event): void
    {
        $demand = $event->getDemand();
        if (!$demand instanceof NewsDemand) {
            return;
        }

        $order = trim($demand->getOrder());
        $orderField = strtolower((string)strtok($order, ' '));
        if ($orderField !== 'news_next_event') {
            return;
        }

        $query = $event->getQuery();
        $nextEventUid = $this->findNextEventUid($demand);

        // The special sort always uses the news date in descending order.
        $demand->setOrder('datetime desc');
        $demand->setOrderByAllowed(
            trim($demand->getOrderByAllowed() . ',datetime', ',')
        );
        $demand->setTopNewsFirst(false);

        $baseConstraints = $event->getConstraints();
        unset($baseConstraints['types']);
        $baseConstraints = array_values($baseConstraints);

        $newsConstraints = $baseConstraints;
        $newsConstraints[] = $query->logicalNot($query->equals('type', 3));

        $branches = [
            $query->logicalAnd(...$newsConstraints),
        ];

        if ($nextEventUid !== null) {
            $eventConstraints = $baseConstraints;
            $eventConstraints[] = $query->equals('uid', $nextEventUid);
            $branches[] = $query->logicalAnd(...$eventConstraints);
        }

        $event->setConstraints([
            'newsNextEvent' => $query->logicalOr(...$branches),
        ]);
    }


    /**
     * Finds the next visible event by its start date.
     *
     * @param NewsDemand $demand
     * @return int|null
     * @throws \Doctrine\DBAL\Exception
     * @throws \TYPO3\CMS\Core\Context\Exception\AspectNotFoundException
     */
    protected function findNextEventUid(NewsDemand $demand): ?int
    {
        $now = GeneralUtility::makeInstance(Context::class)->getPropertyFromAspect('date', 'timestamp');
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_news_domain_model_news');

        $queryBuilder
            ->select('uid')
            ->from('tx_news_domain_model_news')
            ->where(
                $queryBuilder->expr()->eq(
                    'type',
                    $queryBuilder->createNamedParameter(3, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->gte(
                    'datetime',
                    $queryBuilder->createNamedParameter($now, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->eq(
                    'hidden',
                    $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->eq(
                    'deleted',
                    $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->lte(
                    'starttime',
                    $queryBuilder->createNamedParameter($now, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->eq(
                        'endtime',
                        $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)
                    ),
                    $queryBuilder->expr()->gt(
                        'endtime',
                        $queryBuilder->createNamedParameter($now, ParameterType::INTEGER)
                    )
                )
            )
            ->orderBy('datetime', 'ASC')
            ->addOrderBy('uid', 'ASC')
            ->setMaxResults(1);

        if ($demand->getStoragePage()) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in(
                    'pid',
                    $queryBuilder->createNamedParameter(
                        GeneralUtility::intExplode(',', $demand->getStoragePage(), true),
                        ArrayParameterType::INTEGER
                    )
                )
            );
        }

        $uid = $queryBuilder->executeQuery()->fetchOne();

        return $uid === false ? null : (int)$uid;
    }
}
