<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Language;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * Pairs the elements of a language version with those of the main language by
 * their structure, for websites whose versions were made before the editor
 * (Plus): within each pair of containers, elements that belong to no element
 * of the other language are paired in order where their type is the same
 * (longest common sequence of types), and the pair is stored as a link, as
 * "Link" would do it: the version counts as current for the main element as
 * it is now; a later change of the main element makes it outdated.
 *
 * Containers are the article pairs of a page (LanguageVersions::articleMap),
 * the posts of the languages (ElementPlaces) and, one level deeper each time,
 * every pair of linked elements that contain elements (accordion, element
 * group …): the elements in them are paired the same way.
 *
 * Elements left without a counterpart that show the same thing (the same
 * image, gallery, module …, the only one of its kind on each page) are paired
 * across the page as well. Only elements of the same type are ever paired,
 * and an element of the main language gets at most one element per language,
 * also when it was linked by hand to an element in another article.
 *
 * Once per container pair (tl_neo_fe_pairing; the page-wide pass once per
 * pair of pages, ptable "tl_page"): a link someone removed later is not made
 * again, and elements added later are not paired by position.
 *
 * Articles used to be paired by position, which shifted them after an article
 * only one language has. A pair made that way that the content of the articles
 * contradicts is replaced once: the links between its elements go with it (as
 * far as the user may change those elements) and the new pair is paired
 * afresh. Pairs found by content are marked and stay, also when a later change
 * of the content would make other articles look more alike.
 */
final class ElementPairing
{
    public const TABLE = 'tl_neo_fe_pairing';

    /** tl_neo_fe_pairing.matched of a pair of articles found by what they contain. */
    public const BY_CONTENT = 'content';

    private const MAX_DEPTH = 10;

    public function __construct(
        private readonly Connection $db,
        private readonly LanguageVersions $versions,
        private readonly ElementLinks $links,
        private readonly SourceHash $hashes,
    ) {
    }

    /**
     * The elements of the articles of a page and, inside them, of the elements
     * that contain elements.
     *
     * @param callable(array<string, mixed>): bool $mayLink whether the user may link this element of the version
     * @param list<int>                            $exclude elements not to pair (a new element: it is asked for)
     *
     * @return int the number of links made
     */
    public function pair(int $mainPageId, int $targetPageId, string $language, callable $mayLink, array $exclude = []): int
    {
        $made = 0;
        $map = $this->versions->articleMap($mainPageId, $targetPageId);
        [$blockedMain, $blockedTarget] = $this->forgetChangedPairs($mainPageId, $targetPageId, $map, $mayLink);

        foreach ($map as $mainArticle => $targetArticle) {
            // Still linked to the elements of an earlier pair this user may not undo.
            if (isset($blockedMain[$mainArticle]) || isset($blockedTarget[$targetArticle])) {
                continue;
            }

            $made += $this->pairContainer('tl_article', $mainArticle, $targetArticle, $language, $mayLink, 0, $exclude);
        }

        return $made + $this->pairBySameContent($mainPageId, $targetPageId, $language, $mayLink, $exclude);
    }

