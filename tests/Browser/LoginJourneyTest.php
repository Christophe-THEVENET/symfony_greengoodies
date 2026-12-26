<?php

declare(strict_types=1);

namespace App\Tests\Browser;

use App\Tests\Support\BrowserTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;

/**
 * Entrer dans son compte et en sortir, dans un vrai navigateur : formulaires envoyés par Turbo, origine de la requête posée
 * par le navigateur.
 */
#[SkipDatabaseRollback]
final class LoginJourneyTest extends BrowserTestCase
{
    public function testAVisitorCreatesAnAccountAndIsLoggedIn(): void
    {
        $this->visit('/');
        $this->press('Se connecter');
        $this->press('Inscription');
        $this->fill('Prénom', 'Zoé');
        $this->fill('Nom', 'Durand');
        $this->fill('E-mail', 'zoe@exemple.fr');
        $this->fill('Mot de passe', 'azerty');
        $this->fill('Confirmer le mot de passe', 'azerty');
        $this->field("J'accepte les conditions de vente et la politique de confidentialité")->click();
        $this->press('Créer mon compte');

        // Mot de passe trop faible : l'erreur est reliée au champ, le reste de la saisie est gardé
        $this->waitUntil(fn (): bool => 'true' === $this->field('Mot de passe')->getAttribute('aria-invalid'), 'Erreur attendue sous le mot de passe');
        $errorId = (string) $this->field('Mot de passe')->getAttribute('aria-describedby');
        self::assertStringContainsString('12 caractères', (string) $this->browser->executeScript('return arguments[0].split(" ").map((id) => document.getElementById(id).textContent).join(" ")', [$errorId]));
        self::assertSame('Zoé', $this->field('Prénom')->getAttribute('value'));

        $this->fill('Mot de passe', 'cerise-nuage-tambour');
        $this->fill('Confirmer le mot de passe', 'cerise-nuage-tambour');
        $this->press('Créer mon compte');

        $this->press('Zoé');
        $this->press('Mon compte');
        $this->assertSee('Bonjour, Zoé');

        // Après l'envoi d'un formulaire, le panier et la déconnexion marchent encore
        $this->visit('/produit/savon-bio');
        $this->press('Ajouter au panier');
        $this->assertSee('ajouté');
        $this->press('Zoé');
        $this->press('Se déconnecter');
        $this->press('Se connecter');
    }

    public function testAMemberWhoForgotThePasswordChoosesAnotherOne(): void
    {
        $this->visit('/connexion');
        $this->press('Mot de passe oublié ?');
        $this->fill('E-mail', self::EMAIL);
        $this->press('Recevoir le lien');
        $this->assertSee('Regardez vos e-mails');

        $this->visit($this->passwordResetLink());
        $this->fill('Mot de passe', 'cerise-nuage-tambour');
        $this->fill('Confirmer le mot de passe', 'cerise-nuage-tambour');
        $this->press('Changer le mot de passe');
        $this->assertSee('Votre mot de passe est changé');

        $this->logIn(password: 'cerise-nuage-tambour');
        $this->press('Camille');
    }

    public function testAMemberLogsInAfterAMistakeThenLogsOut(): void
    {
        $this->visit('/connexion');
        $this->logIn(password: 'mauvais-mot-de-passe');
        $this->assertSee('Identifiants invalides');

        $this->logIn();
        $this->press('Camille');
        $this->press('Se déconnecter');

        $this->press('Se connecter');
        $this->assertPath('/connexion');
    }
}
