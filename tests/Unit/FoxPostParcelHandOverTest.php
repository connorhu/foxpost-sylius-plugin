<?php

declare(strict_types=1);

namespace CodeConjure\SyliusFoxPostPlugin\Tests\Unit;

use CodeConjure\FoxPost\Client;
use CodeConjure\FoxPost\Environment;
use CodeConjure\SyliusFoxPostPlugin\Entity\FoxpostParcelStatus;
use CodeConjure\SyliusFoxPostPlugin\FoxPostParcelPayloadFactory;
use CodeConjure\SyliusFoxPostPlugin\FoxPostParcelRegistrationService;
use CodeConjure\SyliusFoxPostPlugin\Repository\FoxpostParcelRepository;
use CodeConjure\SyliusFoxPostPlugin\Tests\Support\ParcelFixture;
use CodeConjure\SyliusFoxPostPlugin\Tests\Support\ParcelWorkflow;
use Doctrine\ORM\EntityManagerInterface;
use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Sylius\Abstraction\StateMachine\StateMachineInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\GenericEvent;

/**
 * A „Feladva" gomb (`handOver`) a Sylius szállítmányát is feladottra állítja.
 *
 * A 0.4.1-ig ez egy nyers `setState('shipped')` volt, ezért három dolog
 * maradt el, ami a Sylius saját „Feladás" gombjánál megtörténik:
 *
 *   - a `sylius_shipment` állapotgép `ship` átmenetének mellékhatásai (a
 *     rendelés szállítási állapota, a `shippedAt`);
 *   - a `sylius.shipment.post_ship` esemény — erre küldi a Sylius admin a vevő
 *     szállítási értesítőjét (`ShipmentShipListener`), tehát FoxPost-csomagnál
 *     a vevő nem kapott levelet;
 *   - a nyomkövetési szám: a Sylius gombja űrlapon kéri, itt a FoxPost
 *     vonalkódja az.
 */
final class FoxPostParcelHandOverTest extends TestCase
{
    /** @var list<string> */
    private array $calls = [];

    public function testItShipsThroughTheStateMachineSetsTrackingAndAnnouncesTheShipmentAfterFlush(): void
    {
        $shipment = ParcelFixture::shipment();
        $shipment->setState('ready');
        $parcel = ParcelFixture::parcel(FoxpostParcelStatus::Packed, shipment: $shipment);
        $announced = [];

        $this->service($announced)->handOver($parcel);

        self::assertSame(ParcelFixture::BARCODE, $shipment->getTracking());
        self::assertSame('shipped', $shipment->getState());
        self::assertSame(FoxpostParcelStatus::HandedOver, $parcel->getInternalStatus());
        self::assertSame([$shipment], $announced);
        // A levél a mentés UTÁN megy ki, mint a Sylius resource-controllerénél.
        self::assertSame(['apply sylius_shipment ship', 'flush', 'post_ship'], $this->calls);
    }

    public function testAnExistingTrackingNumberIsKept(): void
    {
        $shipment = ParcelFixture::shipment();
        $shipment->setState('ready');
        $shipment->setTracking('KEZI-123');
        $announced = [];

        $this->service($announced)->handOver(ParcelFixture::parcel(FoxpostParcelStatus::Packed, shipment: $shipment));

        self::assertSame('KEZI-123', $shipment->getTracking());
    }

    /**
     * Ha a szállítmányt az adminban már feladták, a csomag átadása nem küld
     * második értesítőt.
     */
    public function testAnAlreadyShippedShipmentIsNeitherShippedNorAnnouncedAgain(): void
    {
        $shipment = ParcelFixture::shipment();
        $shipment->setState('shipped');
        $parcel = ParcelFixture::parcel(FoxpostParcelStatus::Packed, shipment: $shipment);
        $announced = [];

        $this->service($announced)->handOver($parcel);

        self::assertSame(FoxpostParcelStatus::HandedOver, $parcel->getInternalStatus());
        self::assertSame([], $announced);
        self::assertSame(['flush'], $this->calls);
    }

    /**
     * @param list<ShipmentInterface> $announced
     */
    private function service(array &$announced): FoxPostParcelRegistrationService
    {
        $calls = &$this->calls;

        $stateMachine = self::createStub(StateMachineInterface::class);
        $stateMachine->method('can')->willReturnCallback(
            static fn (object $subject, string $graph, string $transition): bool => $subject instanceof ShipmentInterface && $graph === 'sylius_shipment' && $transition === 'ship' && $subject->getState() === 'ready',
        );
        $stateMachine->method('apply')->willReturnCallback(static function (object $subject, string $graph, string $transition) use (&$calls): void {
            $calls[] = \sprintf('apply %s %s', $graph, $transition);
            \assert($subject instanceof ShipmentInterface);
            $subject->setState('shipped');
        });

        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('flush')->willReturnCallback(static function () use (&$calls): void {
            $calls[] = 'flush';
        });

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener('sylius.shipment.post_ship', static function (GenericEvent $event) use (&$calls, &$announced): void {
            $calls[] = 'post_ship';
            $subject = $event->getSubject();
            \assert($subject instanceof ShipmentInterface);
            $announced[] = $subject;
        });

        $psr17 = new Psr17Factory();

        return new FoxPostParcelRegistrationService(
            new Client(new MockClient(), $psr17, $psr17, 'felhasznalo', 'jelszo', 'kulcs', Environment::Production),
            new FoxPostParcelPayloadFactory(),
            self::createStub(FoxpostParcelRepository::class),
            $entityManager,
            ParcelWorkflow::stateMachine(),
            $stateMachine,
            $dispatcher,
        );
    }
}
