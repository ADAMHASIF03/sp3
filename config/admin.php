<?php

/*
|--------------------------------------------------------------------------
| Admin seeding
|--------------------------------------------------------------------------
|
| Admin accounts are never self-registered. They are created only by
| `php artisan db:seed --class=AdminSeeder`, using these values.
|
| No password lives here: the seeded admin activates through the emailed
| verification code like every other user, so ADMIN_SEED_EMAIL must be a
| real mailbox someone reads.
|
| Read through config() (not env()) so it still works after config:cache.
|
*/

return [
    'seed_name'  => env('ADMIN_SEED_NAME', 'System Administrator'),
    'seed_email' => env('ADMIN_SEED_EMAIL'),
];
