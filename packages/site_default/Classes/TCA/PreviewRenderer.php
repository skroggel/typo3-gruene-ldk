<?php
namespace Madj2k\SiteDefault\TCA;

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

use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Utility\GeneralUtility;


/**
 * Class LabelUserFunc
 *
 * @author Steffen Kroggel <developer@steffenkroggel.de>
 * @copyright Steffen Kroggel <developer@steffenkroggel.de>
 * @package Madj2k_SiteDefault
 * @license http://www.gnu.org/licenses/gpl.html GNU General Public License, version 3 or later
 */
class PreviewRenderer extends StandardContentPreviewRenderer
{


    /**
     * Renders the header for the page module
     *
     * @param \TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem $item
     * @return string
     */
    public function renderPageModulePreviewHeader(GridColumnItem $item): string
    {

        $record = $item->getRecord();
        // $itemLabels = $item->getContext()->getItemLabels();
        $table = $item->getTable();
        $outHeader = '';

        $title = parent::renderPageModulePreviewHeader($item);
        if (! $title) {

            if (
                (!empty($GLOBALS['TCA'][$table]['ctrl']['label_alt']))
                || (!empty($GLOBALS['TCA'][$table]['ctrl']['label_alt_combine']))
            ){
                $combineFields = false;
                $fieldArray = GeneralUtility::trimExplode(',', $GLOBALS['TCA'][$table]['ctrl']['label_alt'], true);

                if (!empty($GLOBALS['TCA'][$table]['ctrl']['label_alt_combine'])) {
                    $combineFields = true;
                    $fieldArray = GeneralUtility::trimExplode(',', $GLOBALS['TCA'][$table]['ctrl']['label_alt_combine'], true);
                }

                $titleArray = [];
                foreach ($fieldArray as $field) {
                    if ($tempTitle = trim(strip_tags((string)($record[$field] ?? '')))) {
                        $titleArray[] = $tempTitle;
                    }

                    if (
                        (!empty($titleArray))
                        && (!$combineFields)
                    ){
                        break;
                    }
                }

                $title = implode(' ', $titleArray);
            }
            $outHeader .= '<div class="element-preview-header-header">' . $this->linkEditContent($title, $record, $table) . '</div>';
        }

        return $outHeader;
    }

}
