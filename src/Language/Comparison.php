<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Language;

use Contao\Controller;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Neo\FrontendEditorBundle\Content\IncludedElements;
use Neo\FrontendEditorBundle\Content\PageStructure;
use Neo\FrontendEditorBundle\Posts\PostTypes;
use Neo\FrontendEditorBundle\Security\ElementAccess;

/**
 * The page that is open ("left") next to one other language version of it
 * ("right"), seen from the open page: per article of the open page its
 * elements in their order, each with its counterpart in the other language
 * (Counterparts: both belong to the same element of the main language,
 * wherever it stands there) and the state of the translation. After an
 * element that contains elements (accordion, element group …) follow the
 * elements in it, one level deeper ("depth"). Elements of the other language
 * without a counterpart follow at the end of their container; nothing is
 * moved. The posts shown on the page (news, events …) follow as groups of
 * their own. Elements the open page shows from somewhere else (included
 * through an insert tag, IncludedElements) follow the element that shows
 * them, one level deeper, each with its counterpart in the other language
 * wherever that is stored (only those an element of the page shows: header,
 * footer and other parts of the layout stay as they are). They name where they
 * are stored ("included") and the pages their translations are made between
 * ("pages"), and are never copied ("adopt" null): the other page would not
 * show the copy. Either side may be the main language, or neither (two
 * versions: their elements are counterparts through the main language).
 *
 * States: current (translated or confirmed since the last change of the
 * element of the main language), outdated (that element changed since),
 * missing (no counterpart on the right), unlinked (element on the right
 * without a counterpart on the left). "into" names the side translations go
 * into: the version, or the right side between two versions. "adopt" says
 * how a missing element is copied into the other side's container (an
 * element of the main language, copied into a version, or one of a version
 * copied into the main language), null where that is not possible. Each
 * element names whether it is empty and, for an image or a gallery, its
 * pictures (ElementPreview).
 */
final class Comparison
{
    public const CURRENT = 'current';

    public const OUTDATED = 'outdated';

    public const MISSING = 'missing';

    public const UNLINKED = 'unlinked';

    private const MAX_DEPTH = 10;

    /** @var array<string, mixed> what build() works with */
    private array $run = [];

    public function __construct(
        private readonly Connection $db,
        private readonly ContaoFramework $framework,
        private readonly LanguageVersions $versions,
        private readonly ElementLinks $links,
        private readonly Counterparts $counterparts,
        private readonly PageStructure $structure,
        private readonly SourceHash $hashes,
        private readonly TranslationUnits $units,
        private readonly ElementAccess $access,
        private readonly PostTypes $postTypes,
        private readonly ElementPreview $previews,
        private readonly ElementPlaces $places,
        private readonly IncludedElements $included,
    ) {
    }