    /**
     * Elements of the two pages still without a counterpart after the pairs
     * of containers (e.g. in articles that were not paired, or moved into
     * another article) that show the same thing: the same type and the same
     * image, gallery, module, form, included element or video
     * (ArticleMatching::key), the only one of its kind on each page. Once per
     * pair of pages, like the containers.
     *
     * @param callable(array<string, mixed>): bool $mayLink
     * @param list<int>                            $exclude elements not to pair (a new element: it is asked for)
     */
    private function pairBySameContent(int $mainPageId, int $targetPageId, string $language, callable $mayLink, array $exclude = []): int
    {
        if (false !== $this->db->fetchOne('SELECT id FROM '.self::TABLE.' WHERE ptable = ? AND main_article = ? AND target_article = ?', ['tl_page', $mainPageId, $targetPageId])) {
            return 0;
        }

        $main = $this->pageElements($mainPageId);
        $target = $this->pageElements($targetPageId);
        $linkedMain = [];

        foreach ($this->links->ofMains(array_map('intval', array_column($main, 'id'))) as $mainId => $links) {
            foreach ($links as $link) {
                if ((string) $link['language'] === $language) {
                    $linkedMain[(int) $mainId] = true;
                }
            }
        }

        $linkedTarget = $this->links->ofElements(array_map('intval', array_column($target, 'id')));
        $groups = [];

        foreach ([[$main, $linkedMain, 0], [$target, $linkedTarget, 1]] as [$rows, $linked, $side]) {
            foreach ($rows as $row) {
                $key = ArticleMatching::key($row);

                if (null !== $key && !isset($linked[(int) $row['id']]) && !\in_array((int) $row['id'], $exclude, true)) {
                    $groups[$row['type'].'|'.$key][$side][] = $row;
                }
            }
        }

        $made = 0;

        foreach ($groups as $group) {
            if (1 !== \count($group[0] ?? []) || 1 !== \count($group[1] ?? []) || !$mayLink($group[1][0])) {
                continue;
            }

            $this->links->link((int) $group[0][0]['id'], (int) $group[1][0]['id'], $language, $this->hashes->of($group[0][0]));
            ++$made;
        }

        $this->db->insert(self::TABLE, ['tstamp' => time(), 'ptable' => 'tl_page', 'main_article' => $mainPageId, 'target_article' => $targetPageId, 'matched' => self::BY_CONTENT]);

        return $made;
    }

    /**
     * The elements of the articles of a page and of the elements in them.
     *
     * @return list<array<string, mixed>>
     */
    private function pageElements(int $pageId): array
    {
        $articles = array_map('intval', $this->db->fetchFirstColumn('SELECT id FROM tl_article WHERE pid = ? AND tstamp > 0', [$pageId]));
        $rows = [];
        $pids = $articles;
        $ptable = 'tl_article';

        for ($depth = 0; [] !== $pids && $depth <= self::MAX_DEPTH; ++$depth) {
            $level = $this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE ptable = ? AND pid IN (?) AND tstamp > 0 ORDER BY pid, sorting', [$ptable, $pids], [ParameterType::STRING, ArrayParameterType::INTEGER]);
            array_push($rows, ...$level);
            $pids = array_map('intval', array_column($level, 'id'));
            $ptable = 'tl_content';
        }

        return $rows;
    }

    /**
     * The elements of one pair of containers ($ptable: tl_article, tl_content
     * or the table of a post) and, recursively, of the linked elements in
     * them that contain elements.
     *
     * @param callable(array<string, mixed>): bool $mayLink
     * @param list<int>                            $exclude elements not to pair
     *
     * @return int the number of links made
     */
    public function pairContainer(string $ptable, int $mainPid, int $targetPid, string $language, callable $mayLink, int $depth = 0, array $exclude = []): int
    {
        $made = 0;
        $keep = static fn (array $row): bool => !\in_array((int) $row['id'], $exclude, true);
        $main = array_values(array_filter($this->elements($ptable, $mainPid), $keep));
        $target = array_values(array_filter($this->elements($ptable, $targetPid), $keep));
        $targetIds = array_map('intval', array_column($target, 'id'));

        if (false === $this->db->fetchOne('SELECT id FROM '.self::TABLE.' WHERE ptable = ? AND main_article = ? AND target_article = ?', [$ptable, $mainPid, $targetPid])) {
            $made = $this->pairElements($ptable, $mainPid, $targetPid, $main, $target, $language, $mayLink);
        }

        if ($depth >= self::MAX_DEPTH) {
            return $made;
        }

        // One level deeper: the elements in each pair of linked elements (also of pairs linked before).
        $mainIds = array_map('intval', array_column($main, 'id'));
        $containers = $this->withChildren([...$mainIds, ...$targetIds]);

        foreach ($this->links->ofMains($mainIds) as $mainId => $links) {
            foreach ($links as $link) {
                $element = (int) $link['element'];

                if (\in_array($element, $targetIds, true) && (isset($containers[$mainId]) || isset($containers[$element]))) {
                    $made += $this->pairContainer('tl_content', $mainId, $element, $language, $mayLink, $depth + 1, $exclude);
                }
            }
        }

        return $made;
    }

