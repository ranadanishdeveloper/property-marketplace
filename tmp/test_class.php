<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';

use App\Models\OrganizationUser;

if (class_exists(OrganizationUser::class)) {
    echo "OrganizationUser correctly defined!\n";
} else {
    echo "OrganizationUser NOT defined!\n";
}
