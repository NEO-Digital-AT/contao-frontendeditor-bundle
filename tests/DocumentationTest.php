<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests;

use Neo\FrontendEditorBundle\Documentation;
use PHPUnit\Framework\TestCase;

final class DocumentationTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'nfe-composer-');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    public function testTheAddressOfComposerJsonInTheLanguageOfTheUser(): void
    {
        $docs = $this->documentation(['support' => ['docs' => 'https://example.org/acme/editor/tree/main/docs/']]);

        $this->assertSame('https://example.org/acme/editor/tree/main/docs/de', $docs->url('de'));
        $this->assertSame('https://example.org/acme/editor/tree/main/docs/en', $docs->url('en_GB'));
        $this->assertSame('https://example.org/acme/editor/tree/main/docs/en', $docs->url('fr'), 'no French folder: English');
    }

    public function testNoLinkWithoutAnAddress(): void
    {
        $this->assertNull($this->documentation(['support' => ['source' => 'https://example.org/acme/editor']])->url('de'));
        $this->assertNull($this->documentation(['support' => ['docs' => 'javascript:alert(1)']])->url('de'), 'only a web address');
        $this->assertNull((new Documentation('/nonexistent/composer.json'))->url('de'));
    }

    public function testTheExtensionNamesItsDocumentation(): void
    {
        $url = (new Documentation())->url('de');

        $this->assertNotNull($url, 'composer.json of the extension has support.docs');
        $this->assertStringEndsWith('/docs/de', $url);
        $this->assertDirectoryExists(\dirname(__DIR__).'/docs/de/usage');
    }

    /** @param array<string, mixed> $composer */
    private function documentation(array $composer): Documentation
    {
        file_put_contents($this->file, json_encode($composer, JSON_THROW_ON_ERROR));

        return new Documentation($this->file);
    }
}
