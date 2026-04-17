<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\YurticiKargo;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * Yurtiçi Kargo gövde düzeyinde kriptografik imza kullanmaz.
 * Kimlik doğrulama wsUserName/wsPassword alanlarıyla gövdede yapılır.
 *
 * Null-Object uygulaması: generate() boş string döner, verify() her zaman false döner
 * (webhook için fail-closed).
 */
final class YurticiKargoHashGenerator implements HashGeneratorInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $credentials
     */
    public function generate(array $data, array $credentials): string
    {
        return '';
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $credentials
     */
    public function verify(array $data, string $receivedHash, array $credentials): bool
    {
        // Yurtiçi Kargo'da imza doğrulaması yoktur — fail-closed davranış.
        return false;
    }
}
