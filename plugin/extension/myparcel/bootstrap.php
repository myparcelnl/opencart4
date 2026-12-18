<?php

/*
 * OpenCart itself does not check the PHP version of an extension, so the install
 * of the module and the shipping method checks it against the php entry in
 * require of composer.json. An update in OpenCart is an uninstall and a new
 * install, so that check also runs on an update. Composer's platform check is
 * off, because it would stop the request before the install can show its message.
 */

if (!function_exists('myparcel_required_php_version')) {
    /** Returns the lowest PHP version that the php entry in require of composer.json allows. */
    function myparcel_required_php_version(): string
    {
        $file     = __DIR__ . '/composer.json';
        $composer = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        preg_match('/\d+\.\d+(\.\d+)?/', (string) ($composer['require']['php'] ?? ''), $match);

        return $match[0] ?? '0';
    }

    /** Checks the PHP version against myparcel_required_php_version(). */
    function myparcel_is_php_version_supported(): bool
    {
        // PHP_VERSION can have a suffix, such as 8.3.6-0ubuntu0.24.04.5.
        $phpVersion = sprintf('%d.%d.%d', PHP_MAJOR_VERSION, PHP_MINOR_VERSION, PHP_RELEASE_VERSION);

        return version_compare($phpVersion, myparcel_required_php_version(), '>=');
    }

    /**
     * Returns the error for a PHP version that is too low.
     *
     * @param string $message translated message with placeholders for the required and the current PHP version
     */
    function myparcel_php_version_error(string $message): RuntimeException
    {
        return new RuntimeException(sprintf($message, myparcel_required_php_version(), PHP_VERSION));
    }
}

$autoload = __DIR__ . '/vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;
}
