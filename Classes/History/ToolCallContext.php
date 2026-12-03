<?php

declare(strict_types=1);

namespace Hn\McpServer\History;

use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;
use TYPO3\CMS\Core\SingletonInterface;

/**
 * Knows whether an MCP tool call is running, so that DataHandler runs started
 * by the tool can be tagged in sys_history (see DataHandlerCorrelationHook).
 *
 * Every tool call gets its own correlation id: all history entries written by
 * one call share it and can be found with RecordHistory::findEventsForCorrelation().
 */
final class ToolCallContext implements SingletonInterface
{
    private ?CorrelationId $correlationId = null;

    public function enter(string $toolName): void
    {
        if ($this->correlationId !== null) {
            throw new \LogicException(
                'Tool call "' . $toolName . '" started while tool call ' . $this->correlationId . ' is still running',
                1796310001
            );
        }
        $this->correlationId = McpCorrelationId::forToolCall($toolName);
    }

    public function leave(): void
    {
        $this->correlationId = null;
    }

    public function getCorrelationId(): ?CorrelationId
    {
        return $this->correlationId;
    }
}
