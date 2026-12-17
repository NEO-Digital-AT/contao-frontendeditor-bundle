<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Language;

/**
 * Which elements of two language versions belong together. Every link goes
 * from an element of the main language to one element of each other version
 * (ElementLinks), so two elements of any two versions are counterparts when
 * they belong to the same element of the main language: an element of the
 * main language belongs to itself, an element of a version to the element it
 * is linked to. A version linked to the main language is thereby also linked
 * to every other version linked there.
 *
 * Linking two elements follows the same rule (plan()): only elements of the
 * same type, only elements that belong to no other element yet (a wrong link
 * is removed first), and between two versions only when one of them already
 * belongs to an element of the main language.
 */
final class Counterparts
{
    /** Not of the same type: a headline is linked to a headline, a gallery to a gallery. */
    public const TYPE = 'type';

    /** One of them already belongs to another element in that language: remove that link first. */
    public const LINKED = 'linked';

    /** Two versions, neither linked to the main language: there is nothing to link them by. */
    public const UNRELATED = 'unrelated';

    public function __construct(private readonly ElementLinks $links)
    {
    }

    /**
     * The element of the main language each element belongs to: itself for
     * elements of the main language ($main), the element it is linked to for
     * those of a version. An element of a version without a link is left out.
     *
     * @param list<int> $ids
     *
     * @return array<int, int> element ID => ID of the element of the main language
     */
    public function hubs(array $ids, bool $main): array
    {
        if ($main) {
            return array_combine($ids, $ids);
        }

        return array_map(static fn (array $link): int => (int) $link['main'], $this->links->ofElements($ids));
    }

    /**
     * How the elements $a and $b of two language versions are linked: the
     * link from the element of the main language to the element of the
     * version ("exists": already so), or why they cannot be (TYPE, LINKED,
     * UNRELATED).
     *
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     *
     * @return array{main: int, element: int, language: string, exists: bool}|string
     */
    public function plan(array $a, bool $aIsMain, string $aLanguage, array $b, bool $bIsMain, string $bLanguage): array|string
    {
        if ((string) $a['type'] !== (string) $b['type']) {
            return self::TYPE;
        }

        if ($aIsMain || $bIsMain) {
            [$main, $element, $language] = $aIsMain ? [(int) $a['id'], (int) $b['id'], $bLanguage] : [(int) $b['id'], (int) $a['id'], $aLanguage];
        } else {
            $hubA = $this->links->ofElement((int) $a['id'])['main'] ?? null;
            $hubB = $this->links->ofElement((int) $b['id'])['main'] ?? null;

            if (null !== $hubA && null !== $hubB) {
                return (int) $hubA === (int) $hubB ? ['main' => (int) $hubA, 'element' => (int) $b['id'], 'language' => $bLanguage, 'exists' => true] : self::LINKED;
            }

            if (null === $hubA && null === $hubB) {
                return self::UNRELATED;
            }

            [$main, $element, $language] = null !== $hubA ? [(int) $hubA, (int) $b['id'], $bLanguage] : [(int) $hubB, (int) $a['id'], $aLanguage];
        }

        $own = $this->links->ofElement($element);

        if (null !== $own) {
            return (int) $own['main'] === $main ? ['main' => $main, 'element' => $element, 'language' => $language, 'exists' => true] : self::LINKED;
        }

        // The element of the main language has its element in this language already.
        foreach ($this->links->ofMains([$main])[$main] ?? [] as $link) {
            if ((string) $link['language'] === $language) {
                return self::LINKED;
            }
        }

        return ['main' => $main, 'element' => $element, 'language' => $language, 'exists' => false];
    }
}
