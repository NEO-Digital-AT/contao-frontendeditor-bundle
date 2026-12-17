<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Content;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Neo\FrontendEditorBundle\Language\ElementPlaces;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Content elements a page shows that are stored somewhere else: included
 * through an insert tag ({{insert_content::…}}, {{insert_article::…}}) in a
 * template, a module, a form field or a text, for example boxes kept on a
 * hidden page and placed by the template of a module. Contao renders them
 * like the page's own elements, so the page in edit mode marks them as well
 * (ContentMarkerListener); the editor sends the marked IDs that are not the
 * page's own, each with its host: the innermost element of the page that
 * shows it (0: none, for example a module of the layout).
 *
 * Only the content counts: elements a content element of the page shows (in
 * one of its articles or in a post it shows). What the layout includes
 * (header, footer, a popup of a form field) is left as it is. Only elements of
 * pages the user may open are returned, and none that is an element of the
 * page itself. An element inside another included element (an accordion
 * section) is left out: it comes with the element that contains it.
 */
final class IncludedElements
{
    /** At most this many elements per request. */
    public const MAX = 300;

    private const MAX_DEPTH = 10;

    public function __construct(
        private readonly Connection $db,
        private readonly Security $security,
        private readonly ElementPlaces $places,
    ) {
    }

    /**
     * The pairs of the editor's request, "id.host,id.host" (host 0: none),
     * in the order of the page.
     *
     * @return array<int, int> element ID => host ID
     */
    public static function parse(string $query): array
    {
        $hosts = [];

        foreach (\array_slice(explode(',', $query), 0, self::MAX) as $pair) {
            if (1 === preg_match('/^(\d{1,10})\.(\d{1,10})$/', trim($pair), $match) && (int) $match[1] > 0) {
                $hosts[(int) $match[1]] ??= (int) $match[2];
            }
        }

        return $hosts;
    }

    /**
     * The rows of the included elements by host, in the order given.
     *
     * @param array<int, int> $hosts element ID => host ID (parse())
     * @param int             $pageId the page that shows them
     *
     * @return array<int, list<array<string, mixed>>> host ID => rows of tl_content
     */
    public function byHost(array $hosts, int $pageId): array
    {
        $own = array_flip($this->pageElementIds($pageId));
        $content = $this->contentHosts(array_values(array_unique($hosts)), $own, $pageId);
        $ids = array_values(array_filter(array_keys($hosts), static fn (int $id): bool => !isset($own[$id]) && isset($content[$hosts[$id]])));

        if ([] === $ids) {
            return [];
        }

        $rows = [];

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE id IN (?) AND tstamp > 0', [$ids], [ArrayParameterType::INTEGER]) as $row) {
            $rows[(int) $row['id']] = $row;
        }

        $byHost = [];
        $allowed = [];

        foreach ($ids as $id) {
            $row = $rows[$id] ?? null;

            // An element inside another included element comes with that element.
            if (null === $row || ('tl_content' === $row['ptable'] && isset($rows[(int) $row['pid']]))) {
                continue;
            }

            if ($this->mayAccess($row, $allowed)) {
                $byHost[$hosts[$id]][] = $row;
            }
        }

        return $byHost;
    }

    /**
     * The hosts that are content of the page: its own elements and those of
     * the posts it shows (their page is this one), not 0 (the layout).
     *
     * @param list<int>        $hosts
     * @param array<int, int> $own   IDs of the page's own elements (flipped)
     *
     * @return array<int, true>
     */
    private function contentHosts(array $hosts, array $own, int $pageId): array
    {
        $content = [];
        $others = [];

        foreach ($hosts as $host) {
            if (isset($own[$host])) {
                $content[$host] = true;
            } elseif ($host > 0) {
                $others[] = $host;
            }
        }

        if ([] !== $others) {
            foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE id IN (?) AND tstamp > 0', [$others], [ArrayParameterType::INTEGER]) as $row) {
                if ($pageId === $this->places->pageOf($row)) {
                    $content[(int) $row['id']] = true;
                }
            }
        }

        return $content;
    }

    /**
     * The IDs of the page's own elements: those of its articles and,
     * recursively, of the elements in them.
     *
     * @return list<int>
     */
    public function pageElementIds(int $pageId): array
    {
        $ids = array_map('intval', $this->db->fetchFirstColumn(
            "SELECT c.id FROM tl_content c JOIN tl_article a ON a.id = c.pid WHERE c.ptable = 'tl_article' AND a.pid = ?",
            [$pageId],
        ));
        $level = $ids;

        for ($depth = 0; [] !== $level && $depth < self::MAX_DEPTH; ++$depth) {
            $level = array_map('intval', $this->db->fetchFirstColumn(
                "SELECT id FROM tl_content WHERE ptable = 'tl_content' AND pid IN (?)",
                [$level],
                [ArrayParameterType::INTEGER],
            ));
            array_push($ids, ...$level);
        }

        return $ids;
    }

    /**
     * Whether the user may access the page an element is stored on (Contao's
     * page mounts): only then are its texts sent to the editor.
     *
     * @param array<string, mixed> $row     a row of tl_content
     * @param array<int, bool>     $allowed answers per page, kept for the request
     */
    public function mayAccess(array $row, array &$allowed = []): bool
    {
        $page = $this->places->pageOf($row);

        return $allowed[$page] ??= $page > 0 && $this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_PAGE, $page);
    }

}
