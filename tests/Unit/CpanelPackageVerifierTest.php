<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use ZipArchive;

/**
 * deploy/cpanel/build-release.php --verify is the release workflow's gate
 * against shipping secrets, dev files or an incomplete package.
 */
final class CpanelPackageVerifierTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/testing/pkg_'.uniqid());
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/testing'));
        parent::tearDown();
    }

    /**
     * @return array<string, string>
     */
    private function goodEntries(): array
    {
        return [
            'release.json' => json_encode(['name' => 'stockflow', 'version' => '2.0.0', 'layout' => 'cpanel-v1', 'min_php' => '8.4.1', 'max_php' => '8.4']),
            'INSTALL.md' => '# install',
            'stockflow/artisan' => '<?php',
            'stockflow/VERSION' => '2.0.0',
            'stockflow/.env.example' => 'APP_KEY=',
            'stockflow/bootstrap/app.php' => '<?php',
            'stockflow/bootstrap/cache/.gitkeep' => '',
            'stockflow/storage/logs/.gitkeep' => '',
            'stockflow/vendor/autoload.php' => '<?php',
            'stockflow/database/seeders/DatabaseSeeder.php' => '<?php',
            'stockflow/database/seeders/RoleSeeder.php' => '<?php',
            'stockflow/vendor/laravel/framework/src/x.php' => '<?php',
            'stockflow/vendor/markbaker/complex/.github/workflows/main.yml' => 'ci',
            'public_html/index.php' => "<?php\nif (version_compare(PHP_VERSION, '8.4.1', '<')) { exit(1); }\n\$laravelPath = __DIR__ . '/../stockflow';\n",
            'public_html/.htaccess' => '',
            'public_html/build/manifest.json' => '{}',
        ];
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function verify(array $entries, string $name = 'stockflow-cpanel-2.0.0.zip'): Process
    {
        $path = $this->dir.'/'.$name;
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($entries as $entry => $contents) {
            $zip->addFromString($entry, $contents);
        }
        $zip->close();

        $process = new Process([
            (new PhpExecutableFinder)->find(),
            base_path('deploy/cpanel/build-release.php'),
            '--verify='.$path,
            '--version=2.0.0',
        ]);
        $process->run();

        return $process;
    }

    public function test_a_clean_package_passes(): void
    {
        $process = $this->verify($this->goodEntries());

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('Verified stockflow-cpanel-2.0.0.zip', $process->getOutput());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function forbiddenPaths(): array
    {
        return [
            '.env' => ['stockflow/.env'],
            '.env.testing' => ['stockflow/.env.testing'],
            'tests' => ['stockflow/tests/Feature/ExampleTest.php'],
            'e2e' => ['stockflow/e2e/login.spec.ts'],
            'screenshots' => ['stockflow/screenshots/dashboard.png'],
            'docker' => ['stockflow/docker/entrypoint.sh'],
            'Dockerfile' => ['stockflow/Dockerfile'],
            'HTTPS compose' => ['stockflow/docker-compose.https.yml'],
            'compose override' => ['stockflow/docker-compose.override.yaml'],
            'phpunit.xml' => ['stockflow/phpunit.xml'],
            'playwright config' => ['stockflow/playwright.config.ts'],
            'playwright audit config' => ['stockflow/playwright.audit.config.ts'],
            'named playwright config' => ['stockflow/playwright.smoke.config.js'],
            'node_modules' => ['stockflow/plugins/hello-world/ui/node_modules/x.js'],
            'dev dependency' => ['stockflow/vendor/phpunit/phpunit/src/x.php'],
            'user upload' => ['stockflow/storage/app/uploads/invoice.pdf'],
            'log' => ['stockflow/storage/logs/laravel.log'],
            'compiled cache' => ['stockflow/bootstrap/cache/config.php'],
            'plugin assets' => ['public_html/plugin-assets/x/ui.js'],
            'vite hot file' => ['public_html/hot'],
            'e2e seeder' => ['stockflow/database/seeders/E2ETestSeeder.php'],
            'e2e layout seeder' => ['stockflow/database/seeders/E2ELayoutSeeder.php'],
            'e2e UI audit seeder' => ['stockflow/database/seeders/E2EUiAuditSeeder.php'],
            'e2e stock reset seeder' => ['stockflow/database/seeders/E2EStockResetSeeder.php'],
            'e2e audit history seeder' => ['stockflow/database/seeders/E2EStockAuditHistorySeeder.php'],
            'e2e replenishment seeder' => ['stockflow/database/seeders/E2EVariantReplenishmentSeeder.php'],
            'future e2e seeder' => ['stockflow/database/seeders/E2EFutureSeeder.php'],
            'nested e2e seeder' => ['stockflow/database/seeders/QA/E2EFutureSeeder.php'],
            'screenshot seeder' => ['stockflow/database/seeders/ScreenshotSeeder.php'],
            'README demo seeder' => ['stockflow/database/seeders/ReadmeDemoSeeder.php'],
            'nested README demo seeder' => ['stockflow/database/seeders/QA/ReadmeDemoSeeder.php'],
            'generic demo seeder' => ['stockflow/database/seeders/DemoDataSeeder.php'],
        ];
    }

    #[DataProvider('forbiddenPaths')]
    public function test_a_forbidden_path_fails_the_package(string $path): void
    {
        $process = $this->verify($this->goodEntries() + [$path => 'x']);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString($path, $process->getErrorOutput());
    }

    public function test_a_package_without_a_manifest_fails(): void
    {
        $entries = $this->goodEntries();
        unset($entries['release.json']);

        $process = $this->verify($entries);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('release.json: missing', $process->getErrorOutput());
    }

    public function test_build_excludes_development_files_and_keeps_runtime_configuration_and_seeders(): void
    {
        $root = $this->dir.'/project';
        $developmentFiles = [
            'docker-compose.yml', 'docker-compose.prod.yml', 'docker-compose.https.yml', 'docker-compose.override.yaml',
            'playwright.config.ts', 'playwright.audit.config.ts', 'playwright.smoke.config.js',
            'database/seeders/E2ETestSeeder.php', 'database/seeders/E2ELayoutSeeder.php',
            'database/seeders/E2EUiAuditSeeder.php', 'database/seeders/E2EStockResetSeeder.php',
            'database/seeders/E2EStockAuditHistorySeeder.php', 'database/seeders/E2EVariantReplenishmentSeeder.php',
            'database/seeders/ScreenshotSeeder.php', 'database/seeders/QA/E2EFutureSeeder.php',
            'database/seeders/ReadmeDemoSeeder.php', 'database/seeders/DemoDataSeeder.php',
        ];
        $files = [
            'artisan' => '<?php',
            '.env.example' => 'APP_KEY=',
            'bootstrap/app.php' => '<?php',
            'vendor/autoload.php' => '<?php',
            'public/build/manifest.json' => '{}',
            'composer.json' => json_encode(['require' => ['php' => '^8.4.1']]),
            'composer.lock' => json_encode(['packages' => []]),
            'operations.yaml' => 'enabled: true',
            'database/seeders/DatabaseSeeder.php' => '<?php',
            'database/seeders/RoleSeeder.php' => '<?php',
            'database/seeders/PermissionSetSeeder.php' => '<?php',
        ];
        foreach (['build-release.php', 'index.php', '.htaccess', 'INSTALL.md'] as $file) {
            $files['deploy/cpanel/'.$file] = File::get(base_path('deploy/cpanel/'.$file));
        }
        foreach ($developmentFiles as $file) {
            $files[$file] = 'development fixture';
        }
        foreach ($files as $file => $contents) {
            File::ensureDirectoryExists(dirname($root.'/'.$file));
            File::put($root.'/'.$file, $contents);
        }

        $process = new Process([
            (new PhpExecutableFinder)->find(), $root.'/deploy/cpanel/build-release.php',
            '--version=2.0.0', '--out='.$this->dir.'/out',
        ], env: ['GITHUB_SHA' => str_repeat('a', 40)]);
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($this->dir.'/out/stockflow-cpanel-2.0.0.zip'));
        foreach ($developmentFiles as $file) {
            $this->assertFalse($zip->locateName('stockflow/'.$file), $file);
        }
        $this->assertNotFalse($zip->locateName('stockflow/operations.yaml'));
        foreach (['DatabaseSeeder', 'RoleSeeder', 'PermissionSetSeeder'] as $seeder) {
            $this->assertNotFalse($zip->locateName('stockflow/database/seeders/'.$seeder.'.php'));
        }
        $zip->close();
    }

    public function test_a_manifest_for_another_version_fails(): void
    {
        $entries = $this->goodEntries();
        $entries['release.json'] = json_encode(['version' => '1.9.0', 'layout' => 'cpanel-v1', 'min_php' => '8.4.1']);

        $process = $this->verify($entries);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('expected 2.0.0', $process->getErrorOutput());
    }
}
