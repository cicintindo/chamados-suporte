<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

redirect(is_authenticated() ? dashboard_path() : '/login.php');
