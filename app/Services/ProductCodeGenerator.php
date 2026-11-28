<?php

namespace App\Services;

use App\Models\CompanyProfile;
use App\Models\Product;
use Illuminate\Support\Str;
use RuntimeException;

class ProductCodeGenerator
{
    private ?string $companySegment = null;

    public function generate(string $productName): string
    {
        $company = $this->companySegment ??= $this->segment(
            (string) (CompanyProfile::query()->value('name') ?: config('app.name')),
            'EMP',
        );
        $product = $this->segment($productName, 'PRO');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = sprintf('%s-%s-%06d', $company, $product, random_int(0, 999999));

            if (! Product::where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('No se pudo generar un código interno único. Intenta nuevamente.');
    }

    private function segment(string $value, string $fallback): string
    {
        $normalized = preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii($value))) ?? '';

        if ($normalized === '') {
            return $fallback;
        }

        return str_pad(substr($normalized, 0, 3), 3, 'X');
    }
}
