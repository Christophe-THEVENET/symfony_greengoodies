<?php

declare(strict_types=1);

namespace App\Tests\Browser;

use App\Tests\Support\BrowserTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Facebook\WebDriver\WebDriverKeys;

/**
 * Se déplacer dans le site : au téléphone, au clavier, d'une section à l'autre.
 */
#[SkipDatabaseRollback]
final class NavigationTest extends BrowserTestCase
{
    public function testTheMenuOfThePhoneOpensAndLeadsToAPage(): void
    {
        $this->resizeTo(390);
        $this->visit('/');
        $this->press('Menu');
        $this->press('Contact');

        $this->assertPath('/contact');
        self::assertSame('false', $this->browser->executeScript('return document.querySelector("[aria-controls=menu-mobile]").getAttribute("aria-expanded")'), 'Menu refermé');
        self::assertNotSame('hidden', $this->browser->executeScript('return getComputedStyle(document.documentElement).overflow'), 'La page défile de nouveau');
    }

    public function testASectionOfTheHomePageIsReachedFromAnotherPage(): void
    {
        $this->visit('/contact');
        $this->press('Notre histoire');

        $this->assertPath('/');
        $this->waitUntil(fn (): bool => abs((float) $this->browser->executeScript('return document.getElementById("histoire").getBoundingClientRect().top')) < 200, 'Section « histoire » attendue à l’écran');
        self::assertStringEndsNotWith('#histoire', $this->browser->getCurrentURL());
    }

    public function testTheKeyboardSkipsTheHeader(): void
    {
        $this->visit('/contact');
        $this->browser->getKeyboard()->sendKeys(WebDriverKeys::TAB);
        self::assertSame('Aller au contenu', $this->focused('textContent.trim()'));
        self::assertNotSame('none', $this->focused('computedStyleMap().get("outline-style").toString()'), 'Focus visible');

        $this->browser->getKeyboard()->sendKeys(WebDriverKeys::ENTER);
        $this->waitUntil(fn (): bool => 'MAIN' === $this->focused('tagName'), 'Contenu attendu sous le focus');
    }

    private function focused(string $property): string
    {
        return (string) $this->browser->executeScript('return document.activeElement.'.$property);
    }
}
