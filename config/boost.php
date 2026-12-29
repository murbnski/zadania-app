<?php

// Laravel Boost is a development tool (require-dev). It is not installed in production.

use Laravel\Boost\Mcp\Tools\BrowserLogs;
use Laravel\Boost\Mcp\Tools\DatabaseQuery;
use Laravel\Boost\Mcp\Tools\Tinker;

return [

    // The watcher adds a script to every page and an open route that writes to the logs.
    'browser_logs_watcher' => false,

    // Running any PHP code would bypass the rules in AGENTS.md.
    'tinker_tool_enabled' => false,

    // Project rules are kept in AGENTS.md and .claude/skills.
    'rules' => [
        'enabled' => false,
        'scoped_guidelines' => false,
    ],

    'mcp' => [
        'tools' => [
            // DatabaseQuery would return user data and password hashes. The schema is still available.
            'exclude' => [
                BrowserLogs::class,
                DatabaseQuery::class,
                Tinker::class,
            ],
        ],
    ],

];
