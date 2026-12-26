<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;

/**
 * Le site existe en entier dans les deux langues.
 */
final class TranslationsTest extends TestCase
{
    private const string ROOT = __DIR__.'/../..';

    public function testBothLanguagesHaveTheSameTexts(): void
    {
        self::assertSame(array_keys(self::texts('messages.fr')), array_keys(self::texts('messages.en')));
    }

    public function testBothLanguagesUseTheSameVariables(): void
    {
        $variables = static function (string $text): array {
            preg_match_all('/%\w+%/', $text, $matches);
            sort($matches[0]);

            return $matches[0];
        };

        self::assertSame(array_map($variables, self::texts('messages.fr')), array_map($variables, self::texts('messages.en')));
    }

    /**
     * Une espace ordinaire laisserait « : » ou « € » passer seul au début de la ligne suivante.
     */
    public function testFrenchPunctuationStaysWithItsWord(): void
    {
        $texts = self::texts('messages.fr');
        foreach (new Finder()->in(self::ROOT.'/templates')->path(['legal/', 'account/invoice'])->name('*.twig') as $file) {
            $twigCode = '/\{#.*?#\}|\{%.*?%\}|\{\{.*?\}\}/s';
            foreach (explode("\n", (string) preg_replace($twigCode, '', $file->getContents())) as $line => $text) {
                $texts[$file->getRelativePathname().' '.$line] = trim($text);
            }
        }

        self::assertSame([], preg_grep('/ [:;!?»]|« |\d (?:[%€]|h\b)/u', $texts));
    }

    public function testTheCatalogueIsTranslated(): void
    {
        $catalogue = json_decode((string) file_get_contents(self::ROOT.'/src/DataFixtures/catalogue.json'), true, flags: \JSON_THROW_ON_ERROR);
        $french = array_merge(...array_map(
            static fn (array $product): array => [$product['name'], $product['shortDescription'], $product['longDescription']],
            $catalogue,
        ));

        self::assertSame([], array_diff($french, array_keys(self::texts('products.en'))));
    }

    public function testInputErrorsAreTranslated(): void
    {
        $code = '';
        foreach (new Finder()->in(self::ROOT.'/src')->name('*.php')->contains('Constraints') as $file) {
            $code .= $file->getContents();
        }
        preg_match_all("/(?:[mM]essage: |const string WEAK = )'((?:[^'\\\\]|\\\\.)+)'/", $code, $matches);
        self::assertNotEmpty($matches[1]);
        $messages = array_unique(array_map(stripslashes(...), $matches[1]));

        self::assertSame([], array_values(array_diff($messages, array_keys(self::texts('validators.en')))));
    }

    /**
     * @return array<string, string> textes par clé complète (« cart.title »)
     */
    private static function texts(string $file): array
    {
        $flatten = static function (array $texts, string $prefix = '') use (&$flatten): array {
            $flat = [];
            foreach ($texts as $key => $text) {
                $flat += \is_array($text) ? $flatten($text, $prefix.$key.'.') : [$prefix.$key => (string) $text];
            }

            return $flat;
        };
        $texts = $flatten(Yaml::parseFile(self::ROOT."/translations/$file.yaml"));
        ksort($texts);

        return $texts;
    }
}
