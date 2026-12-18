<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\db;

/**
 * Class QueryExpressionBuilder is used internally to build [[Query]] object
 * using unified [[QueryBuilder]] expression building interface.
 *
 * @author Dmytro Naumenko <d.naumenko.a@gmail.com>
 * @since 2.0.14
 */
class QueryExpressionBuilder implements ExpressionBuilderInterface
{
    use ExpressionBuilderTrait;

    /**
     * Method builds the raw SQL from the $expression that will not be additionally
     * escaped or quoted.
     *
     * @param ExpressionInterface|Query $expression the expression to be built.
     * @param array $params the binding parameters.
     * @return string the raw SQL that will not be additionally escaped or quoted.
     */
    public function build(ExpressionInterface $expression, array &$params = [])
    {
        // https://github.com/yiisoft/yii2/issues/19771
        if ($expression instanceof ActiveQuery && $expression->sql !== null) {
            $sql = new Expression($expression->sql, $expression->params ?? []);
            return '(' . $this->queryBuilder->buildExpression($sql, $params) . ')';
        }

        // Build separately only when merging the subquery's explicit bindings would overwrite an outer value.
        if ($expression instanceof Query && $params !== []) {
            foreach (array_keys($expression->params ?? []) as $key) {
                if (!is_string($key)) {
                    continue;
                }
                $name = ltrim($key, ':');
                if (array_key_exists($name, $params) || array_key_exists(':' . $name, $params)) {
                    list($sql, $bindings) = $this->queryBuilder->build($expression);
                    return '(' . $this->queryBuilder->buildExpression(new Expression($sql, $bindings), $params) . ')';
                }
            }
        }

        list($sql, $params) = $this->queryBuilder->build($expression, $params);

        return "($sql)";
    }
}
