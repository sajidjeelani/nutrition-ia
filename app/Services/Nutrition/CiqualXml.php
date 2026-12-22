<?php

namespace App\Services\Nutrition;

use Generator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SimpleXMLElement;
use XMLReader;

final class CiqualXml
{
    public const SCALE = 9;

    public static function normalize(string $name): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($name, 'fr'))));
    }

    public function rows(string $file): Generator
    {
        $previousMode = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $xml = new XMLReader;
        try {
            if (! $xml->open($file, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new InvalidArgumentException('Unable to open an XML file.');
            }
            $count = 0;
            while ($xml->read()) {
                if ($xml->nodeType === XMLReader::DOC_TYPE) {
                    throw new InvalidArgumentException('XML document type declarations are not accepted.');
                }
                if ($xml->nodeType !== XMLReader::ELEMENT || $xml->depth !== 1) {
                    continue;
                }
                $node = simplexml_load_string($xml->readOuterXml(), SimpleXMLElement::class, LIBXML_NONET);
                if ($node === false) {
                    throw new InvalidArgumentException('Malformed or empty CIQUAL XML.');
                }
                $row = [];
                foreach ($node->children() as $name => $value) {
                    $key = strtolower($name);
                    if (array_key_exists($key, $row) || $value->count() !== 0) {
                        throw new InvalidArgumentException('Invalid XML row structure.');
                    }
                    $row[$key] = trim((string) $value);
                }
                $count++;
                yield $count => $row;
            }
            if (! $count || libxml_get_last_error() !== false) {
                throw new InvalidArgumentException('Malformed or empty CIQUAL XML.');
            }
        } finally {
            $xml->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previousMode);
        }
    }

    public function field(array $row, string $key, int $limit, bool $required = false): ?string
    {
        $value = $row[$key] ?? '';
        if (($required && $value === '') || mb_strlen($value) > $limit) {
            throw new InvalidArgumentException("Missing or oversized XML field: $key.");
        }

        return $value === '' ? null : $value;
    }

    public function code(array $row, string $key, bool $required = true): ?string
    {
        $value = $this->field($row, $key, 16, $required);
        if ($value !== null && ! preg_match('/\A[0-9]+\z/', $value)) {
            throw new InvalidArgumentException("Invalid source code: $key.");
        }

        return $value;
    }

    public function composition(array $row): array
    {
        if (! array_key_exists('teneur', $row)) {
            throw new InvalidArgumentException('Composition row lacks a teneur field.');
        }
        $raw = $this->field($row, 'teneur', 48);
        $status = match (mb_strtolower($raw ?? '')) {
            '', '-' => 'missing',
            'trace', 'traces' => 'trace',
            default => str_starts_with($raw, '<') ? 'less_than' : 'quantified',
        };
        $sourceCode = ($row['source_code'] ?? null) === '-' ? null : $this->code($row, 'source_code', false);

        return [
            'status' => $status,
            'amount_scaled' => $status === 'quantified' ? $this->scale($raw) : null,
            'upper_bound_scaled' => $status === 'less_than' ? $this->scale(trim(substr($raw, 1))) : null,
            'raw_value' => $raw,
            'raw_min' => $this->field($row, 'min', 48),
            'raw_max' => $this->field($row, 'max', 48),
            'source_confidence' => $this->field($row, 'code_confiance', 16),
            'source_code' => $sourceCode,
        ];
    }

    private function scale(string $value): int
    {
        if (! preg_match('/\A([0-9]{1,9})(?:[.,]([0-9]{1,9}))?\z/', $value, $parts)) {
            throw new InvalidArgumentException('Invalid composition number or unsupported precision.');
        }

        return (int) ($parts[1].str_pad($parts[2] ?? '', self::SCALE, '0'));
    }

    public function constituent(array $row, int $basis): array
    {
        $fr = $this->field($row, 'const_nom_fr', 255, true);
        $en = $this->field($row, 'const_nom_eng', 255);
        $unit = $this->unit($fr, $basis);
        // The 2025 English RAE label has a denominator typo. The French label and release basis agree.
        if ($basis === 100 && $unit === 'µg' && ($row['const_code'] ?? null) === '51104'
            && $en === 'Vitamin A activity, retinol equivalent (µg/100mg)') {
            $en = 'Vitamin A activity, retinol equivalent (µg/100 g)';
        }
        if ($en !== null && $this->unit($en, $basis) !== $unit) {
            throw new InvalidArgumentException('Inconsistent constituent units across languages.');
        }
        $keyLabel = self::normalize(preg_replace('/\s*\([^()]+\)\s*$/u', '', $fr));

        return [
            'name_fr' => $fr,
            'name_en' => $en,
            'unit' => $unit,
            'infoods_code' => $this->field($row, 'code_infoods', 64),
            // This selection affects display only. All official constituent codes remain distinct.
            'key_nutrient' => (bool) preg_match('/\A(?:energie\b|proteines\b|glucides\z|sucres\z|lipides\z|ag satures\z|acides gras satures\z|fibres\b|sel\b|sodium\b)/', $keyLabel),
        ];
    }

    private function unit(string $label, int $basis): string
    {
        if (! preg_match('/\((kJ|kcal|g|mg|[µμu]g)(?:\s*\/\s*([0-9]+)\s*g)?\)\s*$/ui', $label, $match)
            || (isset($match[2]) && (int) $match[2] !== $basis)) {
            throw new InvalidArgumentException('Unrecognized constituent unit or reference basis.');
        }

        return match (mb_strtolower($match[1])) {
            'kj' => 'kJ',
            'μg', 'µg', 'ug' => 'µg',
            default => strtolower($match[1]),
        };
    }
}
