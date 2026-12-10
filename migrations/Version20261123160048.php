<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261123160048 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE hodina (id INT AUTO_INCREMENT NOT NULL, poradi INT NOT NULL, zacatek TIME NOT NULL, konec TIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lessons (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, type VARCHAR(255) NOT NULL, time_start TIME NOT NULL, time_end TIME NOT NULL, room VARCHAR(5) NOT NULL, teacher VARCHAR(255) NOT NULL, day_of_week INT NOT NULL, timtable_id INT NOT NULL, INDEX IDX_3F4218D92C7F2EE1 (timtable_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE semestr (id INT AUTO_INCREMENT NOT NULL, academic_year VARCHAR(255) NOT NULL, type VARCHAR(255) NOT NULL, date_start DATE NOT NULL, date_end DATE NOT NULL, is_active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE timetable (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, is_active TINYINT NOT NULL, owner_id INT NOT NULL, INDEX IDX_6B1F6707E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, username VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, full_name VARCHAR(255) DEFAULT NULL, email VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_USERNAME (username), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE lessons ADD CONSTRAINT FK_3F4218D92C7F2EE1 FOREIGN KEY (timtable_id) REFERENCES timetable (id)');
        $this->addSql('ALTER TABLE timetable ADD CONSTRAINT FK_6B1F6707E3C61F9 FOREIGN KEY (owner_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE lessons DROP FOREIGN KEY FK_3F4218D92C7F2EE1');
        $this->addSql('ALTER TABLE timetable DROP FOREIGN KEY FK_6B1F6707E3C61F9');
        $this->addSql('DROP TABLE hodina');
        $this->addSql('DROP TABLE lessons');
        $this->addSql('DROP TABLE semestr');
        $this->addSql('DROP TABLE timetable');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
