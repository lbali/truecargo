<?php

declare(strict_types=1);

namespace TrueCargo\Factory;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\SerializerInterface;
use TrueCargo\Enums\Carrier;
use TrueCargo\Exceptions\InvalidConfigurationException;
use TrueCargo\Serializers\FormSerializer;
use TrueCargo\Serializers\JsonSerializer;
use TrueCargo\Serializers\XmlSerializer;

/**
 * Registry tabanlı sağlayıcı fabrikası.
 *
 * Her sağlayıcı bileşenlerini (serializer, hash generator, response parser, carrier class)
 * statik registry aracılığıyla kaydeder. Yeni sağlayıcılar bu sınıfı değiştirmeden
 * ServiceProvider'dan `CarrierFactory::register()` çağrılarak eklenebilir (Open/Closed).
 */
final class CarrierFactory
{
    /**
     * @var array<string, array{
     *     carrier: class-string<CarrierInterface>,
     *     hashGenerator: class-string,
     *     responseParser: class-string,
     *     serializer: SerializerInterface|class-string<SerializerInterface>
     * }>
     */
    private static array $registry = [];

    private static bool $defaultsRegistered = false;

    /**
     * @param  class-string<CarrierInterface>  $carrierClass
     * @param  class-string  $hashGeneratorClass
     * @param  class-string  $responseParserClass
     * @param  SerializerInterface|class-string<SerializerInterface>  $serializer
     */
    public static function register(
        Carrier $carrier,
        string $carrierClass,
        string $hashGeneratorClass,
        string $responseParserClass,
        SerializerInterface|string $serializer,
    ): void {
        self::$registry[$carrier->value] = [
            'carrier' => $carrierClass,
            'hashGenerator' => $hashGeneratorClass,
            'responseParser' => $responseParserClass,
            'serializer' => $serializer,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function create(
        Carrier $carrier,
        array $config,
        ClientInterface $httpClient,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ): CarrierInterface {
        self::ensureDefaultsRegistered();

        $entry = self::$registry[$carrier->value]
            ?? throw InvalidConfigurationException::carrierNotConfigured($carrier->value);

        $serializer = $entry['serializer'] instanceof SerializerInterface
            ? $entry['serializer']
            : new $entry['serializer']();

        /** @var CarrierInterface $instance */
        $instance = new $entry['carrier'](
            config: $config,
            serializer: $serializer,
            hashGenerator: new $entry['hashGenerator'](),
            responseParser: new $entry['responseParser'](),
            httpClient: $httpClient,
            requestFactory: $requestFactory,
            streamFactory: $streamFactory,
        );

        return $instance;
    }

    /**
     * Test veya paket kullanıcılarının registry'yi sıfırlaması için.
     */
    public static function resetRegistry(): void
    {
        self::$registry = [];
        self::$defaultsRegistered = false;
    }

    private static function ensureDefaultsRegistered(): void
    {
        if (self::$defaultsRegistered) {
            return;
        }

        self::$defaultsRegistered = true;

        // ─── SOAP/XML tabanlı yerel sağlayıcılar ────────────────
        self::registerXml(Carrier::Yurtici, 'ShippingOrderVO');
        self::registerXml(Carrier::Aras, 'Order');
        self::registerXml(Carrier::Mng, 'ShipmentOrder');
        self::registerXml(Carrier::Ptt, 'ShipmentRequest');
        self::registerXml(Carrier::Surat, 'ShipmentOrder');

        // ─── JSON REST tabanlı sağlayıcılar ─────────────────────
        self::registerJson(Carrier::HepsiJet);
        self::registerJson(Carrier::TrendyolExpress);
        self::registerJson(Carrier::Sendeo);
        self::registerJson(Carrier::KolayGelsin);
        self::registerJson(Carrier::Ups);
        self::registerJson(Carrier::Dhl);
        self::registerJson(Carrier::FedEx);
    }

    private static function registerXml(Carrier $carrier, string $rootElement): void
    {
        $ns = self::carrierNamespace($carrier);

        self::register(
            carrier: $carrier,
            carrierClass: $ns.'Carrier',
            hashGeneratorClass: $ns.'HashGenerator',
            responseParserClass: $ns.'ResponseParser',
            serializer: new XmlSerializer($rootElement, $carrier->label()),
        );
    }

    private static function registerJson(Carrier $carrier): void
    {
        $ns = self::carrierNamespace($carrier);

        self::register(
            carrier: $carrier,
            carrierClass: $ns.'Carrier',
            hashGeneratorClass: $ns.'HashGenerator',
            responseParserClass: $ns.'ResponseParser',
            serializer: new JsonSerializer($carrier->label()),
        );
    }

    /**
     * @param  Carrier  $carrier
     */
    private static function registerWithSerializer(Carrier $carrier, SerializerInterface $serializer): void
    {
        $ns = self::carrierNamespace($carrier);

        self::register(
            carrier: $carrier,
            carrierClass: $ns.'Carrier',
            hashGeneratorClass: $ns.'HashGenerator',
            responseParserClass: $ns.'ResponseParser',
            serializer: $serializer,
        );
    }

    private static function carrierNamespace(Carrier $carrier): string
    {
        $folder = match ($carrier) {
            Carrier::Yurtici => 'YurticiKargo',
            Carrier::Aras => 'ArasKargo',
            Carrier::Mng => 'MngKargo',
            Carrier::Ptt => 'PttKargo',
            Carrier::Surat => 'SuratKargo',
            Carrier::HepsiJet => 'HepsiJet',
            Carrier::TrendyolExpress => 'TrendyolExpress',
            Carrier::Sendeo => 'Sendeo',
            Carrier::KolayGelsin => 'KolayGelsin',
            Carrier::Ups => 'UPS',
            Carrier::Dhl => 'DHL',
            Carrier::FedEx => 'FedEx',
        };

        return "TrueCargo\\Carriers\\{$folder}\\{$folder}";
    }
}
