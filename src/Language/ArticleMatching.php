<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Language;

use Contao\StringUtil;

/**
 * Pairs the articles of a language version with those of the main language by
 * what they contain, not by where they stand: a version often has its articles
 * in another order or one article more (a gallery, a separator), and pairing
 * by position then shifts every article after it.
 *
 * Two articles are alike as far as their elements are: the longest common
 * sequence of element types, where an element counts double when it shows the
 * same thing in both languages (the same image, the same images of a gallery,
 * the same module, form, included element or article, the same video), and a
 * little when its file or module differs. The same article title adds to it,
 * as versions copied from the main page keep their titles.
 *
 * First the most alike articles are paired (at least half alike; between
 * equally alike ones the one at the nearer place on the page). The articles
 * left over are paired in order, as long as they have at least one type of
 * element in common or one of them is empty: a version that says less in
 * another way still belongs to its article, and an empty article of a new
 * version is where the elements of the main language are taken over to.
 */
final class ArticleMatching
{
    /** How alike two articles must be to be paired by content. */
    public const ALIKE = 0.5;

    /** Added when both articles have the same title. */
    private const TITLE = 0.25;

    /**
     * @param list<array{id: int, title: string, elements: list<array<string, mixed>>}> $main   articles of the main page in one column, in order
     * @param list<array{id: int, title: string, elements: list<array<string, mixed>>}> $target articles of the version in the same column, in order
     *
     * @return array<int, int> article of the main page => article of the version
     */
    public static function match(array $main, array $target): array
    {
        $n = \count($main);
        $m = \count($target);
        $mainKeys = array_map(static fn (array $article): array => self::keys($article['elements']), $main);
        $targetKeys = array_map(static fn (array $article): array => self::keys($article['elements']), $target);
        $candidates = [];

        foreach ($main as $i => $a) {
            foreach ($target as $j => $b) {
                $alike = self::alike($mainKeys[$i], $targetKeys[$j], $a['title'], $b['title']);

                if ($alike >= self::ALIKE) {
                    $candidates[] = [$alike, abs(self::place($i, $n) - self::place($j, $m)), $i, $j];
                }
            }
        }

        // Most alike first; equally alike: the nearer place, then the order of the main page.
        usort($candidates, static fn (array $x, array $y): int => [$y[0], $x[1], $x[2], $x[3]] <=> [$x[0], $y[1], $y[2], $y[3]]);

        $pairs = [];
        $usedTarget = [];

        foreach ($candidates as [, , $i, $j]) {
            if (!isset($pairs[$i]) && !isset($usedTarget[$j])) {
                $pairs[$i] = $j;
                $usedTarget[$j] = true;
            }
        }

        // The rest in order, between the pairs found, where the articles have something in common.
        $restMain = array_values(array_diff(array_keys($main), array_keys($pairs)));
        $restTarget = array_values(array_diff(array_keys($target), array_keys($usedTarget)));

        foreach ($restMain as $index => $i) {
            $j = $restTarget[$index] ?? null;

            if (null !== $j && self::related($mainKeys[$i], $targetKeys[$j])) {
                $pairs[$i] = $j;
            }
        }

        $map = [];
        ksort($pairs);

        foreach ($pairs as $i => $j) {
            $map[(int) $main[$i]['id']] = (int) $target[$j]['id'];
        }

        return $map;
    }

    /**
     * What an element shows that is the same in every language, or null.
     *
     * @param array<string, mixed> $element
     */
    public static function key(array $element): string|null
    {
        $fields = ['singleSRC' => 'file', 'multiSRC' => 'files', 'module' => 'module', 'form' => 'form', 'cteAlias' => 'element', 'articleAlias' => 'article', 'youtube' => 'youtube', 'vimeo' => 'vimeo', 'playerSRC' => 'player'];

        // The pictures an element shows (ElementPreview::field()): a gallery by its images, not by an image left over
        // from an earlier type, a text without "Add an image" not by an image at all.
        if ('multiSRC' === ElementPreview::field($element)) {
            unset($fields['singleSRC']);
        } elseif (null === ElementPreview::field($element)) {
            unset($fields['singleSRC'], $fields['multiSRC']);
        }

        foreach ($fields as $field => $prefix) {
            $value = $element[$field] ?? null;

            if (null === $value || '' === $value || '0' === $value || 0 === $value) {
                continue;
            }

            // Binary UUIDs and serialized lists of them: compared as they are, shown as hex.
            return $prefix.':'.(preg_match('//u', (string) $value) ? (string) $value : bin2hex((string) $value));
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $elements
     *
     * @return list<array{type: string, key: string|null}>
     */
    private static function keys(array $elements): array
    {
        return array_map(static fn (array $element): array => ['type' => (string) ($element['type'] ?? ''), 'key' => self::key($element)], $elements);
    }

    /**
     * @param list<array{type: string, key: string|null}> $a
     * @param list<array{type: string, key: string|null}> $b
     */
    private static function alike(array $a, array $b, string $titleA, string $titleB): float
    {
        $sameTitle = '' !== self::title($titleA) && self::title($titleA) === self::title($titleB);

        if ([] === $a || [] === $b) {
            // An empty article: only its title says which one it is.
            return [] === $a && [] === $b && $sameTitle ? 1.0 : 0.0;
        }

        $weight = static fn (array $element): float => null !== $element['key'] ? 2.0 : 1.0;
        $total = max(array_sum(array_map($weight, $a)), array_sum(array_map($weight, $b)));
        $alike = self::commonWeight($a, $b) / $total;

        return min(1.0, $alike + ($sameTitle ? self::TITLE : 0.0));
    }

    /**
     * The weight of the longest common sequence of element types.
     *
     * @param list<array{type: string, key: string|null}> $a
     * @param list<array{type: string, key: string|null}> $b
     */
    private static function commonWeight(array $a, array $b): float
    {
        $n = \count($a);
        $m = \count($b);
        $best = array_fill(0, $n + 1, array_fill(0, $m + 1, 0.0));

        for ($i = $n - 1; $i >= 0; --$i) {
            for ($j = $m - 1; $j >= 0; --$j) {
                $best[$i][$j] = max($best[$i + 1][$j], $best[$i][$j + 1]);

                if ($a[$i]['type'] === $b[$j]['type']) {
                    $best[$i][$j] = max($best[$i][$j], $best[$i + 1][$j + 1] + self::matchWeight($a[$i], $b[$j]));
                }
            }
        }

        return $best[0][0];
    }

    /**
     * @param array{type: string, key: string|null} $a
     * @param array{type: string, key: string|null} $b
     */
    private static function matchWeight(array $a, array $b): float
    {
        if (null === $a['key'] || null === $b['key']) {
            return 1.0;
        }

        // The same image, module, form …: certainly the same element; another one: probably not.
        return $a['key'] === $b['key'] ? 2.0 : 0.5;
    }

    /**
     * Whether two articles left over may still be paired in order: at least one
     * type of element in common, or one of them without elements.
     *
     * @param list<array{type: string, key: string|null}> $a
     * @param list<array{type: string, key: string|null}> $b
     */
    private static function related(array $a, array $b): bool
    {
        if ([] === $a || [] === $b) {
            return true;
        }

        return [] !== array_intersect(array_column($a, 'type'), array_column($b, 'type'));
    }

    /** The place of an article on its page, from 0 (first) to 1 (last). */
    private static function place(int $index, int $count): float
    {
        return $count > 1 ? $index / ($count - 1) : 0.0;
    }

    private static function title(string $title): string
    {
        return mb_strtolower(trim(StringUtil::decodeEntities($title)));
    }
}
