<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261208183208 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        
        $this->addSql('ALTER TABLE `order` ADD pending_stripe_session_id LONGTEXT DEFAULT NULL, ADD pending_delivery LONGTEXT DEFAULT NULL, ADD pending_number_of_people INT DEFAULT NULL, ADD pending_prestation_date DATE DEFAULT NULL, ADD pending_prestation_time TIME DEFAULT NULL, ADD pending_menu_subtotal DOUBLE PRECISION DEFAULT NULL, ADD pending_discount_amount DOUBLE PRECISION DEFAULT NULL, ADD pending_delivery_price DOUBLE PRECISION DEFAULT NULL, ADD pending_total_price DOUBLE PRECISION DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` DROP pending_stripe_session_id, DROP pending_delivery, DROP pending_number_of_people, DROP pending_prestation_date, DROP pending_prestation_time, DROP pending_menu_subtotal, DROP pending_discount_amount, DROP pending_delivery_price, DROP pending_total_price');
    }
}
