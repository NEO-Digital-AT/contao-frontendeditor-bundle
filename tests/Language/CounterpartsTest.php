<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests\Language;

use Neo\FrontendEditorBundle\Language\Counterparts;
use Neo\FrontendEditorBundle\Language\ElementLinks;
use Neo\FrontendEditorBundle\Tests\Support\TestDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Three languages: German is the main language, English and French are
 * versions. Elements 1–3 are German, 11–13 English, 21–23 French.
 */
#[CoversClass(Counterparts::class)]
final class CounterpartsTest extends TestCase
{
    private ElementLinks $links;

    private Counterparts $counterparts;

    protected function setUp(): void
    {
        $this->links = new ElementLinks(TestDatabase::create('tl_neo_fe_link'));
        $this->counterparts = new Counterparts($this->links);
    }

    public function testAnElementOfTheMainLanguageBelongsToItselfAndAVersionToItsLink(): void
    {
        $this->links->link(1, 11, 'en', 'h');

        $this->assertSame([1 => 1, 2 => 2], $this->counterparts->hubs([1, 2], true));
        $this->assertSame([11 => 1], $this->counterparts->hubs([11, 12], false), 'an element without a link belongs to nothing');
    }

    public function testOnlyElementsOfTheSameTypeAreLinked(): void
    {
        $this->assertSame(Counterparts::TYPE, $this->plan(['id' => 1, 'type' => 'headline'], true, 'de', ['id' => 11, 'type' => 'gallery'], false, 'en'));
    }

    public function testTheLinkGoesFromTheMainLanguageWhicheverSideItIsOn(): void
    {
        $expected = ['main' => 1, 'element' => 11, 'language' => 'en', 'exists' => false];

        $this->assertSame($expected, $this->plan($this->headline(1), true, 'de', $this->headline(11), false, 'en'));
        $this->assertSame($expected, $this->plan($this->headline(11), false, 'en', $this->headline(1), true, 'de'), 'from the English page');
    }

    public function testAnElementLinkedToAnotherOneIsNotLinkedAgainUntilThatLinkIsRemoved(): void
    {
        $this->links->link(2, 11, 'en', 'h');

        $this->assertSame(Counterparts::LINKED, $this->plan($this->headline(1), true, 'de', $this->headline(11), false, 'en'), 'the English element belongs to another one');

        $this->links->link(1, 12, 'en', 'h');

        $this->assertSame(Counterparts::LINKED, $this->plan($this->headline(1), true, 'de', $this->headline(13), false, 'en'), 'the German element has its English element');
        $this->assertSame(['main' => 1, 'element' => 21, 'language' => 'fr', 'exists' => false], $this->plan($this->headline(1), true, 'de', $this->headline(21), false, 'fr'), 'one element per language');

        $this->links->unlink((int) $this->links->ofElement(12)['id']);

        $this->assertSame(['main' => 1, 'element' => 13, 'language' => 'en', 'exists' => false], $this->plan($this->headline(1), true, 'de', $this->headline(13), false, 'en'));
    }

    public function testTwoVersionsAreLinkedThroughTheMainLanguage(): void
    {
        $this->links->link(1, 11, 'en', 'h');

        $this->assertSame(['main' => 1, 'element' => 21, 'language' => 'fr', 'exists' => false], $this->plan($this->headline(11), false, 'en', $this->headline(21), false, 'fr'), 'English to French: French to the German element');
        $this->assertSame(['main' => 1, 'element' => 21, 'language' => 'fr', 'exists' => false], $this->plan($this->headline(21), false, 'fr', $this->headline(11), false, 'en'), 'the other way round');
        $this->assertSame(Counterparts::UNRELATED, $this->plan($this->headline(12), false, 'en', $this->headline(22), false, 'fr'), 'neither belongs to the main language');

        $this->links->link(1, 21, 'fr', 'h');

        $this->assertTrue($this->plan($this->headline(11), false, 'en', $this->headline(21), false, 'fr')['exists'], 'already counterparts through the German element');

        $this->links->link(2, 12, 'en', 'h');

        $this->assertSame(Counterparts::LINKED, $this->plan($this->headline(12), false, 'en', $this->headline(21), false, 'fr'), 'they belong to two different German elements');
    }

    /** @return array<string, mixed> */
    private function headline(int $id): array
    {
        return ['id' => $id, 'type' => 'headline'];
    }

    /**
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    private function plan(array $a, bool $aIsMain, string $aLanguage, array $b, bool $bIsMain, string $bLanguage): array|string
    {
        return $this->counterparts->plan($a, $aIsMain, $aLanguage, $b, $bIsMain, $bLanguage);
    }
}
