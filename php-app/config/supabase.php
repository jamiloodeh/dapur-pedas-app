<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'url' => rtrim(Env::get('SUPABASE_URL', ''), '/'),
    'service_role_key' => Env::get('SUPABASE_SERVICE_ROLE_KEY', ''),
    'schema' => Env::get('SUPABASE_SCHEMA', 'public'),
    'timeout_seconds' => 15,
];
