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
 * - `trees`: 32 trees, each 16 levels of a node with one child list and a {@see StatusResource} as the last leaf.
 * - `expressions`: 200 encodings of a small map that holds a {@see JsExpression}, as a widget encodes its options.
 * - `map`: 200 encodings of a small map of scalar values, the cost a short JSON response pays.
 * - `objects`: 200 {@see StatusResource} objects, each converted through `jsonSerialize()`.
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
            'expressions',
            'map',
            'objects',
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
            'objects' => self::resources(),
            default => array_fill(0, 32, self::tree(new StatusResource(2))),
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
            'expressions' => '{"id":"grid","onChange":function (event) { refresh(event); },"pageSize":20}',
            'map' => '{"message":"Hello","status":"ok","time":1767225600}',
            'objects' => (string) json_encode(self::resourceRows()),
            default => (string) json_encode(array_fill(0, 32, self::tree(['id' => 2, 'active' => true]))),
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
