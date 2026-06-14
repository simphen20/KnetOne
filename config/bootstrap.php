<?php
/**
 * GLOBAL BOOTSTRAP LOADER
 * Fixes all relative path issues in HR Operations + ERP modules
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/config/db.php';