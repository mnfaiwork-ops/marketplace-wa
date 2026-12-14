<?php

return [
    'key' => env('BRAND', 'amura'),
    'wa_number' => env('WA_NUMBER', ''),
    'mcp_token' => env('MCP_TOKEN', ''),
    'skin_quiz' => (bool) env('FEATURE_SKIN_QUIZ', false),
    'names' => ['amura' => 'Amura', 'reglow' => 'Reglow'],
];
