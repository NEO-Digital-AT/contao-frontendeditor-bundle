<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests\Language;

use Neo\FrontendEditorBundle\Language\ArticleMatching;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Articles of a language version paired with those of the main language by
 * what they contain.
 */
#[CoversClass(ArticleMatching::class)]
final class ArticleMatchingTest extends TestCase
{
    /**
     * A start page whose English version has its articles in another order: the
     * gallery and the text with the motto come right after the introduction,
     * on the German page further down. Pairing by position paired the rooms
     * with the gallery and everything after it with the wrong article.
     */
    public function testArticlesInAnotherOrderArePairedByWhatTheyContain(): void
    {
        $de = [
            $this->article(1, 'Intro', [['text']]),
            $this->article(2, '4 Boxes - Zimmer', [['headline'], ['text'], ['image', 'singleSRC' => 'rooms.jpg'], ['text'], ['image', 'singleSRC' => 'suite.jpg']]),
            $this->article(3, 'Separator', [['module', 'module' => 9]]),
            $this->article(4, 'Galerie', [['gallery', 'multiSRC' => 'a.jpg,b.jpg']]),
            $this->article(5, 'Hotel', [['text'], ['image', 'singleSRC' => 'house.jpg'], ['text']]),
            $this->article(6, 'Separator', [['module', 'module' => 9]]),
            $this->article(7, 'Angebote', [['headline'], ['text'], ['image', 'singleSRC' => 'offer.jpg'], ['text']]),
            $this->article(8, 'Separator', [['module', 'module' => 9]]),
            $this->article(9, 'Text', [['text'], ['text']]),
            $this->article(10, 'Karte', [['module', 'module' => 4]]),
        ];
        $en = [
            $this->article(21, 'Intro', [['text']]),
            $this->article(22, 'Galerie', [['gallery', 'multiSRC' => 'a.jpg,b.jpg']]),
            $this->article(23, 'Text', [['text'], ['text']]),
            $this->article(24, 'Separator', [['module', 'module' => 9]]),
            $this->article(25, '4 Boxes - Zimmer', [['headline'], ['text'], ['image', 'singleSRC' => 'rooms.jpg'], ['text'], ['image', 'singleSRC' => 'suite.jpg']]),
            $this->article(26, 'Separator', [['module', 'module' => 9]]),
            $this->article(27, 'Hotel', [['text'], ['image', 'singleSRC' => 'house.jpg'], ['text']]),
            $this->article(28, 'Separator', [['module', 'module' => 9]]),
            $this->article(29, 'Angebote', [['headline'], ['text'], ['image', 'singleSRC' => 'offer.jpg'], ['text']]),
            $this->article(30, 'Karte', [['module', 'module' => 4], ['text']]),
        ];

        $map = ArticleMatching::match($de, $en);

        $this->assertSame(21, $map[1]);
        $this->assertSame(25, $map[2], 'the rooms with the rooms, not with the gallery');
        $this->assertSame(22, $map[4]);
        $this->assertSame(27, $map[5]);
        $this->assertSame(29, $map[7]);
        $this->assertSame(23, $map[9], 'the motto text, wherever it stands');
        $this->assertSame(30, $map[10]);
        // The separators keep their order among themselves.
        $this->assertSame([24, 26, 28], [$map[3], $map[6], $map[8]]);
    }

    public function testAnArticleOnlyTheVersionHasDoesNotShiftTheOthers(): void
    {
        $de = [
            $this->article(1, 'Intro', [['text']]),
            $this->article(2, 'Zimmer', [['headline'], ['image', 'singleSRC' => 'rooms.jpg']]),
            $this->article(3, 'Anfahrt', [['headline'], ['module', 'module' => 4]]),
        ];
        $en = [
            $this->article(21, 'Intro', [['text']]),
            $this->article(22, 'Gallery', [['gallery', 'multiSRC' => 'a.jpg']]),
            $this->article(23, 'Rooms', [['headline'], ['image', 'singleSRC' => 'rooms.jpg']]),
            $this->article(24, 'Directions', [['headline'], ['module', 'module' => 4]]),
        ];

        $this->assertSame([1 => 21, 2 => 23, 3 => 24], ArticleMatching::match($de, $en));
    }

    public function testTheSameStructureIsPairedInOrder(): void
    {
        $de = [$this->article(1, 'A', [['text']]), $this->article(2, 'B', [['text']]), $this->article(3, 'C', [['text']])];
        $en = [$this->article(21, 'X', [['text']]), $this->article(22, 'Y', [['text']]), $this->article(23, 'Z', [['text']])];

        $this->assertSame([1 => 21, 2 => 22, 3 => 23], ArticleMatching::match($de, $en));
    }

    public function testAVersionThatSaysLessStillBelongsToItsArticle(): void
    {
        $de = [$this->article(1, 'Hotel', [['text'], ['image', 'singleSRC' => 'a.jpg'], ['text'], ['image', 'singleSRC' => 'b.jpg']])];
        $en = [$this->article(21, 'About', [['text']])];

        $this->assertSame([1 => 21], ArticleMatching::match($de, $en), 'left over in order: one type in common');
    }

    public function testArticlesWithNothingInCommonStayUnpaired(): void
    {
        $de = [$this->article(1, 'Zimmer', [['headline'], ['module', 'module' => 4]])];
        $en = [$this->article(21, 'Galerie', [['gallery', 'multiSRC' => 'a.jpg']])];

        $this->assertSame([], ArticleMatching::match($de, $en));
    }

    public function testAnEmptyArticleOfANewVersionTakesTheArticleAtItsPlace(): void
    {
        $de = [$this->article(1, 'Start', [['headline'], ['text']])];
        $en = [$this->article(21, 'Home', [])];

        $this->assertSame([1 => 21], ArticleMatching::match($de, $en), 'the place the elements are taken over to');
    }

    public function testEmptyArticlesArePairedByTitleThenInOrder(): void
    {
        $de = [$this->article(1, 'Platzhalter', []), $this->article(2, 'Leer', [])];
        $en = [$this->article(21, 'Leer', []), $this->article(22, 'Other', [])];

        $this->assertSame([1 => 22, 2 => 21], ArticleMatching::match($de, $en));
    }

    public function testTheSameImageWeighsMoreThanTheSameType(): void
    {
        $de = [$this->article(1, 'Suite', [['image', 'singleSRC' => 'suite.jpg']])];
        $en = [
            $this->article(21, 'Pool', [['image', 'singleSRC' => 'pool.jpg']]),
            $this->article(22, 'Suite', [['image', 'singleSRC' => 'suite.jpg']]),
        ];

        $this->assertSame([1 => 22], ArticleMatching::match($de, $en));
    }

    public function testKeyIsWhatAnElementShowsInEveryLanguage(): void
    {
        $this->assertSame('module:9', ArticleMatching::key(['type' => 'module', 'module' => 9]));
        $this->assertSame('file:'.bin2hex("\x01\xff"), ArticleMatching::key(['type' => 'image', 'singleSRC' => "\x01\xff"]));
        $this->assertNull(ArticleMatching::key(['type' => 'text', 'singleSRC' => null, 'module' => 0]));
    }

    /**
     * @param list<array<int|string, mixed>> $elements type first, then fields
     *
     * @return array{id: int, title: string, elements: list<array<string, mixed>>}
     */
    private function article(int $id, string $title, array $elements): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'elements' => array_map(static fn (array $element): array => ['type' => $element[0]] + array_filter($element, static fn ($key): bool => \is_string($key), ARRAY_FILTER_USE_KEY), $elements),
        ];
    }
}
