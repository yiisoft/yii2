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
use yii\benchmarks\support\SerializerCorpus;
use yii\rest\Serializer;

/**
 * Counts the instructions, cycles and memory of one {@see Serializer::serialize()} call for every case of the corpus.
 *
 * No expected numbers are committed: counts taken on one machine do not transfer to another. CI counts the base commit
 * and the head commit on the same runner and fails when a case regresses.
 *
 * {@see SerializerCorpus} for the cases and the output each one must return.
 */
#[Warmup(1)]
final class SerializerBench
{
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
     *
     * @param string $case Name of the case that {@see prepare()} built.
     *
     * @return mixed Serialized data.
     */
    #[DataProvider('cases')]
    public function benchSerialize(string $case)
    {
        return SerializerCorpus::run($case, $this->serializer, $this->data);
    }

    /**
     * Provides every case of the corpus, keyed by name.
     *
     * @return iterable<string, array{string}>
     */
    public static function cases(): iterable
    {
        foreach (SerializerCorpus::caseNames() as $name) {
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
        SerializerCorpus::verify($case);

        $this->serializer = SerializerCorpus::serializer($case);
        $this->data = SerializerCorpus::data($case);
    }
}