    /**
     * @param list<array{table: string, left: int|null, right: int|null}> $posts    posts shown on the page: the post on the
     *                                                                              left page and on the right page
     * @param array<int, list<array<string, mixed>>>                      $included elements the left page shows from
     *                                                                              somewhere else, by host (IncludedElements)
     *
     * @return array<string, mixed>
     */
    public function build(int $leftPageId, int $rightPageId, int $mainPageId, array $posts = [], array $included = []): array
    {
        $this->framework->initialize();
        Controller::loadDataContainer('tl_content');
        System::loadLanguageFile('default');

        $leftPage = PageModel::findWithDetails($leftPageId);
        $rightPage = PageModel::findWithDetails($rightPageId);
        $leftArticles = $this->articles($leftPageId);
        $rightArticles = $this->articles($rightPageId);
        $articlePairs = $this->articlePairs($leftPageId, $rightPageId, $mainPageId);
        $leftTree = $this->tree('tl_article', array_map('intval', array_column($leftArticles, 'id')));
        $rightTree = $this->tree('tl_article', array_map('intval', array_column($rightArticles, 'id')));

        foreach ($posts as $post) {
            $leftTree += null !== $post['left'] ? $this->tree($post['table'], [$post['left']]) : [];
            $rightTree += null !== $post['right'] ? $this->tree($post['table'], [$post['right']]) : [];
        }

        foreach ($included as $host => $rows) {
            $leftTree['included:'.$host] = $rows;
            $leftTree += $this->tree('tl_content', array_map(static fn (array $row): int => (int) $row['id'], $rows));
        }

        $mainSide = $leftPageId === $mainPageId ? 'left' : ($rightPageId === $mainPageId ? 'right' : null);
        $leftById = $this->byId($leftTree);
        $leftHubs = $this->counterparts->hubs(array_keys($leftById), 'left' === $mainSide);
        $rightTree += $this->includedCounterparts($included, $leftHubs, $this->byId($rightTree), 'right' === $mainSide, (string) $rightPage?->language);
        $rightById = $this->byId($rightTree);
        $rightHubs = $this->counterparts->hubs(array_keys($rightById), 'right' === $mainSide);
        $rightByHub = [];

        foreach ($rightHubs as $id => $hub) {
            $rightByHub[$hub] ??= $id;
        }

        $this->run = [
            'left' => $leftTree,
            'right' => $rightTree,
            'leftById' => $leftById,
            'rightById' => $rightById,
            'leftHubs' => $leftHubs,
            'rightHubs' => $rightHubs,
            'rightByHub' => $rightByHub,
            // The links of the elements of the versions: the state of a pair, and the link "Remove link" removes.
            'versionLinks' => $this->links->ofElements(array_keys(match ($mainSide) {
                'left' => $rightById,
                'right' => $leftById,
                default => $leftById + $rightById,
            })),
            'hubRows' => $this->hubRows(array_unique([...array_values($leftHubs), ...array_values($rightHubs)]), $leftById + $rightById),
            'mainSide' => $mainSide,
            'pages' => ['left' => $leftPageId, 'right' => $rightPageId, 'main' => $mainPageId],
            'languages' => ['left' => (string) $leftPage?->language, 'right' => (string) $rightPage?->language],
            'parents' => $this->parents($leftTree, $rightTree),
            'used' => [],
            'reserved' => self::reserved($leftHubs, $rightByHub),
        ];

        $groups = [];

        foreach ($leftArticles as $article) {
            $rightArticleId = $articlePairs[(int) $article['id']] ?? null;
            $groups[] = [
                'kind' => 'article',
                'left' => $this->articleData($article),
                'right' => null !== $rightArticleId ? $this->articleData($this->findArticle($rightArticles, $rightArticleId)) : null,
                'rows' => $this->rows('tl_article', (int) $article['id'], $rightArticleId, 0),
            ];
        }

        // Articles of the other language that belong to no article of the open page.
        foreach ($rightArticles as $article) {
            if (!\in_array((int) $article['id'], $articlePairs, true)) {
                $groups[] = ['kind' => 'article', 'left' => null, 'right' => $this->articleData($article), 'rows' => $this->rows('tl_article', null, (int) $article['id'], 0)];
            }
        }

        foreach ($posts as $post) {
            $groups[] = [
                'kind' => 'post',
                'left' => null !== $post['left'] ? $this->postData($post['table'], $post['left']) : null,
                'right' => null !== $post['right'] ? $this->postData($post['table'], $post['right']) : null,
                'rows' => $this->rows($post['table'], $post['left'], $post['right'], 0),
            ];
        }

        $this->run = [];

        return [
            'left' => $this->pageData($leftPage, $leftPageId, $mainPageId),
            'right' => $this->pageData($rightPage, $rightPageId, $mainPageId),
            'main' => $mainPageId,
            'groups' => $groups,
        ];
    }

