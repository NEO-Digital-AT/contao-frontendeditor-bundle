<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle;

/**
 * Where the documentation is read: the installed package does not contain
 * docs/, so the editor links to the address in "support.docs" of the
 * extension's composer.json, in the folder of the user's language (English
 * for every language without its own folder).
 */
final class Documentation
{
    /** Languages with a folder of their own under docs/. */
    public const LANGUAGES = ['en', 'de'];

    private string|null $base = null;

    public function __construct(
        private readonly string $composerFile = __DIR__.'/../composer.json',
    ) {
    }

    /**
     * Address of the documentation in the language of the locale, null when
     * composer.json names none.
     */
    public function url(string $locale): string|null
    {
        $base = $this->base();

        if ('' === $base) {
            return null;
        }

        $language = strtolower(substr($locale, 0, 2));

        return $base.'/'.(\in_array($language, self::LANGUAGES, true) ? $language : self::LANGUAGES[0]);
    }

    private function base(): string
    {
        if (null === $this->base) {
            $data = is_file($this->composerFile) ? json_decode((string) file_get_contents($this->composerFile), true) : null;
            $docs = \is_array($data) ? ($data['support']['docs'] ?? '') : '';
            // Only a web address: the value ends up in a link of the editor.
            $this->base = \is_string($docs) && preg_match('#^https://#', $docs) ? rtrim($docs, '/') : '';
        }

        return $this->base;
    }
}
