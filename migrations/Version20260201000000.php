<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260201000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial PostgreSQL : athlètes, événements, courses, résultats, coupes et classements.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE athlete (id SERIAL NOT NULL, ibu_id VARCHAR(20) NOT NULL, family_name VARCHAR(100) NOT NULL, given_name VARCHAR(100) NOT NULL, nation VARCHAR(3) NOT NULL, gender VARCHAR(1) NOT NULL, birth_date DATE DEFAULT NULL, photo_url VARCHAR(255) DEFAULT NULL, active BOOLEAN NOT NULL DEFAULT true, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_athlete_ibu_id ON athlete (ibu_id)');

        $this->addSql('CREATE TABLE biathlon_event (id SERIAL NOT NULL, event_id VARCHAR(30) NOT NULL, season VARCHAR(4) NOT NULL, name VARCHAR(255) NOT NULL, location VARCHAR(255) DEFAULT NULL, country VARCHAR(100) DEFAULT NULL, start_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, end_date TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, level INT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_event_event_id ON biathlon_event (event_id)');

        $this->addSql('CREATE TABLE race (id SERIAL NOT NULL, event_id INT NOT NULL, race_id VARCHAR(30) NOT NULL, name VARCHAR(255) NOT NULL, discipline VARCHAR(100) DEFAULT NULL, gender VARCHAR(1) NOT NULL DEFAULT \'X\', start_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL DEFAULT \'scheduled\', results_last_fetched_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_race_race_id ON race (race_id)');
        $this->addSql('CREATE INDEX idx_race_event_id ON race (event_id)');
        $this->addSql('CREATE INDEX idx_race_status_start ON race (status, start_time)');
        $this->addSql('ALTER TABLE race ADD CONSTRAINT fk_race_event_id FOREIGN KEY (event_id) REFERENCES biathlon_event (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE race_result (id SERIAL NOT NULL, race_id INT NOT NULL, athlete_id INT NOT NULL, rank INT DEFAULT NULL, bib INT DEFAULT NULL, result_time VARCHAR(30) DEFAULT NULL, behind VARCHAR(30) DEFAULT NULL, shooting VARCHAR(20) DEFAULT NULL, status VARCHAR(20) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_race_result_race_athlete ON race_result (race_id, athlete_id)');
        $this->addSql('CREATE INDEX idx_race_result_athlete_id ON race_result (athlete_id)');
        $this->addSql('ALTER TABLE race_result ADD CONSTRAINT fk_race_result_race_id FOREIGN KEY (race_id) REFERENCES race (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE race_result ADD CONSTRAINT fk_race_result_athlete_id FOREIGN KEY (athlete_id) REFERENCES athlete (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE cup (id SERIAL NOT NULL, cup_id VARCHAR(30) NOT NULL, season VARCHAR(4) NOT NULL, name VARCHAR(255) NOT NULL, level INT NOT NULL DEFAULT 1, gender VARCHAR(1) NOT NULL DEFAULT \'X\', PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_cup_cup_id ON cup (cup_id)');

        $this->addSql('CREATE TABLE cup_standing (id SERIAL NOT NULL, cup_id INT NOT NULL, athlete_id INT NOT NULL, rank INT NOT NULL DEFAULT 0, score INT NOT NULL DEFAULT 0, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_cup_standing_cup_athlete ON cup_standing (cup_id, athlete_id)');
        $this->addSql('ALTER TABLE cup_standing ADD CONSTRAINT fk_cup_standing_cup_id FOREIGN KEY (cup_id) REFERENCES cup (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE cup_standing ADD CONSTRAINT fk_cup_standing_athlete_id FOREIGN KEY (athlete_id) REFERENCES athlete (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE race_result DROP CONSTRAINT fk_race_result_race_id');
        $this->addSql('ALTER TABLE race_result DROP CONSTRAINT fk_race_result_athlete_id');
        $this->addSql('ALTER TABLE race DROP CONSTRAINT fk_race_event_id');
        $this->addSql('ALTER TABLE cup_standing DROP CONSTRAINT fk_cup_standing_cup_id');
        $this->addSql('ALTER TABLE cup_standing DROP CONSTRAINT fk_cup_standing_athlete_id');
        $this->addSql('DROP TABLE race_result');
        $this->addSql('DROP TABLE race');
        $this->addSql('DROP TABLE cup_standing');
        $this->addSql('DROP TABLE cup');
        $this->addSql('DROP TABLE biathlon_event');
        $this->addSql('DROP TABLE athlete');
    }
}
