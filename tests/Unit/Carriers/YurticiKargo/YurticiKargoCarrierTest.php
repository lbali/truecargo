<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Carriers\YurticiKargo;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use TrueCargo\Builder\ShipmentRequestBuilder;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\Enums\Carrier;
use TrueCargo\Factory\CarrierFactory;
use TrueCargo\ValueObjects\Address;
use TrueCargo\ValueObjects\Package;
use TrueCargo\ValueObjects\Recipient;
use TrueCargo\ValueObjects\Sender;

final class YurticiKargoCarrierTest extends TestCase
{
    /**
     * @return iterable<string, array{Carrier, mixed, mixed}>
     */
    public static function boşKimlikBilgileri(): iterable
    {
        foreach ([Carrier::Yurtici, Carrier::Ptt] as $carrier) {
            yield $carrier->value.': ikisi de boş' => [$carrier, '', ''];
            yield $carrier->value.': kullanıcı boş' => [$carrier, '', 'gizli'];
            yield $carrier->value.': şifre boş' => [$carrier, 'kullanici', ''];
            yield $carrier->value.': tanımsız' => [$carrier, null, null];
        }
    }

    #[Test]
    #[DataProvider('boşKimlikBilgileri')]
    public function boş_webhook_kimlik_bilgisi_doğrulamayı_geçemez(Carrier $carrier, mixed $user, mixed $pass): void
    {
        $instance = $this->carrier($carrier, ['webhook_user' => $user, 'webhook_password' => $pass]);

        $header = 'Basic '.base64_encode((is_string($user) ? $user : '').':'.(is_string($pass) ? $pass : ''));

        $this->assertFalse($instance->validateWebhookPayload([], ['Authorization' => $header]));
        $this->assertFalse($instance->validateWebhookPayload([], ['Authorization' => 'Basic '.base64_encode(':')]));
    }

    #[Test]
    public function doğru_basic_auth_webhook_doğrulamasını_geçer(): void
    {
        foreach ([Carrier::Yurtici, Carrier::Ptt] as $carrier) {
            $instance = $this->carrier($carrier, ['webhook_user' => 'kargo', 'webhook_password' => 's3cret']);

            $this->assertTrue($instance->validateWebhookPayload([], [
                'authorization' => ['Basic '.base64_encode('kargo:s3cret')],
            ]));
            $this->assertFalse($instance->validateWebhookPayload([], [
                'authorization' => ['Basic '.base64_encode('kargo:yanlis')],
            ]));
        }
    }

    #[Test]
    public function vergi_dairesi_alanına_vergi_numarası_yazılmaz(): void
    {
        $captured = null;
        $client = $this->createMock(ClientInterface::class);
        $client->method('sendRequest')->willReturnCallback(
            function (RequestInterface $request) use (&$captured): Response {
                $captured = (string) $request->getBody();

                return new Response(200, [], '<Response><outResult>0</outResult></Response>');
            },
        );

        $carrier = (new CarrierFactory)->create(Carrier::Yurtici, $this->config(), $client);

        $address = new Address(line1: 'Kızılay Mah. No:12', city: 'Ankara', district: 'Çankaya', postalCode: '06420');

        $carrier->createShipment(
            ShipmentRequestBuilder::create()
                ->sender(new Sender(name: 'Gönderen', phone: '5551234567', address: $address))
                ->recipient(new Recipient(
                    name: 'Alıcı Ltd',
                    phone: '5559876543',
                    address: $address,
                    taxNumber: '1234567890',
                    taxOfficeId: '6001',
                ))
                ->package(new Package(weight: 1.0, width: 10, height: 10, depth: 10))
                ->build(),
        );

        $this->assertIsString($captured);
        $this->assertStringContainsString('<taxOfficeId>6001</taxOfficeId>', $captured);
        $this->assertStringContainsString('<taxNumber>1234567890</taxNumber>', $captured);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function carrier(Carrier $carrier, array $extra): WebhookInterface
    {
        $instance = (new CarrierFactory)->create(
            $carrier,
            [...$this->config(), ...$extra],
            $this->createStub(ClientInterface::class),
        );

        $this->assertInstanceOf(WebhookInterface::class, $instance);

        return $instance;
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        return [
            'endpoint' => 'https://test.example.com/ws',
            'username' => 'test_user',
            'password' => 'test_pass',
            'customer_code' => 'C1',
        ];
    }
}
