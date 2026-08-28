<?php
declare(strict_types=1);

/**
 * Minimal PSR-4 autoloader for the module's own namespace — deliberately NOT the module's
 * root composer.json autoload, because that declares magento/module-* dependencies that
 * require repo.magento.com credentials and aren't needed to unit-test plain-PHP classes.
 * Only classes with zero (or stubbable) Magento dependencies can be safely autoloaded and
 * tested this way (same convention as module-ai-copilot/tests/bootstrap.php and
 * module-ai-merchandiser/tests/bootstrap.php).
 */
spl_autoload_register(static function (string $class): void {
    $prefix  = 'TVTCommerce\\SmtpConfig\\';
    $baseDir = dirname(__DIR__) . '/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = $baseDir . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/vendor/autoload.php';

// Model\Config\Source\Provider and Model\Config\Source\Encryption call the global __() helper
// and implement Magento\Framework\Data\OptionSourceInterface — load minimal, signature-matching
// stand-ins so PHPUnit can exercise them without pulling in the whole framework. Guarded so a
// real Magento autoloader present for any other reason always wins.
if (!function_exists('__')) {
    require __DIR__ . '/stubs/functions.php';
}
if (!interface_exists(\Magento\Framework\Data\OptionSourceInterface::class, false)) {
    require __DIR__ . '/stubs/Magento/Framework/Data/OptionSourceInterface.php';
}
