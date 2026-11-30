
<?php

return [
  'enabled' => env('DEMO_MODE', false),

  'accounts' => [
    'administrator' => [
      'name' => 'Demo Administrator',
      'email' => env('DEMO_ADMIN_EMAIL'),
      'password' => env('DEMO_ADMIN_PASSWORD'),
      'role' => 'administrator',
    ],

    'staff' => [
      'name' => 'Demo Staff',
      'email' => env('DEMO_STAFF_EMAIL'),
      'password' => env('DEMO_STAFF_PASSWORD'),
      'role' => 'staff',
    ],

    'manager' => [
      'name' => 'Demo Manager',
      'email' => env('DEMO_MANAGER_EMAIL'),
      'password' => env('DEMO_MANAGER_PASSWORD'),
      'role' => 'manager',
    ],
  ],
];
