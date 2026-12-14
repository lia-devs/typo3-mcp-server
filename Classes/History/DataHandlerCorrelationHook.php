<?php

declare(strict_types=1);

namespace Hn\McpServer\History;

use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Tags every DataHandler run inside an MCP tool call with the tool call's correlation scope,
 * so sys_history shows the change was made through MCP (see McpCorrelationId).
 *
 * Runs before DataHandler writes any history. Sub instances (copy, localize, workspace
 * discard, ...) receive the outer correlation id from DataHandler itself and keep it.
 */
final class DataHandlerCorrelationHook
{
    public function processDatamap_beforeStart(DataHandler $dataHandler): void
    {
        $this->tag($dataHandler);
    }

    public function processCmdmap_beforeStart(DataHandler $dataHandler): void
    {
        $this->tag($dataHandler);
    }

    private function tag(DataHandler $dataHandler): void
    {
        $correlationId = GeneralUtility::makeInstance(ToolCallContext::class)->getCorrelationId();
        if ($correlationId === null) {
            return;
        }
        $current = $dataHandler->getCorrelationId();
        if ($current !== null && McpCorrelationId::isMcp($current)) {
            return;
        }
        $dataHandler->setCorrelationId($correlationId);
    }
}
