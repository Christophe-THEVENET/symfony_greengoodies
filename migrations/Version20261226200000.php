<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Barre oblique en trop dans la description d’un produit : elle s’affichait, et privait la page de sa traduction';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('UPDATE product SET long_description = REPLACE(long_description, :wrong, :right)', ['wrong' => '\\’', 'right' => '’']);
    }

    public function down(Schema $schema): void
    {
        // Rien à rétablir : le texte d'avant était fautif
    }
}
