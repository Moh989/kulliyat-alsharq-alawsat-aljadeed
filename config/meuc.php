<?php

return [
    // Opt in only in the isolated local workspace. Never enable on a live site.
    'local_preview' => env('MEUC_LOCAL_PREVIEW', false),
    'erp_token' => env('MEUC_ERP_TOKEN'),
];
