<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260205120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Listes des engag\u00e9s (start lists) des courses \u00e0 venir.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE race_entrant (id SERIAL NOT NULL, race_id INT NOT NULL, athlete_id INT DEFAULT NULL, bib VARCHAR(8) NOT NULL, leg INT DEFAULT NULL, start_order INT DEFAULT NULL, start_time TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, name VARCHAR(255) NOT NULL, nation VARCHAR(3) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_entrant_race_bib_leg ON race_entrant (race_id, bib, leg)');
        $this->addSql('CREATE INDEX idx_entrant_race_order ON race_entrant (race_id, start_order)');
        $this->addSql('ALTER TABLE race_entrant ADD CONSTRAINT fk_entrant_race_id FOREIGN KEY (race_id) REFERENCES race (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE race_entrant ADD CONSTRAINT fk_entrant_athlete_id FOREIGN KEY (athlete_id) REFERENCES athlete (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE race ADD start_list_last_fetched_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE race DROP start_list_last_fetched_at');
        $this->addSql('DROP TABLE race_entrant');
    }
}
