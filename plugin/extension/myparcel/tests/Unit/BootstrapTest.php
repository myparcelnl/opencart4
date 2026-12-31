<?php

declare(strict_types=1);

namespace MyParcelNL\OpenCart\Core\Tests\Unit;

use MyParcelNL\OpenCart\Core\Support\OpenCartCompatibility;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap.php';

/**
 * Runs each refused install in a new PHP process, on a copy of the extension.
 * The PHP version of the tests is supported, so for a PHP version that is too
 * low the composer.json of the copy requires PHP 99.
 */
final class BootstrapTest extends TestCase
{
    private const TOO_LOW = '^99.0';

    private const OPENCART_TOO_LOW = '4.1.0.2';

    private const PHP_VERSION_MESSAGE = 'MyParcel requires PHP %s or newer; this store runs %s.';

    private const OPENCART_VERSION_MESSAGE = 'MyParcel requires OpenCart %s or newer; this store runs %s.';

    public function testReadsTheLowestPhpVersionFromComposerJson(): void
    {
        self::assertSame('8.3', myparcel_required_php_version());
    }

    public function testSupportsThePhpVersionThatComposerJsonRequires(): void
    {
        self::assertTrue(myparcel_is_php_version_supported());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function installs(): array
    {
        return [
            'module'   => ['admin/controller/module/myparcel.php', 'Opencart\Admin\Controller\Extension\Myparcel\Module\Myparcel'],
            'shipping' => ['admin/controller/shipping/myparcel.php', 'Opencart\Admin\Controller\Extension\Myparcel\Shipping\Myparcel'],
        ];
    }

    /**
     * @dataProvider installs
     */
    public function testRefusesTheInstallOnAPhpVersionThatIsTooLow(string $file, string $class): void
    {
        self::assertSame(
            json_encode(['error' => sprintf(self::PHP_VERSION_MESSAGE, '99.0', PHP_VERSION)]),
            $this->runInExtensionCopy(
                self::TOO_LOW,
                OpenCartCompatibility::MINIMUM_VERSION,
                $this->installCode($file, $class, self::PHP_VERSION_MESSAGE)
            )
        );
    }

    /**
     * @dataProvider installs
     */
    public function testRefusesTheInstallOnAnOpenCartVersionThatIsTooLow(string $file, string $class): void
    {
        // The copy has no vendor, so the class with the minimum version is loaded here.
        $code = sprintf('require %s;', var_export(dirname(__DIR__, 2) . '/src/Support/OpenCartCompatibility.php', true))
            . $this->installCode($file, $class, self::OPENCART_VERSION_MESSAGE);

        self::assertSame(
            json_encode(['error' => sprintf(
                self::OPENCART_VERSION_MESSAGE,
                OpenCartCompatibility::MINIMUM_VERSION,
                self::OPENCART_TOO_LOW
            )]),
            $this->runInExtensionCopy('^8.3', self::OPENCART_TOO_LOW, $code)
        );
    }

    /** Returns the code that installs the given controller, with the given text as every language string. */
    private function installCode(string $file, string $class, string $message): string
    {
        // Except for the response, every OpenCart service that the install and its
        // rollback use answers with the message, which only the language service reads.
        return sprintf(
            'require DIR_EXTENSION . "myparcel/%s";'
            . '$service = new class() { public function __call(string $name, array $arguments) { return %s; } };'
            . '$registry = new \Opencart\System\Engine\Registry();'
            . '$registry->set("response", new \Opencart\System\Library\Response());'
            . 'foreach (["load", "language", "document", "user", "model_user_user_group", "model_setting_extension", "model_setting_event"] as $key) { $registry->set($key, $service); }'
            . '(new \%s($registry))->install();'
            . 'echo "the install continued";',
            $file,
            var_export($message, true),
            $class
        );
    }

    /**
     * Runs the given code in a new PHP process, on a copy of the extension without
     * its vendor and with the given PHP constraint and OpenCart version. Returns
     * what the code printed.
     */
    private function runInExtensionCopy(string $phpConstraint, string $openCartVersion, string $code): string
    {
        $extensions = sys_get_temp_dir() . '/myparcel-extension-' . bin2hex(random_bytes(4)) . '/';
        $copy       = $extensions . 'myparcel';
        $source     = dirname(__DIR__, 2);

        mkdir($copy . '/vendor', 0777, true);
        copy($source . '/bootstrap.php', $copy . '/bootstrap.php');
        exec(sprintf('cp -R %s %s %s', escapeshellarg($source . '/admin'), escapeshellarg($source . '/catalog'), escapeshellarg($copy)));
        file_put_contents($copy . '/composer.json', json_encode(['require' => ['php' => $phpConstraint]]));
        file_put_contents($copy . '/vendor/autoload.php', '<?php');

        $script = sprintf(
            'define("DIR_EXTENSION", %s); define("VERSION", %s); require %s; %s',
            var_export($extensions, true),
            var_export($openCartVersion, true),
            var_export(dirname(__DIR__) . '/Support/OpenCartStubs.php', true),
            $code
        );

        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1', $output);
        exec('rm -rf ' . escapeshellarg($extensions));

        return implode("\n", $output);
    }
}
