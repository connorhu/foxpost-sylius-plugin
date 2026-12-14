<?php

declare(strict_types=1);

namespace CodeConjure\SyliusFoxPostPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\IntegerType;
use Doctrine\Migrations\AbstractMigration;

final class Version20260918000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'FoxPost: a delivery_kind oszlop INT helyett VARCHAR(64) slug.';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(
            !self::isInteger($schema),
            'A delivery_kind már slug.',
        );

        $this->addSql("ALTER TABLE foxpost_parcel ALTER COLUMN delivery_kind TYPE VARCHAR(64) USING CASE delivery_kind WHEN 1 THEN 'foxpost_home_delivery' WHEN 2 THEN 'foxpost_parcel_locker' END");
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(
            self::isInteger($schema),
            'A delivery_kind már integer.',
        );

        $this->addSql("ALTER TABLE foxpost_parcel ALTER COLUMN delivery_kind TYPE INT USING CASE delivery_kind WHEN 'foxpost_home_delivery' THEN 1 WHEN 'foxpost_parcel_locker' THEN 2 END");
    }

    /**
     * A típus osztályán dönt, nem a nevén: a DBAL 4 kivette a
     * `Type::getName()`-et (#205). Az `IntegerType` a DBAL 3-ban és 4-ben is
     * ugyanaz az osztály.
     */
    private static function isInteger(Schema $schema): bool
    {
        return $schema->getTable('foxpost_parcel')->getColumn('delivery_kind')->getType() instanceof IntegerType;
    }
}