    /**
     * Pairs of articles of the two pages made before by their position: one
     * the content confirms is marked as found by content; one it contradicts
     * goes with the links between its elements, as far as the user may change
     * those elements (as for "Remove link").
     *
     * @param array<int, int>                      $map     main article => article of the version, as paired now
     * @param callable(array<string, mixed>): bool $mayLink
     *
     * @return array{0: array<int, true>, 1: array<int, true>} articles of the main page and of the version still bound to an earlier pair
     */
    private function forgetChangedPairs(int $mainPageId, int $targetPageId, array $map, callable $mayLink): array
    {
        $blocked = [[], []];
        $mainArticles = array_map('intval', $this->db->fetchFirstColumn('SELECT id FROM tl_article WHERE pid = ?', [$mainPageId]));
        $targetArticles = array_map('intval', $this->db->fetchFirstColumn('SELECT id FROM tl_article WHERE pid = ?', [$targetPageId]));

        if ([] === $mainArticles || [] === $targetArticles) {
            return $blocked;
        }

        $earlier = $this->db->fetchAllAssociative(
            'SELECT id, main_article, target_article FROM '.self::TABLE." WHERE ptable = 'tl_article' AND matched = '' AND main_article IN (?) AND target_article IN (?)",
            [$mainArticles, $targetArticles],
            [ArrayParameterType::INTEGER, ArrayParameterType::INTEGER],
        );

        foreach ($earlier as $pair) {
            $mainArticle = (int) $pair['main_article'];
            $targetArticle = (int) $pair['target_article'];

            if (($map[$mainArticle] ?? null) === $targetArticle) {
                $this->db->update(self::TABLE, ['matched' => self::BY_CONTENT], ['id' => (int) $pair['id']]);

                continue;
            }

            $links = [];
            $pairs = [];
            $this->linksBetween('tl_article', $mainArticle, $targetArticle, 0, $links, $pairs);

            foreach ($links as [, $targetRow]) {
                if (!$mayLink($targetRow)) {
                    $blocked[0][$mainArticle] = true;
                    $blocked[1][$targetArticle] = true;

                    continue 2;
                }
            }

            foreach ($links as [$linkId]) {
                $this->links->unlink($linkId);
            }

            foreach ($pairs as [$ptable, $mainPid, $targetPid]) {
                $this->db->delete(self::TABLE, ['ptable' => $ptable, 'main_article' => $mainPid, 'target_article' => $targetPid]);
            }
        }

        return $blocked;
    }

    /**
     * The links between the elements of two containers and of the elements in
     * them, and the pairs of containers they make.
     *
     * @param list<array{0: int, 1: array<string, mixed>}> $links link ID and the element of the version
     * @param list<array{0: string, 1: int, 2: int}>       $pairs
     */
    private function linksBetween(string $ptable, int $mainPid, int $targetPid, int $depth, array &$links, array &$pairs): void
    {
        $pairs[] = [$ptable, $mainPid, $targetPid];
        $mainIds = array_map('intval', array_column($this->elements($ptable, $mainPid), 'id'));
        $targetRows = [];

        foreach ($this->elements($ptable, $targetPid) as $row) {
            $targetRows[(int) $row['id']] = $row;
        }

        foreach ($this->links->ofMains($mainIds) as $mainId => $mainLinks) {
            foreach ($mainLinks as $link) {
                $element = (int) $link['element'];

                if (!isset($targetRows[$element])) {
                    continue;
                }

                $links[] = [(int) $link['id'], $targetRows[$element]];

                if ($depth < self::MAX_DEPTH) {
                    $this->linksBetween('tl_content', (int) $mainId, $element, $depth + 1, $links, $pairs);
                }
            }
        }
    }

