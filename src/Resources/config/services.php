<?php

declare(strict_types=1);

use CodeConjure\FoxPost\Client;
use CodeConjure\FoxPost\Environment;
use CodeConjure\SyliusFoxPostPlugin\CachedParcelLockerProvider;
use CodeConjure\SyliusFoxPostPlugin\Command\FoxPostTrackingSyncCommand;
use CodeConjure\SyliusFoxPostPlugin\Controller\FoxPostLabelController;
use CodeConjure\SyliusFoxPostPlugin\Controller\FoxPostParcelController;
use CodeConjure\SyliusFoxPostPlugin\EligibilityChecker;
use CodeConjure\SyliusFoxPostPlugin\Form\Extension\ChannelTypeExtension;
use CodeConjure\SyliusFoxPostPlugin\Form\Extension\ShippingMethodTypeExtension;
use CodeConjure\SyliusFoxPostPlugin\FoxPostLabelService;
use CodeConjure\SyliusFoxPostPlugin\FoxPostParcelPayloadFactory;
use CodeConjure\SyliusFoxPostPlugin\FoxPostParcelRegistrationService;
use CodeConjure\SyliusFoxPostPlugin\FoxPostTrackingSyncService;
use CodeConjure\SyliusFoxPostPlugin\Menu\AdminMenuListener;
use CodeConjure\SyliusFoxPostPlugin\Repository\FoxpostParcelRepository;
use CodeConjure\SyliusFoxPostPlugin\Twig\FoxPostExtension;
use CodeConjure\SyliusFoxPostPlugin\Twig\FoxPostRuntime;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use Symfony\Component\HttpClient\Psr18Client;

/*
 * A plugin szolgáltatásai. A Symfony 8 kivette az `XmlFileLoader`-t, ezért a
 * korábbi `services.xml` helyett ez a fájl (#205), a carrier-bundle és a GLS
 * plugin mintájára.
 */
return static function (ContainerConfigurator $container): void {
    // C4: a sandbox-kapcsoló explicit paraméter, nem egy közvetlen
    // `%env(bool:FOXPOST_SANDBOX)%` argumentum. A teljes argumentumként álló
    // env-placeholder a PhpDumper egy külön ágán megy át, ami bizonyos
    // állapotban futásidőben `getParameter('env(bool:FOXPOST_SANDBOX)')`-t
    // generál, és ParameterNotFoundException-t dob. A regisztrált paramétert a
    // ResolveParameterPlaceHoldersPass a paraméter-bag saját feloldásán át
    // kezeli: ez a Symfony legszélesebb körben tesztelt útja env-értékekhez.
    $container->parameters()
        ->set('codeconjure.foxpost.sandbox', '%env(bool:FOXPOST_SANDBOX)%');

    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
            ->private();

    $services->set(FoxpostParcelRepository::class)
        ->args([service('doctrine')])
        ->tag('doctrine.repository_service');

    $services->set('codeconjure.foxpost.http_client', Psr18Client::class);

    $services->set(Client::class)
        ->args([
            service('codeconjure.foxpost.http_client'),
            service('nyholm.psr7.psr17_factory'),
            service('nyholm.psr7.psr17_factory'),
            '%env(FOXPOST_USERNAME)%',
            '%env(FOXPOST_PASSWORD)%',
            '%env(FOXPOST_API_KEY)%',
            service('codeconjure.foxpost.environment'),
        ]);

    $services->set('codeconjure.foxpost.environment', Environment::class)
        ->factory([Environment::class, 'fromSandboxFlag'])
        ->args([param('codeconjure.foxpost.sandbox')]);

    $services->set(EligibilityChecker::class);
    $services->set(FoxPostParcelPayloadFactory::class);
    $services->set(FoxPostParcelRegistrationService::class);
    $services->set(FoxPostLabelService::class);
    $services->set(CachedParcelLockerProvider::class);

    $services->set(FoxPostTrackingSyncService::class)
        ->tag('monolog.logger', ['channel' => 'foxpost']);

    // A csomagstátuszok automatikus frissítése a FoxPost API-ból. Az
    // #[AsCommand] attribútum + az autoconfigure teszi fel a console.command
    // taget.
    $services->set(FoxPostTrackingSyncCommand::class);

    // Admin felület: controllerek, menü, Twig.
    $services->set(FoxPostParcelController::class);
    $services->set(FoxPostLabelController::class);
    $services->set(AdminMenuListener::class);
    $services->set(FoxPostExtension::class);
    $services->set(FoxPostRuntime::class);

    // A pénztár két mezője (pickupPointId, phoneNumber) és a validációs
    // csoportjaik a #15 óta a közös codeconjure/sylius-carrier-bundle-é: a
    // FoxPost nem ad saját mezőt a checkout form-okhoz.

    // Admin: a szállítási mód foxpostDefaultSize mezője (a deliveryKind mező a
    // boltban marad, lásd az osztály PHPDoc-ját) és a csatorna
    // foxpostLabelPageSize mezője. Az autoconfigure a getExtendedTypes()-ből
    // teszi fel a form.type_extension taget.
    $services->set(ShippingMethodTypeExtension::class);
    $services->set(ChannelTypeExtension::class);
};
