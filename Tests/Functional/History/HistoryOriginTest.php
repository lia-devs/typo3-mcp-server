<?php

declare(strict_types=1);

namespace Hn\McpServer\Tests\Functional\History;

use Hn\McpServer\History\ToolCallContext;
use Hn\McpServer\MCP\Tool\Record\WriteTableTool;
use Hn\McpServer\Service\WorkspaceContextService;
use Hn\McpServer\Tests\Functional\AbstractFunctionalTest;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Changes made through MCP are marked in sys_history.correlation_id with a scope "mcp-<tool call>"
 * (see McpCorrelationId), so the backend can show them as made "via MCP".
 */
class HistoryOriginTest extends AbstractFunctionalTest
{
    private const ELEMENT_UID = 100;

    #[Test]
    public function writeThroughMcpTagsHistoryWithToolCall(): void
    {
        $this->updateThroughMcp('Changed through MCP');

        $correlationIds = $this->fetchCorrelationIds();
        $this->assertNotEmpty($correlationIds);
        foreach ($correlationIds as $correlationId) {
            $this->assertMatchesRegularExpression('/^mcp-[0-9a-f]{16}$/', (string)$correlationId->getScope(), (string)$correlationId);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string)$correlationId->getSubject(), 'The core fills in md5(table:uid)');
            $this->assertSame(['WriteTable'], $correlationId->getAspects(), (string)$correlationId);
        }
        $this->assertCount(1, array_unique(array_map(static fn(CorrelationId $correlationId): ?string => $correlationId->getScope(), $correlationIds)), 'One tool call is one operation');
    }

    #[Test]
    public function separateToolCallsAreSeparateOperations(): void
    {
        $this->updateThroughMcp('First');
        $this->updateThroughMcp('Second');

        $scopes = array_map(static fn(CorrelationId $correlationId): ?string => $correlationId->getScope(), $this->fetchCorrelationIds());
        $this->assertCount(2, array_unique($scopes));
    }

    #[Test]
    public function writeOutsideMcpIsNotTagged(): void
    {
        $this->updateThroughMcp('Through MCP');
        $this->switchToMcpWorkspace();
        $this->updateWithDataHandler('Through the backend');

        $scopes = array_map(static fn(CorrelationId $correlationId): ?string => $correlationId->getScope(), $this->fetchCorrelationIds());
        $this->assertStringStartsWith('mcp-', (string)$scopes[0]);
        $this->assertCount(1, array_filter($scopes, static fn(?string $scope): bool => !str_starts_with((string)$scope, 'mcp-')), 'The backend write keeps its core correlation id');
    }

    /**
     * Code that derives its own correlation id for a nested DataHandler, like EXT:redirects
     * for slug updates (withAspects('redirects', 'slug') + setCorrelationId()), keeps the
     * mcp scope and its own aspects.
     */
    #[Test]
    public function derivedCorrelationIdOfNestedDataHandlerIsKept(): void
    {
        $this->switchToMcpWorkspace();
        $toolCallContext = GeneralUtility::makeInstance(ToolCallContext::class);
        $toolCallContext->enter('WriteTable');
        try {
            $derived = $toolCallContext->getCorrelationId()->withSubject(md5('tt_content:' . self::ELEMENT_UID))->withAspects('redirects', 'slug');
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start(['tt_content' => [self::ELEMENT_UID => ['header' => 'Nested']]], []);
            $dataHandler->setCorrelationId($derived);
            $dataHandler->process_datamap();
            $this->assertSame([], $dataHandler->errorLog);
        } finally {
            $toolCallContext->leave();
        }

        $this->assertSame([(string)$derived], array_values(array_unique(array_map(strval(...), $this->fetchCorrelationIds()))));
    }

    private function updateThroughMcp(string $header): void
    {
        $result = (new WriteTableTool())->execute([
            'action' => 'update',
            'table' => 'tt_content',
            'uid' => self::ELEMENT_UID,
            'data' => ['header' => $header],
        ]);
        $this->assertFalse($result->isError, json_encode($result->jsonSerialize()));
    }

    private function switchToMcpWorkspace(): void
    {
        GeneralUtility::makeInstance(WorkspaceContextService::class)->switchToOptimalWorkspace($GLOBALS['BE_USER']);
    }

    /**
     * Edits the record like the backend form does.
     */
    private function updateWithDataHandler(string $header): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start(['tt_content' => [self::ELEMENT_UID => ['header' => $header]]], []);
        $dataHandler->process_datamap();
        $this->assertSame([], $dataHandler->errorLog);
    }

    /**
     * @return list<CorrelationId>
     */
    private function fetchCorrelationIds(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_history');
        $values = $queryBuilder
            ->select('correlation_id')
            ->from('sys_history')
            ->where($queryBuilder->expr()->eq('tablename', $queryBuilder->createNamedParameter('tt_content')))
            ->orderBy('uid')
            ->executeQuery()
            ->fetchFirstColumn();
        return array_map(static fn(string $value): CorrelationId => CorrelationId::fromString($value), $values);
    }
}
