<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261121115335 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` ADD number_of_people INT DEFAULT NULL, ADD prestation_date DATE DEFAULT NULL, ADD prestation_time TIME DEFAULT NULL, ADD menu_subtotal DOUBLE PRECISION DEFAULT NULL, ADD discount_amount DOUBLE PRECISION DEFAULT NULL, ADD delivery_price DOUBLE PRECISION DEFAULT NULL, ADD total_price DOUBLE PRECISION DEFAULT NULL, ADD menu_id INT DEFAULT NULL, DROP carrier_name, DROP carrier_price');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F5299398CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('CREATE INDEX IDX_F5299398CCD7E912 ON `order` (menu_id)');
        $this->addSql('ALTER TABLE order_detail DROP FOREIGN KEY `FK_ED896F46BFCDF877`');
        $this->addSql('DROP INDEX IDX_ED896F46BFCDF877 ON order_detail');
        $this->addSql('ALTER TABLE order_detail DROP product_name, DROP product_illustration, DROP product_quantity, DROP product_price, DROP product_tva, DROP my_order_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F5299398CCD7E912');
        $this->addSql('DROP INDEX IDX_F5299398CCD7E912 ON `order`');
        $this->addSql('ALTER TABLE `order` ADD carrier_name VARCHAR(255) NOT NULL, ADD carrier_price DOUBLE PRECISION NOT NULL, DROP number_of_people, DROP prestation_date, DROP prestation_time, DROP menu_subtotal, DROP discount_amount, DROP delivery_price, DROP total_price, DROP menu_id');
        $this->addSql('ALTER TABLE order_detail ADD product_name VARCHAR(255) NOT NULL, ADD product_illustration VARCHAR(255) NOT NULL, ADD product_quantity INT NOT NULL, ADD product_price DOUBLE PRECISION NOT NULL, ADD product_tva DOUBLE PRECISION NOT NULL, ADD my_order_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE order_detail ADD CONSTRAINT `FK_ED896F46BFCDF877` FOREIGN KEY (my_order_id) REFERENCES `order` (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_ED896F46BFCDF877 ON order_detail (my_order_id)');
    }
}
