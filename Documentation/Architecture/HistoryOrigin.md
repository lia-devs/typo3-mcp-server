# History Origin: Marking Changes Made Through MCP

## Decision: Tag sys_history with the core correlation id, leave the display to other extensions

### Context

Every change made through MCP is stored under the backend user who connected the AI
assistant. In the record history, and in the workspaces review module, an editor cannot
tell which changes the assistant made and which ones a human made. The switch-user mode of
the core has the same problem and solves it with `sys_history.originaluserid` ("via admin").
That column refers to a `be_users` record, so it cannot hold "MCP" without a dummy user.

### Decision

Every `sys_history` entry written during a tool call carries a correlation id in the core
format `0400$<scope>:<subject>/<aspects>` (`TYPO3\CMS\Core\DataHandling\Model\CorrelationId`):

```
0400$mcp-3f9a0c1d2e4b5a69:5d41402abc4b2a76b9719d911017c592/WriteTable
     │                    │                                └ aspect: the tool name
     │                    └ subject: md5(table:uid), filled in by the core per record
     └ scope: "mcp-" + one id per tool call
```

- `AbstractTool::execute()` enters `ToolCallContext` for the duration of the call; the
  context creates the correlation id (`McpCorrelationId::forToolCall()`).
- `DataHandlerCorrelationHook` (`processDatamap_beforeStart`, `processCmdmap_beforeStart`)
  sets it on every DataHandler run during the call. The tools need no changes, whichever
  way they start DataHandler. Nested runs receive the id from DataHandler itself.
- Outside a tool call (backend forms, scheduler, CLI) nothing changes.

This extension writes the mark only. Showing it ("via MCP" in the record history and the
workspaces history) is left to backend extensions, which read the core format without
depending on this one.

### Contract for readers

| Part | Guarantee |
|---|---|
| Scope prefix `mcp-` | Set on every history entry written during a tool call. Check with `str_starts_with()`, never compare the whole scope. |
| Scope | Unique per tool call: all entries of one call share it, so the core treats the call as one operation. |
| Subject | The core's: `md5(table:uid)` per record, as for any other change. |
| Aspect (tool name) | Not guaranteed. Code that derives its own correlation id for a nested DataHandler replaces the aspects; EXT:redirects writes `redirects/slug` and `redirects/redirect` for slug updates and the redirects created for them. Show "MCP" without a tool name then. |

Readers must not assume exactly one aspect.

### Why a prefix in the scope

The core uses the scope for the operation (a random value per outermost DataHandler run)
and the subject for the record (`md5(table:uid)`, filled in by `RecordHistoryStore` when
missing). Code that derives a correlation id keeps scope and subject and replaces the
aspects (EXT:redirects, see above). A mark in the aspects would get lost exactly for slug
changes and generated redirects, so the mark goes into the scope.

The scope has to stay unique per operation: since TYPO3 v15 the record history groups
changes by scope and rolls back a whole operation at once (`findEventsForScope()`). A fixed
scope `mcp` would make every change ever made through MCP one operation, and rolling it back
would undo all of them. With one scope per tool call, rolling back an operation undoes
exactly one tool call.

The hook does not replace an id whose scope already starts with `mcp-`, so derived ids of
nested runs are kept.

### Where the id can still get lost

- A `processDatamap_beforeStart` hook registered after this one that calls
  `setCorrelationId()`. Neither the core nor the extensions checked do that.
- Code that writes `sys_history` with its own `RecordHistoryStore` and correlation id
  (Extbase persistence). The tools write through DataHandler only.

Tests: `Tests/Functional/History/HistoryOriginTest.php`.
