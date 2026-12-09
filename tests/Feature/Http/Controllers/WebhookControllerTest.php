<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Feature\Http\Controllers;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use TrueCargo\Events\WebhookReceived;
use TrueCargo\Tests\TestCase;
use TrueCargo\TrueCargoManager;

final class WebhookControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('truecargo.carriers.mng_test', [
            'driver' => 'mng',
            'endpoint' => 'https://test.example.com',
            'api_key' => 'test_key',
            'api_secret' => 'test-mng-secret',
            'customer_number' => '1',
        ]);

        // Singleton cache'i temizle — testler arası config değişiklikleri için
        $this->app->forgetInstance(TrueCargoManager::class);
    }

    #[Test]
    public function geçerli_hmac_ile_webhook_200_döner_ve_event_fırlar(): void
    {
        Event::fake([WebhookReceived::class]);

        $payload = ['trackingNumber' => 'MN123', 'statusCode' => '6'];
        $rawBody = (string) json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, 'test-mng-secret');

        $response = $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/mng_test',
            parameters: [],
            cookies: [],
            files: [],
            server: [
                'HTTP_X_MNG_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
                'REMOTE_ADDR' => '127.0.0.1',
            ],
            content: $rawBody,
        );

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'trackingNumber' => 'MN123']);

        Event::assertDispatched(WebhookReceived::class, function (WebhookReceived $event): bool {
            return $event->payload->signatureValid === true
                && $event->payload->trackingNumber === 'MN123';
        });
    }

    #[Test]
    public function geçersiz_imza_401_döner_ve_event_fırlamaz(): void
    {
        Event::fake([WebhookReceived::class]);

        $rawBody = (string) json_encode(['trackingNumber' => 'MN999']);

        $response = $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/mng_test',
            parameters: [],
            cookies: [],
            files: [],
            server: [
                'HTTP_X_MNG_SIGNATURE' => 'kasten-yanlış-imza',
                'CONTENT_TYPE' => 'application/json',
            ],
            content: $rawBody,
        );

        $response->assertStatus(401);
        Event::assertNotDispatched(WebhookReceived::class);
    }

    #[Test]
    public function imza_hic_yoksa_401_döner(): void
    {
        $rawBody = (string) json_encode(['trackingNumber' => 'MN1']);

        $response = $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/mng_test',
            parameters: [],
            cookies: [],
            files: [],
            server: ['CONTENT_TYPE' => 'application/json'],
            content: $rawBody,
        );

        $response->assertStatus(401);
    }

    #[Test]
    public function event_payload_raw_payload_maskelenir(): void
    {
        Event::fake([WebhookReceived::class]);

        $payload = [
            'trackingNumber' => 'MN555',
            'statusCode' => '6',
            'recipient' => [
                'phone' => '5551234567',
                'tc_kimlik' => '12345678901',
                'email' => 'ahmet@example.com',
            ],
        ];
        $rawBody = (string) json_encode($payload);
        $signature = hash_hmac('sha256', $rawBody, 'test-mng-secret');

        $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/mng_test',
            parameters: [],
            cookies: [],
            files: [],
            server: [
                'HTTP_X_MNG_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            content: $rawBody,
        )->assertStatus(200);

        Event::assertDispatched(WebhookReceived::class, function (WebhookReceived $event): bool {
            /** @var array<string, mixed> $recipient */
            $recipient = $event->payload->rawPayload['recipient'] ?? [];

            return is_string($recipient['phone'])
                && str_contains($recipient['phone'], '*')
                && $recipient['phone'] !== '5551234567'
                && $recipient['tc_kimlik'] !== '12345678901'
                && $event->payload->trackingNumber === 'MN555';
        });
    }

    #[Test]
    public function ip_allowlist_dışındaki_kaynaklar_403_alır(): void
    {
        Event::fake([WebhookReceived::class]);

        config()->set('truecargo.webhook.allowed_ips', ['10.0.0.1']);

        $rawBody = (string) json_encode(['trackingNumber' => 'MN777']);
        $signature = hash_hmac('sha256', $rawBody, 'test-mng-secret');

        $response = $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/mng_test',
            parameters: [],
            cookies: [],
            files: [],
            server: [
                'HTTP_X_MNG_SIGNATURE' => $signature,
                'CONTENT_TYPE' => 'application/json',
                'REMOTE_ADDR' => '203.0.113.99',
            ],
            content: $rawBody,
        );

        $response->assertStatus(403);
        Event::assertNotDispatched(WebhookReceived::class);
    }

    #[Test]
    public function bilinmeyen_sağlayıcı_404_döner(): void
    {
        Event::fake([WebhookReceived::class]);

        $response = $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/olmayan_kargo',
            parameters: [],
            cookies: [],
            files: [],
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{}',
        );

        $response->assertStatus(404);
        $response->assertJson(['success' => false]);
        Event::assertNotDispatched(WebhookReceived::class);
    }

    #[Test]
    public function boş_kimlik_bilgili_yurtiçi_webhook_401_döner(): void
    {
        Event::fake([WebhookReceived::class]);

        config()->set('truecargo.carriers.yurtici_bos', [
            'driver' => 'yurtici',
            'endpoint' => 'https://test.example.com',
            'username' => 'u',
            'password' => 'p',
            'webhook_user' => '',
            'webhook_password' => '',
        ]);
        $this->app->forgetInstance(TrueCargoManager::class);

        $response = $this->call(
            method: 'POST',
            uri: '/truecargo/webhook/yurtici_bos',
            parameters: [],
            cookies: [],
            files: [],
            server: [
                'HTTP_AUTHORIZATION' => 'Basic '.base64_encode(':'),
                'CONTENT_TYPE' => 'application/json',
            ],
            content: (string) json_encode(['trackingNumber' => 'YK1', 'statusCode' => '500']),
        );

        $response->assertStatus(401);
        Event::assertNotDispatched(WebhookReceived::class);
    }
}
