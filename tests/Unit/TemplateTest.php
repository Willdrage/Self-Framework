<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Checks the regex rules of the template engine (config/template.php)
 * that turn view syntax into PHP.
 */
class TemplateTest extends TestCase
{
    private function compile(string $template): string
    {
        $rules = require __DIR__ . '/../../config/template.php';
        foreach ($rules as $pattern => $replacement) {
            $template = preg_replace($pattern, $replacement, $template);
        }
        return $template;
    }

    private function render(string $template, array $data = []): string
    {
        $file = tempnam(sys_get_temp_dir(), 'tpl_');
        file_put_contents($file, $this->compile($template));
        extract($data);
        ob_start();
        include $file;
        unlink($file);
        return ob_get_clean();
    }

    public function testEchoIsEscaped(): void
    {
        self::assertSame(
            '<?php echo htmlspecialchars($name); ?>',
            $this->compile('{{ $name }}')
        );
        self::assertSame('&lt;b&gt;Ariel&lt;/b&gt;', $this->render('{{ $name }}', ['name' => '<b>Ariel</b>']));
    }

    public function testForeachLoop(): void
    {
        $html = $this->render('@foreach($items as $item){{ $item }},@endforeach', ['items' => ['a', 'b', 'c']]);

        self::assertSame('a,b,c,', $html);
    }

    public function testIfElseifElse(): void
    {
        $template = '@if($n > 10)big@elseif($n > 5)medium@else small@endif';

        self::assertSame('big', $this->render($template, ['n' => 20]));
        self::assertSame('medium', $this->render($template, ['n' => 7]));
        self::assertSame(' small', $this->render($template, ['n' => 1]));
    }
}
