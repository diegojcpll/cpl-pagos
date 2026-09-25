<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/basePath.php';

header('Location: ' . rtrim(BASE_PATH, '/') . '/portal-public/home/index.php');
exit;