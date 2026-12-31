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
     * Returns the error for a PHP or OpenCart version that is too low, or null when
     * both are supported. The PHP check comes first: below it, the vendor classes
     * may not load.
     *
     * @param callable(string): string $translate returns the admin language string for a key
     */
    function myparcel_compatibility_error(callable $translate): ?string
    {
        if (!myparcel_is_php_version_supported()) {
            return sprintf(
                $translate('error_php_version'),
                myparcel_required_php_version(),
                PHP_VERSION
            );
        }

        $minimum = MyParcelNL\OpenCart\Core\Support\OpenCartCompatibility::MINIMUM_VERSION;

        if (version_compare(VERSION, $minimum, '>=')) {
            return null;
        }

        return sprintf($translate('error_opencart_version'), $minimum, VERSION);
    }

    /**
     * Shows an error to the merchant who clicks an install button in the OpenCart
     * admin, and ends the request.
     */
    function myparcel_refuse_install(Opencart\System\Library\Response $response, string $error): never
    {
        // The install button only shows an error from a JSON response. OpenCart answers an
        // exception with plain text or a redirect, so the merchant would not see it.
        $response->addHeader('Content-Type: application/json');
        $response->setOutput(json_encode(['error' => $error]));
        $response->output();

        // OpenCart would replace this response with its own success message.
        exit;
    }
}

$autoload = __DIR__ . '/vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;
}
