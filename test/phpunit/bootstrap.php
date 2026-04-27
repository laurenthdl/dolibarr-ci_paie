<?php
/* Copyright (C) 2025 - LAURENTHDL <contact@laurenthdl.com>
 * Bootstrap file for PHPUnit tests of PharmaciePaie module
 */

// Reuse base bootstrap from pharmacie_stock which has all Dolibarr stubs
require_once dirname(__DIR__, 3) . '/pharmacie_stock/test/phpunit/bootstrap.php';

if (!defined('DOL_DOCUMENT_ROOT')) {
    define('DOL_DOCUMENT_ROOT', dirname(__DIR__) . '/../../../..' );
}

// Autoloader for pharmacie_paie classes
spl_autoload_register(function ($class) {
    $paths = [
        DOL_DOCUMENT_ROOT . '/custom/pharmacie_paie/class/' . strtolower($class) . '.class.php',
        DOL_DOCUMENT_ROOT . '/custom/pharmacie_paie/class/' . $class . '.class.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Helper functions specific to paie tests
if (!function_exists('price2num')) {
    function price2num($amount, $rounding = '', $option = 0) {
        return (float) str_replace(',', '.', $amount);
    }
}

// Load classes to test
require_once DOL_DOCUMENT_ROOT . '/custom/ci_paie/class/cipaiefiche.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/ci_paie/class/cipaieficheline.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/ci_paie/class/cipaiebdc.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/ci_paie/class/cipaieannualits.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/ci_paie/class/cipaieitscalculator.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/ci_paie/class/cipaieprofiles.class.php';
