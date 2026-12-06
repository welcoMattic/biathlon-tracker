<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260206000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'D\u00e9tails live des r\u00e9sultats : fautes de tir, temps de ski, relais (leg/leg_rank).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE race_result ADD shooting_misses INT DEFAULT NULL');
        $this->addSql('ALTER TABLE race_result ADD run_time VARCHAR(30) DEFAULT NULL');
        $this->addSql('ALTER TABLE race_result ADD leg INT DEFAULT NULL');
        $this->addSql('ALTER TABLE race_result ADD leg_rank INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE race_result DROP shooting_misses');
        $this->addSql('ALTER TABLE race_result DROP run_time');
        $this->addSql('ALTER TABLE race_result DROP leg');
        $this->addSql('ALTER TABLE race_result DROP leg_rank');
    }
}
