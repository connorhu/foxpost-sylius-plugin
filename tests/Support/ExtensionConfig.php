<?php

declare(strict_types=1);

namespace CodeConjure\SyliusFoxPostPlugin\Tests\Support;

use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Egy extension prepend-elt konfigurációi, Symfony-soron függetlenül.
 *
 * A `ContainerBuilder::getExtensionConfig()` a 7.4-ben `array<array<string,
 * mixed>>`, a 8.x-ben `list<mixed>` típusú. A plugin mindkét soron fut (#205),
 * ezért a tesztek ezen át olvassák, és az elemek típusát itt, futásidőben
 * ellenőrizzük.
 */
final class ExtensionConfig
{
    /** @return list<array<mixed>> */
    public static function of(ContainerBuilder $container, string $extension): array
    {
        return self::arrays($container->getExtensionConfig($extension));
    }

    /**
     * @param array<mixed> $configs
     *
     * @return list<array<mixed>>
     */
    private static function arrays(array $configs): array
    {
        $arrays = [];
        foreach ($configs as $config) {
            if (!\is_array($config)) {
                throw new \UnexpectedValueException(\sprintf('Nem tömb extension-konfiguráció: %s.', get_debug_type($config)));
            }
            $arrays[] = $config;
        }

        return $arrays;
    }
}
