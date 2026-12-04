<?php

namespace Acidtumbleweed\PhpxeBulma\Tests;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use PHPUnit\Framework\TestCase;

/** The components, compiled with the real phpxe compiler and rendered by the runtime. */
final class BulmaTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/..';

    private static function Compiler(?string $prefix = null): Compiler
    {
        return new Compiler((new CompilerConfiguration())->AddPlugin(self::PLUGIN, $prefix, 'acidtumbleweed/phpxe-bulma'));
    }

    private static function Render(string $source, array $variables = [], ?Compiler $compiler = null): string
    {
        $compiler ??= self::Compiler();
        $loader = new AssemblyLoader(sys_get_temp_dir());
        $assembly = $compiler->Compile($source, 'test');
        foreach ($compiler->CompiledComponents() as $name => $component)
            $loader->Register("com/$name", $component);
        $ctx = $assembly->CreateContext($loader);
        foreach ($variables as $name => $value)
            $ctx->Set($name, $value);
        return $ctx->Render();
    }

    private static function TempDir(): string
    {
        $dir = sys_get_temp_dir() . '/phpxe-bulma-test-' . bin2hex(random_bytes(4));
        mkdir($dir);
        return $dir;
    }

    public function testEveryComponentGetsThePrefixAndCompiles(): void
    {
        $config = (new CompilerConfiguration())->AddPlugin(self::PLUGIN);
        $this->assertNotNull($config->Component('bulma-button'));
        $this->assertNull($config->Component('button'));
        $files = glob(self::PLUGIN . '/components/*.html');
        $this->assertGreaterThanOrEqual(30, count($files));
        foreach ($files as $file)
            $this->assertNotNull($config->Component('bulma-' . basename($file, '.html')), basename($file));
    }

    public function testModifiersBecomeBulmaClassesAndOtherAttributesPassThrough(): void
    {
        $this->assertSame('<button class="button is-primary is-large is-rounded" type="submit" data-x="1">Go</button>',
            self::Render('<bulma-button color="primary" size="large" rounded type="submit" data-x="1">Go</bulma-button>'));
        $this->assertSame('<a class="button is-link is-outlined" href="/x">Go</a>', self::Render('<bulma-button href="/x" color="link" outlined>Go</bulma-button>'));
    }

    /** class="..." joins the component's own classes (it used to land in a second class attribute, which browsers ignore). */
    public function testClassJoinsTheComponentsClasses(): void
    {
        $this->assertSame('<div class="box mt-4" id="x">hi</div>', self::Render('<bulma-box class="mt-4" id="x">hi</bulma-box>'));
        $this->assertSame('<div class="box">hi</div>', self::Render('<bulma-box>hi</bulma-box>'));
        $this->assertSame('<button class="button is-primary wide">Go</button>', self::Render('<bulma-button color="primary" class="wide">Go</bulma-button>'));

        // What each component needs to draw at all.
        $needs = ['breadcrumb' => 'items="{none}"', 'level' => 'items="{none}"', 'navbar' => 'items="{none}" brand="B"', 'tabs' => 'items="{none}"',
            'menu' => 'sections="{none}"', 'select' => 'options="{none}"', 'table' => 'rows="{none}" head="{none}"', 'pagination' => 'current="1" total="3" url="/p/%d"', 'image' => 'src="/a.png"', 'progress' => 'value="1" max="2"'];
        foreach (glob(self::PLUGIN . '/components/*.html') as $file)
        {
            $name = basename($file, '.html');
            if ($name === 'stylesheet')
                continue;
            $html = self::Render("<bulma-$name class=\"xp-test\" " . ($needs[$name] ?? '') . ">x</bulma-$name>", ['none' => []]);
            $this->assertStringContainsString('xp-test', $html, $name);
            $this->assertDoesNotMatchRegularExpression('/<[^>]*\\sclass="[^"]*"[^>]*\\sclass="/', $html, "$name has two class attributes: $html");
        }
    }

    public function testValuesAreEscaped(): void
    {
        $html = self::Render('<bulma-title size="3">{t}</bulma-title>', ['t' => '<script>x</script>']);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testPaginationUsesThePageWindowService(): void
    {
        $html = self::Render('<bulma-pagination current="6" total="12" url="/p/%d" />');
        $this->assertStringContainsString('<a class="pagination-previous" href="/p/5">', $html);
        $this->assertStringContainsString('<a class="pagination-link is-current" href="/p/6" aria-label="Page 6">6</a>', $html);
        $this->assertSame(2, substr_count($html, 'pagination-ellipsis'));
        $this->assertStringNotContainsString('url=', $html);
    }

    public function testNavbarItemsAndTheCurrentOne(): void
    {
        $html = self::Render('<bulma-navbar brand="B" items="{menu}" current="/b">x</bulma-navbar>', ['menu' => [['text' => 'A', 'url' => '/a'], ['text' => 'B', 'url' => '/b']]]);
        $this->assertStringContainsString('<a class="navbar-item" href="/a">A</a><a class="navbar-item is-active" href="/b">B</a>', preg_replace('/>\s+</', '><', $html));
    }

    public function testSelectedPicksAnOptionWithoutMarkingTheWrapper(): void
    {
        $html = self::Render('<bulma-select name="n" options="{o}" selected="b" color="info" rounded />',
            ['o' => [['value' => 'a', 'text' => 'A'], ['value' => 'b', 'text' => 'B']]]);
        $this->assertStringContainsString('<div class="select is-info is-rounded">', $html);
        $this->assertStringNotContainsString('is-selected', $html);
        $this->assertStringContainsString('<option value="b" selected>B</option>', $html);
        $this->assertStringContainsString('<option value="a">A</option>', $html);
        $this->assertStringContainsString('<select name="n">', $html);
    }

    public function testThePrefixCanBeChanged(): void
    {
        $this->assertSame('<span class="tag is-info">t</span>', self::Render('<b-tag color="info">t</b-tag>', [], self::Compiler('b-')));
    }

    public function testBuildBundlesTheRuntimeAndPublishesTheStylesheet(): void
    {
        $pages = self::TempDir();
        $out = self::TempDir();
        $public = self::TempDir();
        file_put_contents("$pages/index.html", '<bulma-button color="danger" size="small">x</bulma-button><bulma-pagination current="2" total="3" url="?p=%d" />');

        $config = (new CompilerConfiguration())->AddPlugin(self::PLUGIN, null, 'acidtumbleweed/phpxe-bulma')->SetPublicDirectory($public);
        $built = (new Compiler($config))->Build($pages, $out);

        $this->assertContains('com/bulma-button', $built);
        $this->assertFileExists("$out/runtime/acidtumbleweed-phpxe-bulma/Acidtumbleweed/PhpxeBulma/Modifiers.php");
        $this->assertFileExists("$public/plugins/acidtumbleweed/phpxe-bulma/bulma.min.css");

        $html = (new AssemblyLoader($out))->Context('index')->Render();
        $this->assertStringStartsWith('<button class="button is-danger is-small">x</button>', $html);
        $this->assertStringContainsString('class="pagination-link is-current" href="?p=2"', $html);
    }
}
