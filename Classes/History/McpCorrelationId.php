<?php

declare(strict_types=1);

namespace Hn\McpServer\History;

use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;

/**
 * Correlation ids of changes made through MCP, stored in sys_history.correlation_id.
 *
 * Format: 0400$mcp:<tool call id>/<tool name>, e.g. 0400$mcp:3f9a0c1d2e4b5a69/WriteTable.
 * The format is TYPO3 core's, so other extensions evaluate it without depending on this one
 * (e.g. a backend extension showing "via MCP" in the record history). The contract:
 * - The scope "mcp" marks every history entry written during a tool call. Guaranteed.
 * - The subject identifies the tool call: all entries of one call share it.
 * - The aspect names the tool. Not guaranteed: code that derives its own correlation id
 *   replaces the aspects (EXT:redirects writes "redirects/slug" for slug updates).
 * See Documentation/Architecture/HistoryOrigin.md.
 */
final class McpCorrelationId
{
    public const SCOPE = 'mcp';

    public static function forToolCall(string $toolName): CorrelationId
    {
        return CorrelationId::forScope(self::SCOPE)
            ->withSubject(bin2hex(random_bytes(8)))
            ->withAspects($toolName);
    }

    public static function isMcp(CorrelationId $correlationId): bool
    {
        return $correlationId->getScope() === self::SCOPE;
    }
}
