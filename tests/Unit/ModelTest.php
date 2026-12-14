<?php
namespace Tests\Unit;

use App\Core\Connection;
use App\Models\Model;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ModelTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        // In-memory SQLite database injected into the Connection singleton
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, views INTEGER)');

        (new ReflectionProperty(Connection::class, 'pdo'))->setValue(null, $this->pdo);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Connection::class, 'pdo'))->setValue(null, null);
        parent::tearDown();
    }

    public function testCreateInsertsARecord(): void
    {
        (new TestPost())->create(['title' => 'Hello', 'views' => 3]);

        $row = $this->pdo->query('SELECT title, views FROM posts')->fetch();

        self::assertSame(['title' => 'Hello', 'views' => 3], $row);
    }

    public function testFindReturnsAModelInstanceOrNull(): void
    {
        $this->seed();

        $post = (new TestPost())->find(2);

        self::assertInstanceOf(TestPost::class, $post);
        self::assertSame('Second', $post->title);
        self::assertNull((new TestPost())->find(999));
    }

    public function testAllReturnsEveryRecordAsModels(): void
    {
        $this->seed();

        $posts = (new TestPost())->all();

        self::assertCount(3, $posts);
        self::assertContainsOnlyInstancesOf(TestPost::class, $posts);
    }

    public function testWhereFiltersSelectedColumns(): void
    {
        $this->seed();

        $rows = (new TestPost())->where('views', '>', 5)->select('title');

        self::assertSame([['title' => 'Second'], ['title' => 'Third']], $rows);
    }

    public function testChainedWheresAreCombinedWithAnd(): void
    {
        $this->seed();

        $rows = (new TestPost())
            ->where('views', '>', 5)
            ->where('title', 'LIKE', 'T%')
            ->select('title');

        self::assertSame([['title' => 'Third']], $rows);
    }

    public function testQueryBuilderIsResetAfterSelect(): void
    {
        $this->seed();
        $model = new TestPost();

        $model->where('views', '>', 5)->select('title');
        $rows = $model->select('title');

        self::assertCount(3, $rows);
    }

    public function testUpdateModifiesTheCurrentRecord(): void
    {
        $this->seed();
        $post = (new TestPost())->find(1);

        $post->update(['title' => 'Edited']);

        self::assertSame('Edited', (new TestPost())->find(1)->title);
        self::assertSame('Second', (new TestPost())->find(2)->title);
    }

    public function testDeleteRemovesTheCurrentRecord(): void
    {
        $this->seed();
        $post = (new TestPost())->find(1);

        $post->delete();

        self::assertNull((new TestPost())->find(1));
        self::assertCount(2, (new TestPost())->all());
    }

    private function seed(): void
    {
        $model = new TestPost();
        $model->create(['title' => 'First', 'views' => 1]);
        $model->create(['title' => 'Second', 'views' => 10]);
        $model->create(['title' => 'Third', 'views' => 20]);
    }
}

class TestPost extends Model
{
    protected string $table = 'posts';
}
