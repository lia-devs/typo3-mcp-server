<?php

declare(strict_types=1);

namespace Hn\McpServer\Tests\Functional\NewsExtension;

use Hn\McpServer\MCP\Tool\Record\WriteTableTool;
use Hn\McpServer\Tests\Functional\AbstractFunctionalTest;
use Mcp\Types\CallToolResult;

/**
 * New content elements written through a news record's inline field are linked
 * to the record in the same write, after validation. In a record folder that
 * closes every page column (mod.SHARED.colPos_list = -1) they must not be
 * refused as page content.
 */
class NewsContentElementsInlineCreateColPosListTest extends AbstractFunctionalTest
{
    protected array $testExtensionsToLoad = [
        'news',
        'mcp_server',
    ];

    private int $newsUid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->getConnectionForTable('pages')->update(
            'pages',
            ['TSconfig' => "mod.SHARED.colPos_list = -1\nmod.web_layout.hideRestrictedCols = 1\n"],
            ['uid' => 1]
        );

        $result = $this->write('create', null, ['title' => 'News in a closed folder']);
        $this->assertFalse($result->isError, json_encode($result->jsonSerialize()));
        $this->newsUid = (int)json_decode($result->content[0]->text, true)['uid'];
    }

    public function testContentElementCreatedThroughTheNewsInlineFieldIsAllowed(): void
    {
        $result = $this->write('update', $this->newsUid, [
            'content_elements' => [
                ['CType' => 'text', 'header' => 'Inline element', 'colPos' => 0],
            ],
        ]);

        $this->assertFalse($result->isError, json_encode($result->jsonSerialize()));
    }

    private function write(string $action, ?int $uid, array $data): CallToolResult
    {
        $params = ['table' => 'tx_news_domain_model_news', 'action' => $action, 'data' => $data];
        if ($uid !== null) {
            $params['uid'] = $uid;
        } else {
            $params['pid'] = 1;
        }
        return (new WriteTableTool())->execute($params);
    }
}