    /**
     * Elements of the other language that belong to an element of the open
     * page ($leftHubs: element => hub; $rightByHub: hub => element). Each is
     * shown next to that element, wherever it is: an element in an earlier
     * container is not listed as unlinked there first, which would leave its
     * element of the open page without it (an assignment across articles).
     *
     * @param array<int, int> $leftHubs
     * @param array<int, int> $rightByHub
     *
     * @return array<int, true>
     */
    public static function reserved(array $leftHubs, array $rightByHub): array
    {
        $reserved = [];

        foreach (array_unique(array_values($leftHubs)) as $hub) {
            if (isset($rightByHub[$hub])) {
                $reserved[(int) $rightByHub[$hub]] = true;
            }
        }

        return $reserved;
    }

    /**
     * The rows of one pair of containers ($ptable/$leftPid on the left,
     * $ptable/$rightPid on the right; null: none), each followed by the rows
     * of the elements in it and of those it shows from somewhere else.
     * $included: rows of included elements (ptable "included", keyed by the
     * host on both sides) and of the elements in them.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(string $ptable, int|null $leftPid, int|null $rightPid, int $depth, bool $included = false): array
    {
        $rows = [];
        $mainSide = $this->run['mainSide'];
        $included = $included || 'included' === $ptable;
        $top = 'included' === $ptable;

        foreach (null !== $leftPid ? $this->run['left'][$ptable.':'.$leftPid] ?? [] : [] as $left) {
            $hub = $this->run['leftHubs'][(int) $left['id']] ?? null;
            $rightId = null !== $hub ? $this->run['rightByHub'][$hub] ?? null : null;
            $right = null !== $rightId && !isset($this->run['used'][$rightId]) ? $this->run['rightById'][$rightId] : null;

            if (null !== $right) {
                $this->run['used'][(int) $right['id']] = true;
            }

            // Translations go into the version; between two versions into the right one.
            $into = 'right' === $mainSide ? 'left' : 'right';
            $version = 'left' === $into ? $left : $right;
            $link = null !== $version ? $this->run['versionLinks'][(int) $version['id']] ?? null : null;
            $mainRow = null !== $hub ? $this->run['hubRows'][$hub] ?? null : null;
            [$from, $to] = 'left' === $into ? [$right, $left] : [$left, $right];

            $rows[] = [
                'left' => $this->element($left, 'left', $top),
                'right' => null !== $right ? $this->element($right, 'right', $top) : null,
                'hub' => $hub,
                'link' => null !== $right && null !== $link ? (int) $link['id'] : null,
                'into' => $into,
                // Texts of the side translated from whose counterpart is still empty.
                'open' => null !== $right ? \count(array_filter($this->units->pair($from, $to, $this->run['languages']['left' === $into ? 'right' : 'left'], $this->run['languages'][$into]), static fn (array $unit): bool => $unit['place'] && '' === trim($unit['target']))) : 0,
                'status' => match (true) {
                    null === $right => self::MISSING,
                    null !== $link && null !== $mainRow && $this->hashes->of($mainRow) !== (string) $link['source_hash'] => self::OUTDATED,
                    default => self::CURRENT,
                },
                'depth' => $depth,
                'leftParent' => $leftPid,
                'rightParent' => $rightPid,
                'adopt' => null === $right && !$included ? $this->adoption($left, 'left', $hub, $rightPid) : null,
                ...($included ? $this->stored($left, $right) : []),
            ];

            if ($depth < self::MAX_DEPTH) {
                array_push($rows, ...$this->rows('tl_content', (int) $left['id'], null !== $right ? (int) $right['id'] : null, $depth + 1, $included));

                // What this element shows from somewhere else.
                if (isset($this->run['left']['included:'.(int) $left['id']])) {
                    array_push($rows, ...$this->rows('included', (int) $left['id'], (int) $left['id'], $depth + 1));
                }
            }
        }

        foreach (null !== $rightPid ? $this->run['right'][$ptable.':'.$rightPid] ?? [] : [] as $right) {
            // Used already, or it stands next to its element of the open page (also in another article).
            if (isset($this->run['used'][(int) $right['id']]) || isset($this->run['reserved'][(int) $right['id']])) {
                continue;
            }

            $this->run['used'][(int) $right['id']] = true;
            $hub = $this->run['rightHubs'][(int) $right['id']] ?? null;
            $rows[] = [
                'left' => null,
                'right' => $this->element($right, 'right', $top),
                'hub' => $hub,
                'link' => null,
                'into' => 'right' === $mainSide ? 'left' : 'right',
                'open' => 0,
                'status' => self::UNLINKED,
                'depth' => $depth,
                'leftParent' => $leftPid,
                'rightParent' => $rightPid,
                'adopt' => $included ? null : $this->adoption($right, 'right', $hub, $leftPid),
                ...($included ? $this->stored(null, $right) : []),
            ];

            // The elements in it have no container on the left yet either.
            if ($depth < self::MAX_DEPTH) {
                array_push($rows, ...$this->rows('tl_content', null, (int) $right['id'], $depth + 1, $included));
            }
        }

        return $rows;
    }

    /**
     * How an element of side $side without a counterpart is copied into the
     * other side's container $parent: an element of the main language (or
     * the element of the main language it belongs to) into a version, an
     * element of a version into the main language. Null without a container
     * there, without the right to copy, or between two versions for an
     * element that belongs to no element of the main language.
     *
     * @param array<string, mixed> $row
     *
     * @return array{id: int, page: int, main: bool}|null
     */
    private function adoption(array $row, string $side, int|null $hub, int|null $parent): array|null
    {
        if (null === $parent) {
            return null;
        }

        $other = 'left' === $side ? 'right' : 'left';
        $page = $this->run['pages'][$other];

        // Into the main language: a copy of this element of a version.
        if ($this->run['mainSide'] === $other) {
            return $this->access->canUpdate($row) && $this->access->canCopyInto($row, $parent) ? ['id' => (int) $row['id'], 'page' => $page, 'main' => true] : null;
        }

        // Into a version: a copy of the element of the main language (this one, or the one it belongs to).
        $id = $this->run['mainSide'] === $side ? (int) $row['id'] : $hub;

        return null !== $id ? ['id' => $id, 'page' => $page, 'main' => false] : null;
    }

