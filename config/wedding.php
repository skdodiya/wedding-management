<?php

return [
    'chrome_path' => env('CHROME_PATH', 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'),
    'edge_path' => env('EDGE_PATH', 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe'),
    'gujarati_font' => resource_path('fonts/NotoSansGujarati-Regular.ttf'),
    'invitation_disk' => 'local',
    'max_upload_kb' => 8192,
    'allowed_image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    'whatsapp_business_enabled' => env('WHATSAPP_BUSINESS_ENABLED', false),
];
