<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\tally;

use Tally\Attribute\Before;
use Tally\Attribute\DataProvider;
use Tally\Attribute\Warmup;
use yii\benchmarks\support\JsonCorpus;
use yii\helpers\Json;

/**
 * Counts the instructions, cycles and memory of every case of the corpus: one {@see Json::encode()} call, or 200 calls
 * for the cases that encode a small map, so their counts are per batch and not per call.
 *
 * No expected numbers are committed: counts taken on one machine do not transfer to another. CI counts the base commit
 * and the head commit on the same runner and fails when a case regresses.
 *
 * {@see JsonCorpus} for the cases and the output each one must return.
 */
#[Warmup(1)]
final class JsonBench
{
    /**
     * @var mixed Data that {@see prepare()} built.
     */
    private $data;

    /**
     * Encodes the data of a case.
     *
     * @param string $case Name of the case that {@see prepare()} built.
     *
     * @return string Encoded data.
     */
    #[DataProvider('cases')]
    public function benchEncode(string $case): string
    {
        return JsonCorpus::run($case, $this->data);
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @return iterable<string, array{string}>
     */
    public static function cases(): iterable
    {
        foreach (JsonCorpus::caseNames() as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Builds the case outside the counted region and checks that it returns its expected output.
     *
     * @param string $case Name of the case to build.
     */
    #[Before]
    public function prepare(string $case): void
    {
        JsonCorpus::verify($case);

        $this->data = JsonCorpus::data($case);
    }
}
