<?php

declare(strict_types=1);

namespace Hn\McpServer\History;

use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;

/**
 * Correlation ids of changes made through MCP, stored in sys_history.correlation_id.
 *
 * Format: 0400$mcp-<tool call id>:<subject>/<tool name>, e.g.
 * 0400$mcp-3f9a0c1d2e4b5a69:5d41402abc4b2a76b9719d911017c592/WriteTable.
 * The format is TYPO3 core's, so other extensions evaluate it without depending on this one
 * (e.g. a backend extension showing "via MCP" in the record history). The contract:
 * - The scope starts with "mcp-" on every history entry written during a tool call, and it
 *   is unique per tool call. Guaranteed. The core treats one scope as one operation (record
 *   history groups and rolls back by scope since TYPO3 v15), so one tool call is one operation.
 * - The subject is left to the core: md5(table:uid) per record, as for any other change.
 * - The aspect names the tool. Not guaranteed: code that derives its own correlation id
 *   replaces the aspects (EXT:redirects writes "redirects/slug" for slug updates).
 * See Documentation/Architecture/HistoryOrigin.md.
 */
final class McpCorrelationId
{
    public const SCOPE_PREFIX = 'mcp-';

    public static function forToolCall(string $toolName): CorrelationId
    {
        return CorrelationId::forScope(self::SCOPE_PREFIX . bin2hex(random_bytes(8)))
            ->withAspects($toolName);
    }

    public static function isMcp(CorrelationId $correlationId): bool
    {
        return str_starts_with((string)$correlationId->getScope(), self::SCOPE_PREFIX);
    }
}
