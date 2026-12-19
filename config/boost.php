<?php

return [

    // Boost writes its Laravel guidelines here instead of CLAUDE.md, so AGENTS.md stays the one instruction file.
    'agents' => [
        'claude_code' => [
            'guidelines_path' => '.claude/laravel-boost.md',
        ],
    ],

    // infer-conventions writes to .ai/rules, unused here (rules live in .claude/rules). Login is limited to
    // Fortify login and logout, so fortify-development would only add an always-loaded description.
    'skills' => [
        'exclude' => ['infer-conventions', 'fortify-development'],
    ],

];
