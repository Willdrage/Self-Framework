<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../console/files.php';
require_once __DIR__ . '/../../console/commands/controller.php';
require_once __DIR__ . '/../../console/commands/model.php';
require_once __DIR__ . '/../../console/commands/migration.php';

/**
 * Tests the code generators of the CLI (php artisan.php …)
 * inside a temporary project directory.
 */
class ConsoleTest extends TestCase
{
    private string $cwd;
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cwd = getcwd();
        $this->dir = sys_get_temp_dir() . '/self-framework-' . uniqid();
        mkdir($this->dir . '/app/Models', 0777, true);
        mkdir($this->dir . '/database/migrations', 0777, true);
        chdir($this->dir);
        ob_start();
    }

    protected function tearDown(): void
    {
        ob_end_clean();
        chdir($this->cwd);
        $this->removeDir($this->dir);
        parent::tearDown();
    }

    public function testMakeModelUsesPluralLowercaseTable(): void
    {
        makeModel('post', 'model');

        $content = file_get_contents('app/Models/Post.php');
        self::assertStringContainsString('namespace App\Models;', $content);
        self::assertStringContainsString('class Post extends Model', $content);
        self::assertStringContainsString("protected \$table = 'posts';", $content);
    }

    public function testMakeControllerInSubfolderSetsNamespace(): void
    {
        makeController('admin/UserController', 'controller');

        $content = file_get_contents('app/Controllers/Admin/UserController.php');
        self::assertStringContainsString('namespace App\Controllers\Admin;', $content);
        self::assertStringContainsString('use App\Controllers\Controller;', $content);
        self::assertStringContainsString('public function index()', $content);
    }

    public function testMakeResourceControllerHasCrudMethods(): void
    {
        makeController('PostController', 'resource');

        $content = file_get_contents('app/Controllers/PostController.php');
        foreach (['index', 'show', 'create', 'store', 'edit', 'update', 'delete'] as $method) {
            self::assertStringContainsString("function {$method}(", $content);
        }
    }

    public function testMakeMigrationIsTimestamped(): void
    {
        makeMigration('create_posts_table', 'migration');

        $files = glob('database/migrations/*_create_posts_table.php');
        self::assertCount(1, $files);
        self::assertMatchesRegularExpression('#/\d{4}_\d{2}_\d{2}_\d{6}_create_posts_table\.php$#', $files[0]);
        self::assertIsArray(require $files[0]);
    }

    public function testExistingFileIsNotOverwritten(): void
    {
        file_put_contents('app/Models/Post.php', 'original');

        $created = createFiles('app/Models/Post.php', 'new content', 'model');

        self::assertFalse($created);
        self::assertSame('original', file_get_contents('app/Models/Post.php'));
    }

    private function removeDir(string $dir): void
    {
        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        ) as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($dir);
    }
}
