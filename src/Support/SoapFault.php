<?php

declare(strict_types=1);

namespace TrueCargo\Support;

/**
 * Ayrıştırılmış (diziye çevrilmiş) sağlayıcı yanıtında SOAP Fault arar.
 *
 * Hem SOAP 1.1 (`faultcode` / `faultstring`) hem SOAP 1.2 (`Code/Value`,
 * `Reason/Text`) biçimini tanır. Anahtar adları büyük/küçük harf duyarsız
 * karşılaştırılır; `soap:Fault` gibi önekli adlar da yakalanır.
 */
final class SoapFault
{
    private const MAX_DEPTH = 5;

    /**
     * @param  array<array-key, mixed>  $rawResponse
     * @return array{code: string, message: string}|null
     */
    public static function detect(array $rawResponse): ?array
    {
        $fault = self::findFault($rawResponse, 0);

        if ($fault === null) {
            return null;
        }

        $code = self::stringValue($fault, ['faultcode', 'code']);
        $message = self::stringValue($fault, ['faultstring', 'reason', 'detail']);

        return [
            'code' => $code !== '' ? $code : 'SOAP_FAULT',
            'message' => $message !== '' ? $message : 'Sağlayıcı SOAP Fault döndürdü.',
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>|null
     */
    private static function findFault(array $data, int $depth): ?array
    {
        if ($depth > self::MAX_DEPTH) {
            return null;
        }

        foreach ($data as $key => $value) {
            if (self::localName((string) $key) === 'fault') {
                return is_array($value) ? $value : ['faultstring' => is_scalar($value) ? (string) $value : ''];
            }
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $found = self::findFault($value, $depth + 1);

                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * SOAP 1.2'de değer bir alt elemanda durur (`Code/Value`, `Reason/Text`);
     * bu yüzden dizi gelirse ilk skaler alt değer alınır.
     *
     * @param  array<array-key, mixed>  $fault
     * @param  list<string>  $names
     */
    private static function stringValue(array $fault, array $names): string
    {
        foreach ($fault as $key => $value) {
            if (! in_array(self::localName((string) $key), $names, true)) {
                continue;
            }

            if (is_scalar($value)) {
                return trim((string) $value);
            }

            if (is_array($value)) {
                foreach ($value as $inner) {
                    if (is_scalar($inner) && trim((string) $inner) !== '') {
                        return trim((string) $inner);
                    }
                }
            }
        }

        return '';
    }

    private static function localName(string $key): string
    {
        $position = strrpos($key, ':');

        return strtolower($position === false ? $key : substr($key, $position + 1));
    }
}
