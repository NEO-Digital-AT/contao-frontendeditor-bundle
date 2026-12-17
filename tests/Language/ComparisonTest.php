<?php

declare(strict_types=1);

namespace Neo\FrontendEditorBundle\Tests\Language;

use Neo\FrontendEditorBundle\Language\Comparison;
use PHPUnit\Framework\TestCase;

final class ComparisonTest extends TestCase
{
    public function testAnElementOfTheOtherLanguageIsKeptForItsElementOfTheOpenPage(): void
    {
        // Open page: 10 and 11 (hubs 1 and 2); other language: 20 (hub 1, in an earlier article), 30 (hub 3).
        $reserved = Comparison::reserved([10 => 1, 11 => 2], [1 => 20, 3 => 30]);

        $this->assertSame([20 => true], $reserved, '20 stands next to 10, 30 belongs to no element of the open page');
    }

    public function testNothingIsKeptWithoutLinks(): void
    {
        $this->assertSame([], Comparison::reserved([], [1 => 20]));
        $this->assertSame([], Comparison::reserved([10 => 1], []));
    }
}