    /**
     * The element as the editor shows it, with its pictures and whether it is
     * empty: no text, no picture, no other content (module, form, file …)
     * and no elements in it.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function element(array $row, string $side, bool $included = false): array
    {
        $data = $this->structure->element($row, $this->run['languages'][$side]);

        // An included element stays where it is stored: deleting it here would leave the page that shows it without it.
        if ($included) {
            $data = ['canMove' => false, 'canCopy' => false, 'canToggle' => false, 'canDelete' => false] + $data;
        }

        $preview = $this->previews->of($row);
        $data['preview'] = $preview;
        $data['empty'] = null === $preview
            && null === ArticleMatching::key($row)
            && !isset($this->run['parents'][(int) $row['id']])
            && [] !== $data['sources']
            && [] === array_filter($data['sources'], static fn (array $source): bool => self::hasText($source));

        return $data;
    }

    /** @param array<string, mixed> $source */
    private static function hasText(array $source): bool
    {
        $value = (string) ($source['value'] ?? '');

        if ('rich' === ($source['kind'] ?? '')) {
            $value = strip_tags($value, '<img><iframe><video><audio><svg><object><embed><picture>');
        }

        return '' !== trim(str_replace(["\u{a0}", '&nbsp;'], ' ', $value));
    }

    /**
     * The counterparts of the included elements in the other language,
     * wherever they are stored, keyed by the host of the element on the left
     * ("included:host"), with the elements in them: the element of the main
     * language they belong to, or its version in that language.
     *
     * @param array<int, list<array<string, mixed>>> $included  host => rows of the left side
     * @param array<int, int>                         $leftHubs  element of the left side => element of the main language
     * @param array<int, array<string, mixed>>        $rightById elements already on the right side
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function includedCounterparts(array $included, array $leftHubs, array $rightById, bool $rightIsMain, string $rightLanguage): array
    {
        $hubs = [];

        foreach ($included as $rows) {
            foreach ($rows as $row) {
                if (null !== ($hub = $leftHubs[(int) $row['id']] ?? null)) {
                    $hubs[] = $hub;
                }
            }
        }

        if ([] === $hubs) {
            return [];
        }

        $inLanguage = [];

        foreach ($rightIsMain ? [] : $this->links->ofMains(array_values(array_unique($hubs))) as $main => $links) {
            foreach ($links as $link) {
                if ((string) $link['language'] === $rightLanguage) {
                    $inLanguage[(int) $main] = (int) $link['element'];
                }
            }
        }

        $tree = [];
        $allowed = [];

        foreach ($included as $host => $rows) {
            $ids = [];

            foreach ($rows as $row) {
                $hub = $leftHubs[(int) $row['id']] ?? null;
                $id = null === $hub ? null : ($rightIsMain ? $hub : $inLanguage[$hub] ?? null);

                if (null !== $id && !isset($rightById[$id])) {
                    $ids[] = $id;
                }
            }

            if ([] === $ids) {
                continue;
            }

            $found = [];

            // Only counterparts stored on pages the user may access (their texts are shown).
            foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE id IN (?) AND tstamp > 0', [$ids], [ArrayParameterType::INTEGER]) as $row) {
                if ($this->included->mayAccess($row, $allowed)) {
                    $found[(int) $row['id']] = $row;
                }
            }

            $tree['included:'.$host] = array_values(array_filter(array_map(static fn (int $id): array|null => $found[$id] ?? null, $ids)));
            $tree += $this->tree('tl_content', array_keys($found));
        }

        return $tree;
    }

    /**
     * Where the elements of a row of included elements are stored, and the
     * pages their translations are made between (the translation window
     * finds an element on its own page).
     *
     * @param array<string, mixed>|null $left
     * @param array<string, mixed>|null $right
     *
     * @return array{included: array{page: string, pageId: int, article: string}, pages: array{left: int|null, right: int|null}}
     */
    private function stored(array|null $left, array|null $right): array
    {
        $row = $left ?? $right;
        $pageId = $this->places->pageOf($row);
        $top = $this->places->top($row);
        $article = 'tl_article' === ($top['ptable'] ?? null) ? (int) $top['pid'] : 0;

        $this->run['titles']['p'.$pageId] ??= (string) $this->db->fetchOne('SELECT title FROM tl_page WHERE id = ?', [$pageId]);
        $this->run['titles']['a'.$article] ??= $article > 0 ? (string) $this->db->fetchOne('SELECT title FROM tl_article WHERE id = ?', [$article]) : '';

        return [
            'included' => ['page' => $this->run['titles']['p'.$pageId], 'pageId' => $pageId, 'article' => $this->run['titles']['a'.$article]],
            'pages' => ['left' => null !== $left ? $this->places->pageOf($left) : null, 'right' => null !== $right ? $this->places->pageOf($right) : null],
        ];
    }

