<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\support;

use RuntimeException;
use yii\helpers\Json;
use yii\web\JsExpression;

use function json_encode;
use function sprintf;
use function str_repeat;

/**
 * Cases of {@see Json::encode()} shared by the Tally and PHPBench suites, each with the output it must return.
 *
 * - `expressions`: 200 encodings of a small map that holds a {@see JsExpression}, as a widget encodes its options.
 * - `map`: 200 encodings of a small map of scalar values, the cost a short JSON response pays.
 * - `nested`: 50 groups, each with a list of rows, so arrays three levels deep are left as they are.
 * - `objects`: 200 {@see StatusResource} objects, each converted through `jsonSerialize()`.
 * - `rows`: 200 rows of scalar values, the shape a REST action returns from a query; nothing has to be converted.
 */
final class JsonCorpus
{
    /**
     * @return list<string> Names of the cases.
     */
    public static function caseNames(): array
    {
        return [
            'expressions',
            'map',
            'nested',
            'objects',
            'rows',
        ];
    }

    /**
     * @param string $case Name of the case.
     *
     * @return mixed Data the case encodes.
     */
    public static function data(string $case): mixed
    {
        return match ($case) {
            'expressions' => [
                'id' => 'grid',
                'onChange' => new JsExpression('function (event) { refresh(event); }'),
                'pageSize' => 20,
            ],
            'map' => [
                'message' => 'Hello',
                'status' => 'ok',
                'time' => 1767225600,
            ],
            'nested' => self::groups(),
            'objects' => self::resources(),
            default => [
                'success' => true,
                'data' => self::rows(200),
            ],
        };
    }

    /**
     * @param string $case Name of the case.
     *
     * @return string JSON the case must return, built without the helper.
     */
    public static function expected(string $case): string
    {
        return match ($case) {
            'expressions' => '{"id":"grid","onChange":function (event) { refresh(event); },"pageSize":20}',
            'map' => '{"message":"Hello","status":"ok","time":1767225600}',
            'objects' => (string) json_encode(self::resourceRows()),
            default => (string) json_encode(self::data($case), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        };
    }

    /**
     * Runs the measured work of a case: one call, or 200 calls for the cases that encode a small map.
     *
     * @param string $case Name of the case.
     * @param mixed $data Data of the case.
     *
     * @return string Encoded data.
     */
    public static function run(string $case, mixed $data): string
    {
        if ($case !== 'expressions' && $case !== 'map') {
            return Json::encode($data);
        }

        $result = '';

        for ($i = 0; $i < 200; $i++) {
            $result = Json::encode($data);
        }

        return $result;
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
        if (self::run($case, self::data($case)) !== self::expected($case)) {
            throw new RuntimeException(
                sprintf(
                    "Case '%s' does not return its expected output.",
                    $case,
                ),
            );
        }
    }

    /**
     * @return list<array{id: int, name: string, rows: list<array<string, mixed>>}> 50 groups of four rows each.
     */
    private static function groups(): array
    {
        $groups = [];

        for ($i = 1; $i <= 50; $i++) {
            $groups[] = [
                'id' => $i,
                'name' => sprintf('Group %d', $i),
                'rows' => self::rows(4),
            ];
        }

        return $groups;
    }

    /**
     * @return list<array{id: int, active: bool}> JSON form of every resource of {@see resources()}.
     */
    private static function resourceRows(): array
    {
        $rows = [];

        for ($i = 1; $i <= 200; $i++) {
            $rows[] = [
                'id' => $i,
                'active' => $i % 2 === 0,
            ];
        }

        return $rows;
    }

    /**
     * @return list<StatusResource> 200 lightweight resources.
     */
    private static function resources(): array
    {
        $resources = [];

        for ($i = 1; $i <= 200; $i++) {
            $resources[] = new StatusResource($i);
        }

        return $resources;
    }

    /**
     * @param int $count Number of rows.
     *
     * @return list<array<string, mixed>> Rows of scalar values, as a query returns them.
     */
    private static function rows(int $count): array
    {
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'id' => $i,
                'reference' => sprintf('ORD-%05d', $i),
                'customer' => sprintf('Customer %d', $i),
                'email' => sprintf('customer%d@example.com', $i),
                'total' => $i + 0.125,
                'paid' => $i % 2 === 0,
                'note' => $i % 5 === 0 ? null : str_repeat('x', 12),
            ];
        }

        return $rows;
    }
}
