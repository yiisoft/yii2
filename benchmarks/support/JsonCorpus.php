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

use function array_fill;
use function json_encode;
use function sprintf;
use function str_repeat;

/**
 * Cases of {@see Json::encode()} shared by the Tally and PHPBench suites, each with the output it must return.
 *
 * - `deep-expression`: a {@see JsExpression} inside 128 arrays, so every level holds a value that was converted.
 * - `deep-object`: a {@see StatusResource} inside 128 arrays, converted through `jsonSerialize()` at the deepest level.
 * - `deep-plain`: an integer inside 256 arrays, so no level holds anything to convert.
 * - `trees`: 32 trees, each 16 levels of a node with one child list and a {@see StatusResource} as the last leaf.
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
            'deep-expression',
            'deep-object',
            'deep-plain',
            'expressions',
            'map',
            'nested',
            'objects',
            'rows',
            'trees',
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
            'deep-expression' => self::nested(new JsExpression('run()'), 128),
            'deep-object' => self::nested(new StatusResource(2), 128),
            'deep-plain' => self::nested(123, 256),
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
            'trees' => array_fill(0, 32, self::tree(new StatusResource(2))),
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
            'deep-expression' => str_repeat('{"a":', 128) . 'run()' . str_repeat('}', 128),
            'deep-object' => str_repeat('{"a":', 128) . '{"id":2,"active":true}' . str_repeat('}', 128),
            'deep-plain' => str_repeat('{"a":', 256) . '123' . str_repeat('}', 256),
            'expressions' => '{"id":"grid","onChange":function (event) { refresh(event); },"pageSize":20}',
            'map' => '{"message":"Hello","status":"ok","time":1767225600}',
            'objects' => (string) json_encode(self::resourceRows()),
            'trees' => (string) json_encode(array_fill(0, 32, self::tree(['id' => 2, 'active' => true]))),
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
     * @param mixed $value Value to wrap.
     * @param int $depth Number of arrays around the value.
     *
     * @return mixed Value inside `$depth` arrays, each under the key `a`.
     */
    private static function nested(mixed $value, int $depth): mixed
    {
        for ($i = 0; $i < $depth; $i++) {
            $value = ['a' => $value];
        }

        return $value;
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

    /**
     * @param mixed $leaf Value the deepest child list holds.
     *
     * @return array{title: string, index: int, children: list<mixed>} Node with 16 levels of one child each.
     */
    private static function tree(mixed $leaf): array
    {
        for ($i = 0; $i < 16; $i++) {
            $leaf = [
                'title' => 'a',
                'index' => $i,
                'children' => [$leaf],
            ];
        }

        return $leaf;
    }
}
