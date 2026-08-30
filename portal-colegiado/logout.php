<?php
require_once dirname(__DIR__) . '/config/basePath.php';
require_once dirname(__DIR__) . '/core/funciones.php';
require_once dirname(__DIR__) . '/core/logout.php';

app_logout_and_redirect('COLEGIADO_SESSION', BASE_PATH . '/login.php');
