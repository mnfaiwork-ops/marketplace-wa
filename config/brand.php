<?php

return [
    'key' => env('BRAND', 'amura'),
    'wa_number' => env('WA_NUMBER', ''),
    'chat_url' => env('CHAT_URL', ''), // halaman Chat Prioritas di FT Web; kosong = tombol kucing disembunyikan
    'mcp_token' => env('MCP_TOKEN', ''),
    'skin_quiz' => (bool) env('FEATURE_SKIN_QUIZ', false),
    'names' => ['amura' => 'Amura', 'reglow' => 'Reglow'],
];
