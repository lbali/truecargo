<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Validation;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Exceptions\ValidationException;
use TrueCargo\Validation\ValidationPipeline;
use TrueCargo\Validation\ValidatorInterface;

final class ValidationPipelineTest extends TestCase
{
    #[Test]
    public function tüm_doğrulayıcılar_çalıştırılır_hatalar_birleştirilir(): void
    {
        $v1 = new class implements ValidatorInterface
        {
            public function validate(array $data): array
            {
                return ['field_a' => ['hata a']];
            }
        };

        $v2 = new class implements ValidatorInterface
        {
            public function validate(array $data): array
            {
                return ['field_b' => ['hata b']];
            }
        };

        $pipeline = new ValidationPipeline($v1, $v2);

        try {
            $pipeline->validate([]);
            $this->fail('ValidationException bekleniyordu.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('field_a', $e->errors());
            $this->assertArrayHasKey('field_b', $e->errors());
        }
    }

    #[Test]
    public function hata_yoksa_sessizce_tamamlanır(): void
    {
        $noop = new class implements ValidatorInterface
        {
            public function validate(array $data): array
            {
                return [];
            }
        };

        $pipeline = new ValidationPipeline($noop);

        $pipeline->validate(['anything']);
        $this->expectNotToPerformAssertions();
    }

    #[Test]
    public function default_pipeline_standart_doğrulayıcıları_içerir(): void
    {
        $pipeline = ValidationPipeline::default();

        $this->expectException(ValidationException::class);

        $pipeline->validate([
            'sender' => null,
            'recipient' => null,
            'packages' => [],
        ]);
    }
}
