<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/** Traduit les notations courtes et les règles de validation en propriétés OpenAPI. */
final class Types
{
    /**
     * « int », « string », « bool », « money », « datetime », « object », une énumération PHP
     * ou un schéma. « [] » : liste. « ? » final : peut être null.
     */
    public static function property(string $name, string $type): OA\Property
    {
        $nullable = str_ends_with($type, '?');
        $type     = rtrim($type, '?');

        if (str_ends_with($type, '[]')) {
            return new OA\Property(property: $name, type: 'array', items: new OA\Items(...self::describe(substr($type, 0, -2))), nullable: $nullable ?: null);
        }

        $description = self::describe($type);

        // OpenAPI 3.0 ignore les mots-clés placés à côté de $ref.
        if ($nullable && isset($description['ref'])) {
            return new OA\Property(property: $name, nullable: true, allOf: [new OA\Schema(ref: $description['ref'])]);
        }

        return new OA\Property(...['property' => $name, 'nullable' => $nullable ?: null] + $description);
    }

    /** @return array<string, mixed> */
    private static function describe(string $type): array
    {
        return match (true) {
            $type === 'int'      => ['type' => 'integer'],
            $type === 'bool'     => ['type' => 'boolean'],
            $type === 'string'   => ['type' => 'string'],
            $type === 'object'   => ['type' => 'object'],
            $type === 'money'    => ['type' => 'string', 'example' => '480.00'],
            $type === 'datetime' => ['type' => 'string', 'description' => 'UTC', 'example' => '2026-12-28 14:30:00'],
            enum_exists($type)   => ['type' => 'string', 'enum' => array_column($type::cases(), 'value')],
            default              => ['ref' => '#/components/schemas/' . $type],
        };
    }

    /**
     * @param array<string, array{label?: string, rules: string}> $rules
     *
     * @return array{list<OA\Property>, list<string>} Propriétés, champs obligatoires
     */
    public static function fromRules(array $rules): array
    {
        $properties = $required = [];

        foreach ($rules as $name => $rule) {
            // Les expressions régulières peuvent contenir « | » : elles sont toujours en fin de règle.
            $parts = explode('|', $rule['rules']);

            if (in_array('required', $parts, true)) {
                $required[] = $name;
            }

            $properties[] = new OA\Property(...['property' => $name, 'description' => $rule['label'] ?? null] + self::ruleType($parts));
        }

        return [$properties, $required];
    }

    /**
     * @param list<string> $parts
     *
     * @return array<string, mixed>
     */
    private static function ruleType(array $parts): array
    {
        $nullable = in_array('permit_empty', $parts, true) ? ['nullable' => true] : [];

        foreach ($parts as $part) {
            [$rule, $argument] = explode('[', rtrim($part, ']'), 2) + [1 => ''];

            $type = match ($rule) {
                'in_list'                                    => ['type' => 'string', 'enum' => explode(',', $argument)],
                'integer', 'is_natural', 'is_natural_no_zero' => ['type' => 'integer'],
                'money', 'positive_money', 'positive_decimal' => ['type' => 'string', 'example' => '480.00'],
                'boolean'                                    => ['type' => 'boolean'],
                'iso_date'                                   => ['type' => 'string', 'example' => '2027-01-15'],
                'code_list'                                  => ['type' => 'array', 'items' => new OA\Items(type: 'string')],
                'text_map'                                   => ['type' => 'object', 'additionalProperties' => new OA\AdditionalProperties(type: 'string')],
                default                                      => null,
            };

            if ($type !== null) {
                return $type + $nullable;
            }
        }

        foreach ($parts as $part) {
            if (preg_match('/^max_length\[(\d+)]$/', $part, $match) === 1) {
                return ['type' => 'string', 'maxLength' => (int) $match[1]] + $nullable;
            }
        }

        return ['type' => 'string'] + $nullable;
    }
}
