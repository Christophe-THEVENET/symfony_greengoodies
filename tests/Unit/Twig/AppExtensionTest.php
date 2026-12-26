<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Twig\AppExtension;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class AppExtensionTest extends TestCase
{
    private string $locale;

    protected function setUp(): void
    {
        $this->locale = \Locale::getDefault();
    }

    protected function tearDown(): void
    {
        \Locale::setDefault($this->locale);
    }

    // Mêmes écritures que assets/lib/price.js (tests/Front/price.test.js) : un prix ne change pas de forme quand un
    // script le remplace
    #[TestWith(['fr', 1290, '12,90 €'])]
    #[TestWith(['fr', -500, '-5,00 €'])]
    #[TestWith(['fr', 123456, '1 234,56 €'])]
    #[TestWith(['en', 1290, '€12.90'])]
    #[TestWith(['en', -500, '-€5.00'])]
    public function testAPriceIsWrittenInTheLanguageOfThePage(string $locale, int $cents, string $expected): void
    {
        \Locale::setDefault($locale);
        $extension = new \ReflectionClass(AppExtension::class)->newInstanceWithoutConstructor();

        self::assertSame($expected, preg_replace('/\s/u', ' ', $extension->price($cents)));
    }
}
