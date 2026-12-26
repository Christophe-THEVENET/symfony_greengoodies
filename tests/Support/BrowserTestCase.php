<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Account\PasswordResetLink;
use App\DataFixtures\AppFixtures;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Facebook\WebDriver\Exception\StaleElementReferenceException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverElement;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;

/**
 * Base des tests dans un vrai navigateur : la boutique de démonstration, et un visiteur neuf à chaque test. Les gestes
 * visent ce que le visiteur lit (libellés, textes), jamais une classe de style.
 *
 * Le site tourne dans un autre processus : les données sont vraiment écrites (#[SkipDatabaseRollback] sur chaque
 * classe), puis effacées.
 */
abstract class BrowserTestCase extends PantherTestCase
{
    protected const string EMAIL = AppFixtures::MEMBER_EMAIL;
    protected const string PASSWORD = AppFixtures::MEMBER_PASSWORD;

    private const int TIMEOUT_SECONDS = 10;

    protected Client $browser;

    protected function setUp(): void
    {
        $this->browser = static::createPantherClient(managerOptions: ['capabilities' => ['goog:loggingPrefs' => ['browser' => 'ALL']]]);
        self::bootKernel();
        self::emptyDatabase();
        static::getContainer()->get(AppFixtures::class)->load(self::entityManager());
        // Plafonds de tentatives : le compte repart de zéro
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected function tearDown(): void
    {
        // Prochain test : un navigateur sans cookie, sans historique
        $this->browser->quit(false);
        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        self::bootKernel();
        self::emptyDatabase();
        self::ensureKernelShutdown();
        parent::tearDownAfterClass();
    }

    protected function visit(string $path): void
    {
        $this->browser->request('GET', $path);
    }

    /**
     * Largeur de l'écran simulé. La fenêtre d'un navigateur ne descend pas sous 500 px.
     */
    protected function resizeTo(int $width): void
    {
        $this->devTools()->execute('Emulation.setDeviceMetricsOverride', [
            'width' => $width,
            'height' => 900,
            'deviceScaleFactor' => 1,
            'mobile' => false,
        ]);
    }

    /**
     * Aucun test ne sort de la machine.
     */
    protected function blockStripe(): void
    {
        $this->devTools()->execute('Network.enable');
        $this->devTools()->execute('Network.setBlockedURLs', ['urls' => ['*js.stripe.com*']]);
    }

    protected function devTools(): ChromeDevToolsDriver
    {
        $driver = $this->browser->getWebDriver();
        \assert($driver instanceof RemoteWebDriver);

        return new ChromeDevToolsDriver($driver);
    }

    /**
     * Remplit le champ qui porte ce libellé.
     */
    protected function fill(string $label, string $value): void
    {
        $this->waitUntil(function () use ($label, $value): bool {
            $input = $this->field($label);
            $input->clear();
            $input->sendKeys($value);

            return true;
        }, \sprintf('Champ « %s » non rempli', $label));
    }

    protected function field(string $label): WebDriverElement
    {
        $id = $this->visible(\sprintf('//label[normalize-space()=%s]', self::quote($label)))->getAttribute('for');

        return $this->browser->findElement(WebDriverBy::id((string) $id));
    }

    /**
     * Clique sur le bouton ou le lien visible qui porte ce nom : texte affiché, ou nom donné aux lecteurs d'écran.
     * Les espaces insécables valent des espaces simples.
     */
    protected function press(string $name): void
    {
        $this->visible(\sprintf(
            "//*[self::a or self::button][translate(normalize-space(), '\u{A0}', ' ')=%1\$s or translate(@aria-label, '\u{A0}', ' ')=%1\$s]",
            self::quote(str_replace("\u{A0}", ' ', $name)),
        ), static fn (WebDriverElement $element) => $element->click());
    }

    /**
     * Attend que ce texte soit affiché. Les espaces insécables valent des espaces simples.
     */
    protected function assertSee(string $text): void
    {
        $this->waitUntil(fn (): bool => str_contains($this->pageText(), $text), \sprintf('« %s » attendu', $text));
        self::assertStringContainsString($text, $this->pageText());
    }

    protected function assertDontSee(string $text): void
    {
        $this->waitUntil(fn (): bool => !str_contains($this->pageText(), $text), \sprintf('« %s » en trop', $text));
        self::assertStringNotContainsString($text, $this->pageText());
    }

    private function pageText(): string
    {
        return (string) $this->browser->executeScript('return document.body.innerText.replace(/\\s+/g, " ")');
    }

    /**
     * Attend cette adresse, sans tenir compte de ses paramètres.
     */
    protected function assertPath(string $path): void
    {
        $this->waitUntil(fn (): bool => $path === parse_url($this->browser->getCurrentURL(), \PHP_URL_PATH), $path.' attendue');
    }

    /**
     * Lien « mot de passe oublié » que le membre reçoit par e-mail, calculé ici avec le secret du site.
     */
    protected function passwordResetLink(): string
    {
        static::getContainer()->get(RouterInterface::class)->setContext(RequestContext::fromUri((string) self::$baseUri));
        $member = self::entityManager()->getRepository(User::class)->findOneBy(['email' => self::EMAIL]);
        self::assertInstanceOf(User::class, $member);

        return static::getContainer()->get(PasswordResetLink::class)->for($member);
    }

    protected function logIn(string $email = self::EMAIL, string $password = self::PASSWORD): void
    {
        $this->fill('E-mail', $email);
        $this->fill('Mot de passe', $password);
        $this->press('Se connecter');
    }

    /**
     * Turbo remplace la page pendant qu'on la regarde : un élément disparu entre-temps se cherche de nouveau.
     *
     * @param callable(): bool $isDone
     */
    protected function waitUntil(callable $isDone, string $expectation): void
    {
        $isDoneOnThisPage = static function () use ($isDone): bool {
            try {
                return $isDone();
            } catch (StaleElementReferenceException) {
                return false;
            }
        };
        try {
            $this->browser->wait(self::TIMEOUT_SECONDS, 50)->until($isDoneOnThisPage);
        } catch (TimeoutException) {
            self::fail(\sprintf('%s, sur %s', $expectation, $this->browser->getCurrentURL()));
        }
    }

    /**
     * @param (callable(WebDriverElement): mixed)|null $gesture à faire sur l'élément dès qu'il est visible
     */
    private function visible(string $xpath, ?callable $gesture = null): WebDriverElement
    {
        $found = null;
        $this->waitUntil(function () use ($xpath, $gesture, &$found): bool {
            foreach ($this->browser->findElements(WebDriverBy::xpath($xpath)) as $element) {
                if ($element->isDisplayed()) {
                    null === $gesture || $gesture($element);
                    $found = $element;

                    return true;
                }
            }

            return false;
        }, 'Rien de visible pour '.$xpath);

        return $found ?? throw new \LogicException();
    }

    private static function quote(string $text): string
    {
        return str_contains($text, "'") ? '"'.$text.'"' : "'".$text."'";
    }

    private static function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private static function emptyDatabase(): void
    {
        $entityManager = self::entityManager();
        $connection = $entityManager->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            $connection->executeStatement('DELETE FROM '.$connection->quoteSingleIdentifier($metadata->getTableName()));
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    }
}
