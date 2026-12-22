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
use yii\benchmarks\support\SerializerCorpus;
use yii\rest\Serializer;

/**
 * Measures the wall time of {@see Serializer::serialize()} for every case of the corpus.
 *
 * Wall time varies between runs on a shared runner, so the assertions only reveal gross regressions; the Tally suite
 * is the precise comparison. The assertions compare a run with a baseline and pass when there is none.
 *
 * {@see SerializerCorpus} for the cases and the output each one must return.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Warmup(1)]
final class SerializerBench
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
     * @var Serializer|null Serializer that {@see prepare()} built.
     */
    private $serializer;

    /**
     * Serializes the data of a case.
     */
    #[ParamProviders('provideCases')]
    #[Revs(100)]
    public function benchSerialize(): void
    {
        SerializerCorpus::run($this->case, $this->serializer, $this->data);
    }

    /**
     * Builds the case outside the measured region and checks that it returns its expected output.
     *
     * @param array{case: string} $params Parameter set of the subject.
     */
    public function prepare(array $params): void
    {
        SerializerCorpus::verify($params['case']);

        $this->case = $params['case'];
        $this->serializer = SerializerCorpus::serializer($params['case']);
        $this->data = SerializerCorpus::data($params['case']);
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @return Generator<string, array{case: string}>
     */
    public function provideCases(): Generator
    {
        foreach (SerializerCorpus::caseNames() as $name) {
            yield $name => ['case' => $name];
        }
    }
}
