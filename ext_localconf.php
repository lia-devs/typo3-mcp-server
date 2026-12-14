<?php

defined('TYPO3') or die();

// Load bundled libraries autoloader for non-composer installations (TER)
// In composer mode, these classes are already autoloaded via the main autoloader
$bundledAutoloader = \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::extPath('mcp_server')
    . 'Resources/Private/PHP/vendor/autoload.php';
if (!\TYPO3\CMS\Core\Core\Environment::isComposerMode() && file_exists($bundledAutoloader)) {
    require_once $bundledAutoloader;
}

// Tag changes made through MCP in sys_history (correlation scope mcp-<tool call>, see McpCorrelationId)
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass']['mcp_server_history_origin']
    = \Hn\McpServer\History\DataHandlerCorrelationHook::class;
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['mcp_server_history_origin']
    = \Hn\McpServer\History\DataHandlerCorrelationHook::class;
