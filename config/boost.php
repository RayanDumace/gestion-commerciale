<?php

declare(strict_types=1);

return [
    'enabled' => env('BOOST_ENABLED', true),

    'browser_logs_watcher' => env('BOOST_BROWSER_LOGS_WATCHER', true),

    'agents' => [
        'codex' => [
            'guidelines_path' => 'AGENTS.md',
            'skills_path' => '.agents/skills',
        ],
    ],
];