    /**
     * Which article of the right page belongs to which article of the left
     * page: through the articles of the main page (LanguageVersions).
     *
     * @return array<int, int> left article ID => right article ID
     */
    private function articlePairs(int $leftPageId, int $rightPageId, int $mainPageId): array
    {
        if ($leftPageId === $mainPageId) {
            return $this->versions->articleMap($mainPageId, $rightPageId);
        }

        $left = $this->versions->articleMap($mainPageId, $leftPageId);

        if ($rightPageId === $mainPageId) {
            return array_flip($left);
        }

        $right = $this->versions->articleMap($mainPageId, $rightPageId);
        $pairs = [];

        foreach ($left as $mainArticle => $leftArticle) {
            if (isset($right[$mainArticle])) {
                $pairs[$leftArticle] = $right[$mainArticle];
            }
        }

        return $pairs;
    }

    /**
     * The elements of containers and, recursively, of the elements in them.
     *
     * @param list<int> $pids
     *
     * @return array<string, list<array<string, mixed>>> "ptable:pid" => elements in order
     */
    private function tree(string $ptable, array $pids, int $depth = 0): array
    {
        if ([] === $pids || $depth > self::MAX_DEPTH) {
            return [];
        }

        $tree = [];
        $ids = [];

        foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE ptable = ? AND pid IN (?) AND tstamp > 0 ORDER BY pid, sorting', [$ptable, $pids], [ParameterType::STRING, ArrayParameterType::INTEGER]) as $row) {
            $tree[$ptable.':'.(int) $row['pid']][] = $row;
            $ids[] = (int) $row['id'];
        }