    /**
     * @param list<array<string, mixed>>           $main
     * @param list<array<string, mixed>>           $target
     * @param callable(array<string, mixed>): bool $mayLink
     */
    private function pairElements(string $ptable, int $mainPid, int $targetPid, array $main, array $target, string $language, callable $mayLink): int
    {
        $targetIds = array_map('intval', array_column($target, 'id'));

        // Main elements with a counterpart in this language (in this container or elsewhere, e.g. linked by hand to
        // an element of another article), and elements of the version linked to anything.
        $linkedMain = [];

        foreach ($this->links->ofMains(array_map('intval', array_column($main, 'id'))) as $mainId => $links) {
            foreach ($links as $link) {
                if ((string) $link['language'] === $language || \in_array((int) $link['element'], $targetIds, true)) {
                    $linkedMain[(int) $mainId] = true;
                }
            }
        }

        $linkedTarget = $this->links->ofElements($targetIds);
        $main = array_values(array_filter($main, static fn (array $row): bool => !isset($linkedMain[(int) $row['id']])));
        $target = array_values(array_filter($target, static fn (array $row): bool => !isset($linkedTarget[(int) $row['id']])));

        // Nothing of the version to pair yet (e.g. an empty article): ask again next time.
        if ([] === $target) {
            return 0;
        }

        $pairs = self::align($main, $target);

        foreach ($pairs as [, $targetRow]) {
            if (!$mayLink($targetRow)) {
                // Not this user's to decide: leave the container for one who may.
                return 0;
            }
        }

        foreach ($pairs as [$mainRow, $targetRow]) {
            $this->links->link((int) $mainRow['id'], (int) $targetRow['id'], $language, $this->hashes->of($mainRow));
        }

        $this->db->insert(self::TABLE, ['tstamp' => time(), 'ptable' => $ptable, 'main_article' => $mainPid, 'target_article' => $targetPid, 'matched' => self::BY_CONTENT]);

        return \count($pairs);
    }

    /**
     * Pairs of the two lists in order where the type is the same: the longest
     * common sequence of types, so an element only one side has does not shift
     * the rest.
     *
     * @param list<array<string, mixed>> $main
     * @param list<array<string, mixed>> $target
     *
     * @return list<array{0: array<string, mixed>, 1: array<string, mixed>}>
     */
    public static function align(array $main, array $target): array
    {
        $n = \count($main);
        $m = \count($target);
        $length = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; --$i) {
            for ($j = $m - 1; $j >= 0; --$j) {
                $length[$i][$j] = $main[$i]['type'] === $target[$j]['type']
                    ? $length[$i + 1][$j + 1] + 1
                    : max($length[$i + 1][$j], $length[$i][$j + 1]);
            }
        }

        $pairs = [];

        for ($i = 0, $j = 0; $i < $n && $j < $m;) {
            if ($main[$i]['type'] === $target[$j]['type'] && $length[$i][$j] === $length[$i + 1][$j + 1] + 1) {
                $pairs[] = [$main[$i], $target[$j]];
                ++$i;
                ++$j;
            } elseif ($length[$i + 1][$j] >= $length[$i][$j + 1]) {
                ++$i;
            } else {
                ++$j;
            }
        }

        return $pairs;
    }

    /** @return list<array<string, mixed>> elements of the container in order */
    private function elements(string $ptable, int $pid): array
    {
        return $this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE ptable = ? AND pid = ? AND tstamp > 0 ORDER BY sorting', [$ptable, $pid]);
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, true> the elements among them that contain elements
     */
    private function withChildren(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $pids = $this->db->fetchFirstColumn("SELECT DISTINCT pid FROM tl_content WHERE ptable = 'tl_content' AND pid IN (?) AND tstamp > 0", [$ids], [ArrayParameterType::INTEGER]);

        return array_fill_keys(array_map('intval', $pids), true);
    }
}
