<?php

return [
    // No fallback values: the seeder refuses to run without them,
    // so the system can never start with a known password.
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
];
