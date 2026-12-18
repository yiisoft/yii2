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
            return '(' . $this->buildRawQuery($expression, $params) . ')';
        }

        list($sql, $params) = $this->queryBuilder->build($expression, $params);

        return "($sql)";
    }

    /**
     * Keeps findBySql() parameters local to the subquery when the outer query uses the same names.
     */
    private function buildRawQuery(ActiveQuery $query, array &$params): string
    {
        $sql = $query->sql;
        $inner = $query->params ?? [];
        foreach ($inner as $key => $value) {
            $name = ltrim((string) $key, ':');
            if (!array_key_exists($name, $params) && !array_key_exists(':' . $name, $params)) {
                continue;
            }
            $suffix = count($params);
            do {
                $candidate = $name . $suffix++;
                $placeholder = ':' . $candidate;
            } while (
                array_key_exists($placeholder, $params) || array_key_exists($candidate, $params)
                || array_key_exists($placeholder, $inner) || array_key_exists($candidate, $inner)
            );
            $inner[$placeholder] = $value;
            unset($inner[$key]);

            // SQLite only escapes quotes by doubling them. A backslash is a literal character.
            $sqlite = $this->queryBuilder instanceof sqlite\QueryBuilder;
            $pattern = '~'
                . ($sqlite ? "('(?:''|[^'])*'" : "('(?:''|\\\\'|[^'])*'")
                . ($sqlite ? '|"(?:""|[^"])*"' : '|"(?:""|\\\\"|[^"])*"')
                . '|`(?:``|[^`])*`'                                          // backtick identifier
                . '|\[\[[\w. -]+\]\]'                                       // Yii column placeholder
                // PostgreSQL brackets delimit array constructors and subscripts, not identifiers.
                . ($this->queryBuilder instanceof pgsql\QueryBuilder ? '' : '|\[(?:\]\]|[^\]])*\]')
                . '|(?<dollar>\$(?:[A-Za-z_][A-Za-z0-9_]*)?\$).*?\k<dollar>' // PostgreSQL dollar-quoted string
                . '|--[^\r\n]*'                                              // line comment
                . '|/\*.*?\*/'                                               // block comment
                . ')(*SKIP)(*F)'
                . '|(?<!:)' . preg_quote(':' . $name, '~') . '(?![A-Za-z0-9_])'
                . '~s';
            $sql = preg_replace($pattern, $placeholder, $sql);
        }
        $params = array_merge($params, $inner);
        return $sql;
    }
}
