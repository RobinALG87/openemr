<?php

declare(strict_types=1);

namespace OpenEMR\Tests\Isolated\Modules\Installer;

use Installer\Controller\InstallerController;
use Installer\Model\InstModuleTable;
use OpenEMR\Core\OEGlobalsBag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

require_once dirname(__DIR__, 5) . '/interface/modules/zend_modules/module/Installer/src/Installer/Model/InstModule.php';
require_once dirname(__DIR__, 5) . '/interface/modules/zend_modules/module/Installer/src/Installer/Model/InstModuleTable.php';
require_once dirname(__DIR__, 5) . '/interface/modules/zend_modules/module/Installer/src/Installer/Controller/InstallerController.php';

final class InstallerControllerTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $originalGlobals = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['kernel', 'srcdir', 'baseModDir', 'customModDir', 'zendModDir'] as $key) {
            if (array_key_exists($key, $GLOBALS)) {
                $this->originalGlobals[$key] = $GLOBALS[$key];
            }
        }

        $globals = OEGlobalsBag::getInstance();
        $globals->set('kernel', null);
        $globals->set('srcdir', '/tmp/openemr/src');
        $globals->set('baseModDir', 'interface/modules/');
        $globals->set('customModDir', 'custom_modules');
        $globals->set('zendModDir', 'zend_modules');
    }

    protected function tearDown(): void
    {
        foreach (['kernel', 'srcdir', 'baseModDir', 'customModDir', 'zendModDir'] as $key) {
            if (array_key_exists($key, $this->originalGlobals)) {
                $GLOBALS[$key] = $this->originalGlobals[$key];
            } else {
                unset($GLOBALS[$key]);
            }
        }
        parent::tearDown();
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function modulePathProvider(): array
    {
        return [
            'custom module' => [InstModuleTable::MODULE_TYPE_CUSTOM, 'custom_modules'],
            'Zend module' => [InstModuleTable::MODULE_TYPE_ZEND, 'zend_modules/module'],
        ];
    }

    #[DataProvider('modulePathProvider')]
    public function testModulePathUsesTheRegisteredModuleType(int $moduleType, string $expectedDirectory): void
    {
        $controller = (new ReflectionClass(InstallerController::class))->newInstanceWithoutConstructor();
        $method = (new ReflectionClass($controller))->getMethod('getModulePath');

        $path = str_replace('\\', '/', (string) $method->invoke($controller, 'example-module', $moduleType));

        self::assertStringEndsWith('/interface/modules/' . $expectedDirectory . '/example-module', $path);
    }
}
