<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests\Language;

use Neo\FrontendEditorBundle\Language\ArticleMatching;
use Neo\FrontendEditorBundle\Language\ElementPreview;
use PHPUnit\Framework\TestCase;

class ElementPreviewTest extends TestCase
{
    private const IMAGE = "\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11\x11";

    private const PHOTO = "\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22\x22";

    public function testAGalleryShowsItsImagesEvenWithAnImageLeftFromAnEarlierType(): void
    {
        $gallery = ['type' => 'gallery', 'singleSRC' => self::IMAGE, 'multiSRC' => serialize([self::PHOTO])];

        $this->assertSame('multiSRC', ElementPreview::field($gallery));
        $this->assertStringStartsWith('files:', (string) ArticleMatching::key($gallery));
    }

    public function testAGalleryWithoutImagesShowsNothing(): void
    {
        $this->assertNull(ElementPreview::field(['type' => 'gallery', 'singleSRC' => self::IMAGE, 'multiSRC' => serialize([])]));
        $this->assertNull(ElementPreview::field(['type' => 'gallery', 'multiSRC' => null]));
    }

    public function testATextShowsItsImageOnlyWithAddImage(): void
    {
        $this->assertSame('singleSRC', ElementPreview::field(['type' => 'text', 'addImage' => '1', 'singleSRC' => self::IMAGE]));
        $this->assertNull(ElementPreview::field(['type' => 'text', 'addImage' => '', 'singleSRC' => self::IMAGE]));
        $this->assertNull(ArticleMatching::key(['type' => 'text', 'addImage' => '', 'singleSRC' => self::IMAGE]));
    }

    public function testAnImageAndOtherTypesShowTheirImage(): void
    {
        $this->assertSame('singleSRC', ElementPreview::field(['type' => 'image', 'singleSRC' => self::IMAGE, 'multiSRC' => serialize([self::PHOTO])]));
        $this->assertSame('multiSRC', ElementPreview::field(['type' => 'slider', 'singleSRC' => '', 'multiSRC' => serialize([self::PHOTO])]));
        $this->assertNull(ElementPreview::field(['type' => 'headline']));
    }
}
