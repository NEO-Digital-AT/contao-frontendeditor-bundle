<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Language;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\FilesModel;
use Contao\StringUtil;
use Contao\Validator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The pictures of an element for the language view, so two elements of the
 * same type can be told apart at a glance: the image of an element with an
 * image (singleSRC) and the images of a gallery (multiSRC, folders
 * included), each as a small copy made by Contao's image service. A file
 * that is missing on the server comes with its name only. Which field
 * counts: field().
 */
final class ElementPreview
{
    /** Images of a gallery shown; the rest is counted. */
    public const MAX_IMAGES = 12;

    /** Width of the copy of a single image (the card shows it as wide as it is). */
    private const IMAGE_SIZE = [480, 0, 'proportional'];

    /** Copy of an image of a gallery, cut to the same size. */
    private const THUMB_SIZE = [160, 120, 'crop'];

    /**
     * @param list<string> $imageExtensions
     */
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly Studio $studio,
        #[Autowire('%contao.image.valid_extensions%')]
        private readonly array $imageExtensions = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row the element
     *
     * @return array{kind: string, images: list<array{src: string|null, name: string}>, more: int}|null
     */
    public function of(array $row): array|null
    {
        $field = self::field($row);

        if (null === $field) {
            return null;
        }

        $this->framework->initialize();

        if ('singleSRC' === $field) {
            $uuid = $this->uuid($row['singleSRC']);
            $file = '' !== $uuid ? FilesModel::findByUuid($uuid) : null;

            return null !== $file && 'file' === $file->type ? ['kind' => 'image', 'images' => [$this->image($file, self::IMAGE_SIZE)], 'more' => 0] : null;
        }

        $uuids = array_values(array_filter(array_map($this->uuid(...), StringUtil::deserialize($row['multiSRC'], true))));
        $files = [];

        foreach (([] !== $uuids ? FilesModel::findMultipleByUuids($uuids) : null) ?? [] as $file) {
            if ('folder' === $file->type) {
                foreach (FilesModel::findMultipleFilesByFolder($file->path) ?? [] as $inFolder) {
                    $files[] = $inFolder;
                }
            } else {
                $files[] = $file;
            }
        }

        $files = array_values(array_filter($files, fn (FilesModel $file): bool => \in_array(strtolower((string) $file->extension), $this->imageExtensions, true)));

        if ([] === $files) {
            return null;
        }

        return [
            'kind' => 'gallery',
            'images' => array_map(fn (FilesModel $file): array => $this->image($file, self::THUMB_SIZE), \array_slice($files, 0, self::MAX_IMAGES)),
            'more' => max(0, \count($files) - self::MAX_IMAGES),
        ];
    }

    /**
     * The field whose pictures the element shows: the images of a gallery
     * (multiSRC) even where an image from an earlier type is still stored
     * (singleSRC); the image of a text only while "Add an image" is on;
     * otherwise the image (singleSRC), or the images (multiSRC) of an element
     * that has no image.
     *
     * @param array<string, mixed> $row the element
     */
    public static function field(array $row): string|null
    {
        $type = (string) ($row['type'] ?? '');
        $single = self::filled($row['singleSRC'] ?? null);
        $multi = self::filled($row['multiSRC'] ?? null) && [] !== array_filter(StringUtil::deserialize($row['multiSRC'], true));

        if ('gallery' === $type) {
            return $multi ? 'multiSRC' : null;
        }

        if ('text' === $type && \array_key_exists('addImage', $row) && !$row['addImage']) {
            $single = false;
        }

        return $single ? 'singleSRC' : ($multi ? 'multiSRC' : null);
    }

    private static function filled(mixed $value): bool
    {
        return \is_string($value) && '' !== $value;
    }

    /**
     * @param array{0: int, 1: int, 2: string} $size
     *
     * @return array{src: string|null, name: string}
     */
    private function image(FilesModel $file, array $size): array
    {
        $src = null;

        try {
            $src = $this->studio->createFigureBuilder()->fromFilesModel($file)->setSize($size)->buildIfResourceExists()?->getImage()->getImageSrc();
        } catch (\Throwable) {
            // A file the image service cannot read: named, without a picture.
        }

        // The editor runs on pages at any depth: the address from the root of the website.
        if (null !== $src && '' !== $src && !preg_match('~^(?:[a-z][a-z0-9+.-]*:|/)~i', $src)) {
            $src = '/'.$src;
        }

        return ['src' => '' !== $src ? $src : null, 'name' => basename((string) $file->path)];
    }

    private function uuid(mixed $value): string
    {
        if (!\is_string($value) || '' === $value) {
            return '';
        }

        if (Validator::isStringUuid($value)) {
            return $value;
        }

        return Validator::isBinaryUuid($value) ? StringUtil::binToUuid($value) : '';
    }
}
