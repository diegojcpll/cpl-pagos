<?php
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../core/logout.php';

app_logout_and_redirect('ADMIN_SESSION', INTRANET_BASE . '/login_admin.php');
