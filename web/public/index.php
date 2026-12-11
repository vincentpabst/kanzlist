<?php

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

use App\Kernel;

// Nur für den PHP-Entwicklungsserver (php -S): vorhandene Dateien direkt ausliefern
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
