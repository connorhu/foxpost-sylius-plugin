<?php

declare(strict_types=1);

namespace CodeConjure\SyliusFoxPostPlugin\Tests\Unit\Migrations;

use CodeConjure\SyliusFoxPostPlugin\Migrations\Version20260918000003;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\Exception\SkipMigration;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * A `delivery_kind` INT → slug migráció a `skipIf()`-jén dönti el, hogy van-e
 * dolga. Ez a döntés a DBAL 4-ben eltört (a `Type::getName()` megszűnt, #205);
 * a teszt mindkét DBAL-soron a valódi `Schema` objektumon méri.
 */
final class DeliveryKindSlugMigrationTest extends TestCase
{
    public function testAnIntegerColumnIsConvertedToASlug(): void
    {
        $migration = self::migration();

        $migration->up(self::schema(Types::INTEGER));

        $sql = array_map(static fn ($query): string => $query->getStatement(), $migration->getSql());
        self::assertCount(1, $sql);
        self::assertStringContainsString('TYPE VARCHAR(64)', $sql[0]);
    }

    public function testASlugColumnIsSkippedOnTheWayUp(): void
    {
        $this->expectException(SkipMigration::class);

        self::migration()->up(self::schema(Types::STRING));
    }

    public function testASlugColumnIsConvertedBackOnTheWayDown(): void
    {
        $migration = self::migration();

        $migration->down(self::schema(Types::STRING));

        $sql = array_map(static fn ($query): string => $query->getStatement(), $migration->getSql());
        self::assertCount(1, $sql);
        self::assertStringContainsString('TYPE INT', $sql[0]);
    }

    public function testAnIntegerColumnIsSkippedOnTheWayDown(): void
    {
        $this->expectException(SkipMigration::class);

        self::migration()->down(self::schema(Types::INTEGER));
    }

    private static function migration(): Version20260918000003
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        return new Version20260918000003($connection, new NullLogger());
    }

    private static function schema(string $type): Schema
    {
        $schema = new Schema();
        $schema->createTable('foxpost_parcel')->addColumn('delivery_kind', $type, ['length' => 64]);

        return $schema;
    }
}
