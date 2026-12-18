<?php

declare(strict_types=1);

namespace MyParcelNL\OpenCart\Core\Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap.php';

/**
 * The test PHP version is supported, so the install for a PHP version that is
 * too low runs in a new PHP process, on a copy of the extension whose
 * composer.json requires PHP 99.
 */
final class BootstrapTest extends TestCase
{
    private const TOO_LOW = '^99.0';

    private const PHP_VERSION_MESSAGE = 'MyParcel requires PHP %s or newer; this store runs %s.';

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
        // Every OpenCart service that the install and its rollback use answers with
        // the message template, which only the language service reads.
        $code = sprintf(
            'require DIR_EXTENSION . "myparcel/%s";'
            . '$service = new class() { public function __call(string $name, array $arguments) { return %s; } };'
            . '$registry = new \Opencart\System\Engine\Registry();'
            . 'foreach (["load", "language", "document", "user", "model_user_user_group", "model_setting_extension", "model_setting_event"] as $key) { $registry->set($key, $service); }'
            . 'try { (new \%s($registry))->install(); } catch (\RuntimeException $exception) { echo $exception->getMessage(); }',
            $file,
            var_export(self::PHP_VERSION_MESSAGE, true),
            $class
        );

        self::assertSame(
            sprintf(self::PHP_VERSION_MESSAGE, '99.0', PHP_VERSION),
            $this->runInExtensionCopy(self::TOO_LOW, $code)
        );
    }

    /**
     * Copies the extension without its vendor into a new folder, next to a
     * composer.json with the given php constraint. Then runs the given code in a
     * new PHP process, with the OpenCart stubs of the tests, and returns what it
     * printed.
     */
    private function runInExtensionCopy(string $phpConstraint, string $code): string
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
            'define("DIR_EXTENSION", %s); define("VERSION", "4.1.0.3"); require %s; %s',
            var_export($extensions, true),
            var_export(dirname(__DIR__) . '/Support/OpenCartStubs.php', true),
            $code
        );

        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1', $output);
        exec('rm -rf ' . escapeshellarg($extensions));

        return implode("\n", $output);
    }
}
