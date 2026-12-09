<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Decorators;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Decorators\LoggingCarrier;
use TrueCargo\Enums\Carrier;
use TrueCargo\Exceptions\CarrierException;

final class LoggingCarrierTest extends TestCase
{
    #[Test]
    public function exception_mesajındaki_kimlik_bilgisi_loga_açık_yazılmaz(): void
    {
        $logger = new class extends AbstractLogger
        {
            /** @var list<array{level: mixed, message: string, context: array<mixed>}> */
            public array $records = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->records[] = ['level' => $level, 'message' => (string) $message, 'context' => $context];
            }
        };

        $inner = $this->createStub(CarrierInterface::class);
        $inner->method('carrier')->willReturn(Carrier::Yurtici);
        $inner->method('track')->willThrowException(CarrierException::httpError(
            'Yurtiçi Kargo',
            500,
            '<wsPassword>CokGizliSifre123</wsPassword><email>ahmet@example.com</email>',
        ));

        try {
            (new LoggingCarrier($inner, $logger))->track('YK1');
            $this->fail('Exception yeniden fırlatılmalıydı.');
        } catch (CarrierException) {
            // beklenen
        }

        $errors = array_values(array_filter($logger->records, static fn (array $r): bool => $r['level'] === 'error'));
        $this->assertCount(1, $errors);

        $logged = (string) json_encode($errors[0]['context'], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('CokGizliSifre123', $logged);
        $this->assertStringNotContainsString('ahmet@example.com', $logged);
        $this->assertStringContainsString('HTTP 500', $logged);
        $this->assertSame(CarrierException::class, $errors[0]['context']['exception_class']);
    }
}
