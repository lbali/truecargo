<?php

declare(strict_types=1);

namespace TrueCargo\Validation\Validators;

use TrueCargo\Validation\ValidatorInterface;
use TrueCargo\ValueObjects\Package;

final class PackageValidator implements ValidatorInterface
{
    // Tipli sınıf sabitleri PHP 8.3 ister; paket ^8.2 desteklediği için tipsiz.
    private const MAX_SINGLE_WEIGHT_KG = 100.0;

    private const MAX_SINGLE_DIMENSION_CM = 200.0;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>>
     */
    public function validate(array $data): array
    {
        $packages = $data['packages'] ?? null;
        /** @var array<string, list<string>> $errors */
        $errors = [];

        if (! is_array($packages) || $packages === []) {
            return ['packages' => ['En az bir paket gereklidir.']];
        }

        foreach ($packages as $index => $package) {
            if (! $package instanceof Package) {
                $errors["packages.{$index}"][] = 'Paket Package örneği olmalıdır.';

                continue;
            }

            if ($package->weight > self::MAX_SINGLE_WEIGHT_KG) {
                $errors["packages.{$index}.weight"][] = sprintf(
                    'Paket ağırlığı %s kg sınırını aşıyor.',
                    self::MAX_SINGLE_WEIGHT_KG,
                );
            }

            foreach (['width', 'height', 'depth'] as $dimension) {
                if ($package->{$dimension} > self::MAX_SINGLE_DIMENSION_CM) {
                    $errors["packages.{$index}.{$dimension}"][] = sprintf(
                        'Paket boyutu %s cm sınırını aşıyor.',
                        self::MAX_SINGLE_DIMENSION_CM,
                    );
                }
            }
        }

        return $errors;
    }
}
