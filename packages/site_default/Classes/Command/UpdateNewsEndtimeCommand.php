<?php

namespace Madj2k\SiteDefault\Command;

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

use Doctrine\DBAL\ParameterType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Class UpdateNewsEndtimeCommand
 *
 * Copies the custom end date to the system endtime field for event news.
 *
 * @author Steffen Kroggel <developer@steffenkroggel.de>
 * @copyright Steffen Kroggel <developer@steffenkroggel.de>
 * @package Madj2k_SiteDefault
 * @license http://www.gnu.org/licenses/gpl.html GNU General Public License, version 3 or later
 */
#[AsCommand(
    'site-default:update-news-endtime',
    'Copy end dates of events to the system endtime field'
)]
final class UpdateNewsEndtimeCommand extends Command
{

    /**
     * @param ConnectionPool $connectionPool
     */
    public function __construct(
        private readonly ConnectionPool $connectionPool
    ) {
        parent::__construct();
    }


    /**
     * Execute the command.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_news_domain_model_news');

        $updatedRecords = $queryBuilder
            ->update('tx_news_domain_model_news')
            ->set(
                'endtime',
                $queryBuilder->quoteIdentifier('tx_sitedefault_datetime_end'),
                false
            )
            ->where(
                $queryBuilder->expr()->eq(
                    'type',
                    $queryBuilder->createNamedParameter(3, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->gt(
                    'tx_sitedefault_datetime_end',
                    $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->eq(
                    'endtime',
                    $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)
                ),
                $queryBuilder->expr()->eq(
                    'deleted',
                    $queryBuilder->createNamedParameter(0, ParameterType::INTEGER)
                )
            )
            ->executeStatement();

        $output->writeln(sprintf('Updated %d news record(s).', $updatedRecords));

        return Command::SUCCESS;
    }
}