        return $tree + $this->tree('tl_content', $ids, $depth + 1);
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tree
     *
     * @return array<int, array<string, mixed>>
     */
    private function byId(array $tree): array
    {
        $byId = [];

        foreach ($tree as $rows) {
            foreach ($rows as $row) {
                $byId[(int) $row['id']] = $row;
            }
        }

        return $byId;
    }

    /**
     * The elements that contain elements.
     *
     * @param array<string, list<array<string, mixed>>> ...$trees
     *
     * @return array<int, true>
     */
    private function parents(array ...$trees): array
    {
        $parents = [];

        foreach ($trees as $tree) {
            foreach (array_keys($tree) as $key) {
                [$ptable, $pid] = explode(':', $key);

                if ('tl_content' === $ptable) {
                    $parents[(int) $pid] = true;
                }
            }
        }

        return $parents;
    }

    /**
     * The elements of the main language the elements belong to, for the state of their translations.
     *
     * @param list<int>                         $ids
     * @param array<int, array<string, mixed>> $known
     *
     * @return array<int, array<string, mixed>>
     */
    private function hubRows(array $ids, array $known): array
    {
        $rows = array_intersect_key($known, array_flip($ids));
        $missing = array_values(array_diff($ids, array_keys($rows)));

        if ([] !== $missing) {
            foreach ($this->db->fetchAllAssociative('SELECT * FROM tl_content WHERE id IN (?)', [$missing], [ArrayParameterType::INTEGER]) as $row) {
                $rows[(int) $row['id']] = $row;
            }
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private function articles(int $pageId): array
    {
        return $this->db->fetchAllAssociative('SELECT id, title, inColumn FROM tl_article WHERE pid = ? AND tstamp > 0 ORDER BY sorting', [$pageId]);
    }

    /** @param list<array<string, mixed>> $articles */
    private function findArticle(array $articles, int $id): array
    {
        foreach ($articles as $article) {
            if ((int) $article['id'] === $id) {
                return $article;
            }
        }

        return ['id' => $id, 'title' => '', 'inColumn' => ''];
    }

    /** @param array<string, mixed> $article */
    private function articleData(array $article): array
    {
        return ['id' => (int) $article['id'], 'title' => (string) $article['title'], 'column' => (string) $article['inColumn']];
    }

    /** @return array{id: int, title: string, language: string, name: string, main: bool} */
    private function pageData(PageModel|null $page, int $id, int $mainPageId): array
    {
        return ['id' => $id, 'title' => (string) $page?->title, 'language' => (string) $page?->language, 'name' => $this->versions->name((string) $page?->language), 'main' => $id === $mainPageId];
    }

    /** @return array{id: int, table: string, title: string, typeLabel: string} */
    private function postData(string $table, int $id): array
    {
        $type = $this->postTypes->get($table);
        $field = $type['titleField'] ?? 'id';
        $title = $this->db->fetchOne('SELECT '.$this->db->quoteIdentifier($field).' FROM '.$this->db->quoteIdentifier($table).' WHERE id = ?', [$id]);

        return ['id' => $id, 'table' => $table, 'title' => StringUtil::decodeEntities((string) $title), 'typeLabel' => (string) ($type['label'] ?? $table)];
    }
}
