<?php

declare(strict_types=1);

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\benchmarks\phpbench;

use Generator;
use PhpBench\Attributes\Assert;
use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\ParamProviders;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Warmup;
use yii\benchmarks\support\JsonCorpus;
use yii\helpers\Json;

/**
 * Measures the wall time of every case of the corpus: one {@see Json::encode()} call, or 200 calls for the cases that
 * encode a small map, so their times are per batch and not per call.
 *
 * Wall time varies between runs on a shared runner, so the assertions only reveal gross regressions; the Tally suite
 * is the precise comparison. The assertions compare a run with a baseline and pass when there is none.
 *
 * {@see JsonCorpus} for the cases and the output each one must return.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Warmup(1)]
final class JsonBench
{
    /**
     * @var string Name of the case that {@see prepare()} built.
     */
    private $case = '';
    /**
     * @var mixed Data that {@see prepare()} built.
     */
    private $data;

    /**
     * Encodes the data of a case.
     */
    #[ParamProviders('provideCases')]
    #[Revs(100)]
    public function benchEncode(): void
    {
        JsonCorpus::run($this->case, $this->data);
    }

    /**
     * Builds the case outside the measured region and checks that it returns its expected output.
     *
     * @param array{case: string} $params Parameter set of the subject.
     */
    public function prepare(array $params): void
    {
        JsonCorpus::verify($params['case']);

        $this->case = $params['case'];
        $this->data = JsonCorpus::data($params['case']);
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @return Generator<string, array{case: string}>
     */
    public function provideCases(): Generator
    {
        foreach (JsonCorpus::caseNames() as $name) {
            yield $name => ['case' => $name];
        }
    }
}
