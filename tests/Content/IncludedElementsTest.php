<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests\Content;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Neo\FrontendEditorBundle\Content\IncludedElements;
use Neo\FrontendEditorBundle\Language\ElementLinks;
use Neo\FrontendEditorBundle\Language\ElementPlaces;
use Neo\FrontendEditorBundle\Language\LanguageVersions;
use Neo\FrontendEditorBundle\Tests\Support\EditorFixture;
use Neo\FrontendEditorBundle\Tests\Support\Unused;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Page 2 (article 7) shows elements of page 24 (article 40), for example boxes
 * a module's template includes with {{insert_content::…}}, and one of page 30
 * (article 31), which the user may not open.
 */
#[CoversClass(IncludedElements::class)]
final class IncludedElementsTest extends TestCase
{
    use EditorFixture;

    protected function setUp(): void
    {
        $this->setUpEditor();

        foreach ([7 => 2, 40 => 24, 31 => 30] as $article => $page) {
            $this->db->insert('tl_article', ['id' => $article, 'pid' => $page, 'tstamp' => 1, 'title' => 'Article']);
        }

        $this->element(100, 'tl_article', 7);
        $this->element(101, 'tl_content', 100);
        $this->element(102, 'tl_content', 101);
        $this->element(200, 'tl_article', 40);
        $this->element(201, 'tl_content', 200);
        $this->element(202, 'tl_article', 40);
        $this->element(300, 'tl_article', 31);
        $this->element(500, 'tl_article', 40, 0);
        $this->contao = static fn (string $attribute, mixed $subject): bool => ContaoCorePermissions::USER_CAN_ACCESS_PAGE !== $attribute || 30 !== $subject;
    }

    protected function tearDown(): void
    {
        $this->tearDownContao();
    }

    public function testTheRequestIsReadAsPairsOfElementAndHost(): void
    {
        $this->assertSame([200 => 100, 202 => 0, 5 => 7], IncludedElements::parse('200.100, 202.0,abc,0.4,1.x,200.7,5.7'));
        $this->assertSame([], IncludedElements::parse(''));
        $this->assertCount(IncludedElements::MAX, IncludedElements::parse(implode(',', array_map(static fn (int $id): string => $id.'.0', range(1, 400)))));
    }

    public function testThePageItselfHasItsElementsAndTheirChildren(): void
    {
        $ids = $this->included()->pageElementIds(2);
        sort($ids);

        $this->assertSame([100, 101, 102], $ids);
        $this->assertSame([], $this->included()->pageElementIds(99));
    }

    public function testOnlyElementsOfOtherPagesTheUserMayOpenByHost(): void
    {
        $hosts = IncludedElements::parse('200.100,201.100,202.102,101.100,300.100,400.100,500.100');
        $byHost = $this->included()->byHost($hosts, 2);

        $this->assertSame([100, 102], array_keys($byHost));
        $this->assertSame([200], array_map(static fn (array $row): int => (int) $row['id'], $byHost[100]), 'not the page\'s own 101, not 300 of a page the user may not open, not 400 (missing) and 500 (a draft); 201 comes with the element that contains it');
        $this->assertSame([202], array_map(static fn (array $row): int => (int) $row['id'], $byHost[102]), 'also inside an element in an element');
        $this->assertSame([], $this->included()->byHost([101 => 0, 102 => 100], 2), 'only the page\'s own elements');
    }

    public function testOnlyWhatTheContentShowsNotTheLayout(): void
    {
        $this->assertSame([], $this->included()->byHost([200 => 0, 202 => 0], 2), 'no host: the layout (header, footer, popup) stays as it is');
        $this->assertSame([], $this->included()->byHost([200 => 300, 202 => 999], 2), 'the host must be content of the page');
        $this->assertSame([100], array_keys($this->included()->byHost([200 => 100, 202 => 0], 2)));
    }

    public function testAnElementIsOnlyShownWhereTheUserMayOpenItsPage(): void
    {
        $rows = $this->db->fetchAllAssociativeIndexed('SELECT id, tl_content.* FROM tl_content WHERE id IN (200, 201, 300)');
        $allowed = [];

        $this->assertTrue($this->included()->mayAccess($rows[200], $allowed));
        $this->assertTrue($this->included()->mayAccess($rows[201], $allowed), 'inside an element: the page of that element');
        $this->assertFalse($this->included()->mayAccess($rows[300], $allowed), 'a counterpart on a page outside the page mounts');
        $this->assertSame([24 => true, 30 => false], $allowed, 'one answer per page');
    }

    private function element(int $id, string $ptable, int $pid, int $tstamp = 1): void
    {
        $this->db->insert('tl_content', ['id' => $id, 'pid' => $pid, 'ptable' => $ptable, 'sorting' => 128, 'tstamp' => $tstamp, 'type' => 'text']);
    }

    private function included(): IncludedElements
    {
        return new IncludedElements(
            $this->db,
            $this->editorSecurity(),
            new ElementPlaces($this->db, $this->framework(), Unused::instance(LanguageVersions::class), new ElementLinks($this->db)),
        );
    }
}
