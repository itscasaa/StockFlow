<?php

declare(strict_types=1);

return [
    'creation' => env('STOCKFLOW_ORGANIZATION_CREATION', 'installation'),
    'invitation_expires_days' => (int) (env('STOCKFLOW_INVITATION_EXPIRES_DAYS') ?: 7),
];
