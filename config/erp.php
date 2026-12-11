<?php

return [
    // Secret path segment for the staff login portal: /ops-access/{access_key}
    'access_key' => (string) env('ERP_ACCESS_KEY', ''),
    'min_key_length' => 16,
];
