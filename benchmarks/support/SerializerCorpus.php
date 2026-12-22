<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\support;

use RuntimeException;
use Yii;
use yii\rest\Serializer;
use yii\web\Application;

use function array_fill;
use function is_array;
use function is_float;
use function round;
use function sprintf;

/**
 * Cases of {@see Serializer::serialize()} shared by the Tally and PHPBench suites, each with the output it must return.
 *
 * - `new-serializers`: a one-field array on each of 100 new serializers, the cost a request pays before any data.
 * - `rows`: 200 rows of scalar values, the shape a REST action returns from a query; every value is returned as it is.
 * - `rows-configured`: the same rows through {@see ConfiguredSerializer}, a subclass that only changes a property and
 *   inherits the method, so it must cost the same as `rows`.
 * - `rows-subclass`: the same rows through {@see FloatRoundingSerializer}, a subclass that converts scalar values, so
 *   every element still has to reach the overridden method.
 * - `empty-arrays`: 512 empty arrays, where only the dispatch of each element is left to count.
 * - `json-objects`: 512 lightweight {@see StatusResource} objects, each converted through `jsonSerialize()`.
 * - `models`: 50 models, each converted through {@see \yii\base\Arrayable::toArray()}.
 */
final class SerializerCorpus
{
    /**
     * @return list<string> Names of the cases.
     */
    public static function caseNames(): array
    {
        return [
            'empty-arrays',
            'json-objects',
            'models',
            'new-serializers',
            'rows',
            'rows-configured',
            'rows-subclass',
        ];
    }

    /**
     * Creates the application the serializer reads its request and response from; one per process.
     */
    public static function boot(): void
    {
        if (Yii::$app !== null) {
            return;
        }

        new Application(
            [
                'id' => 'benchmark',
                'basePath' => __DIR__,
                'components' => [
                    'request' => [
                        'cookieValidationKey' => 'benchmark',
                        'scriptFile' => __FILE__,
                        'scriptUrl' => '/index.php',
                    ],
                ],
            ],
        );
    }

    /**
     * @param string $case Name of the case.
     *
     * @return mixed Data the case serializes.
     */
    public static function data(string $case): mixed
    {
        return match ($case) {
            'empty-arrays' => array_fill(0, 512, []),
            'json-objects' => self::resources(),
            'models' => self::models(),
            'new-serializers' => ['id' => 1],
            default => [
                'success' => true,
                'data' => self::rows(),
            ],
        };
    }

    /**
     * @param string $case Name of the case.
     *
     * @return array<array-key, mixed> Output the case must return, built without the serializer.
     */
    public static function expected(string $case): array
    {
        return match ($case) {
            'empty-arrays' => array_fill(0, 512, []),
            'json-objects' => self::resourceRows(),
            'models' => self::modelRows(),
            'new-serializers' => ['id' => 1],
            'rows', 'rows-configured' => [
                'success' => true,
                'data' => self::rows(),
            ],
            default => [
                'success' => true,
                'data' => self::rounded(self::rows()),
            ],
        };
    }

    /**
     * Runs the measured work of a case: one call, or for `new-serializers` one call on each of 100 new serializers,
     * as a REST controller creates one for every request.
     *
     * @param string $case Name of the case.
     * @param Serializer $serializer Serializer of the case.
     * @param mixed $data Data of the case.
     *
     * @return mixed Serialized data.
     */
    public static function run(string $case, Serializer $serializer, mixed $data): mixed
    {
        if ($case !== 'new-serializers') {
            return $serializer->serialize($data);
        }

        $result = null;

        for ($i = 0; $i < 100; $i++) {
            $result = (new Serializer())->serialize($data);
        }

        return $result;
    }

    /**
     * @param string $case Name of the case.
     *
     * @return Serializer Serializer of the case.
     */
    public static function serializer(string $case): Serializer
    {
        self::boot();

        return match ($case) {
            'rows-configured' => new ConfiguredSerializer(),
            'rows-subclass' => new FloatRoundingSerializer(),
            default => new Serializer(),
        };
    }

    /**
     * Checks, outside the measured region, that the case returns its expected output.
     *
     * @param string $case Name of the case.
     *
     * @throws RuntimeException when the output differs.
     */
    public static function verify(string $case): void
    {
        if (self::run($case, self::serializer($case), self::data($case)) !== self::expected($case)) {
            throw new RuntimeException(
                sprintf(
                    "Case '%s' does not return its expected output.",
                    $case,
                ),
            );
        }
    }

    /**
     * @return list<array{id: int, reference: string, total: float}> Rows the models are built from.
     */
    private static function modelRows(): array
    {
        $rows = [];

        for ($i = 1; $i <= 50; $i++) {
            $rows[] = [
                'id' => $i,
                'reference' => sprintf('ORD-%05d', $i),
                'total' => $i + 0.125,
            ];
        }

        return $rows;
    }

    /**
     * @return list<OrderModel> One model per row of {@see modelRows()}.
     */
    private static function models(): array
    {
        $models = [];

        foreach (self::modelRows() as $row) {
            $models[] = new OrderModel($row);
        }

        return $models;
    }

    /**
     * @return list<array{id: int, active: bool}> JSON form of every resource of {@see resources()}.
     */
    private static function resourceRows(): array
    {
        $rows = [];

        for ($i = 1; $i <= 512; $i++) {
            $rows[] = [
                'id' => $i,
                'active' => $i % 2 === 0,
            ];
        }

        return $rows;
    }

    /**
     * @return list<StatusResource> 512 lightweight resources.
     */
    private static function resources(): array
    {
        $resources = [];

        for ($i = 1; $i <= 512; $i++) {
            $resources[] = new StatusResource($i);
        }

        return $resources;
    }

    /**
     * Rounds every float to two decimals, as {@see FloatRoundingSerializer} does.
     *
     * @param array<array-key, mixed> $data Data to convert.
     *
     * @return array<array-key, mixed> Converted data.
     */
    private static function rounded(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::rounded($value);
            } elseif (is_float($value)) {
                $data[$key] = round($value, 2);
            }
        }

        return $data;
    }

    /**
     * @return list<array<string, bool|float|int|string|null>> Rows of scalar values.
     */
    private static function rows(): array
    {
        $rows = [];

        for ($i = 1; $i <= 200; $i++) {
            $rows[] = [
                'id' => $i,
                'reference' => sprintf('ORD-%05d', $i),
                'status' => $i % 3 === 0 ? 'pending' : 'paid',
                'total' => $i + 0.125,
                'item_count' => $i % 7,
                'paid' => $i % 3 !== 0,
                'note' => null,
                'customer_id' => 1000 + $i,
                'customer_email' => sprintf('customer%d@example.com', $i),
                'customer_name' => sprintf('Customer %d', $i),
                'customer_city' => 'Springfield',
            ];
        }

        return $rows;
    }
}
