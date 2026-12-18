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
            list($sql, $params) = $this->buildRawQuery($expression, $params);
        } else {
            list($sql, $params) = $this->queryBuilder->build($expression, $params);
        }

        return "($sql)";
    }

    /**
     * Gives findBySql() parameters their own bindings even when the outer expression is built later.
     */
    private function buildRawQuery(ActiveQuery $query, array $params): array
    {
        $bindings = [];
        $index = 0;
        foreach ($query->params ?? [] as $name => $value) {
            if (is_int($name)) {
                $params[] = $value;
                continue;
            }
            do {
                $placeholder = ':qp_sub' . $index++;
            } while (array_key_exists($placeholder, $params) || array_key_exists(substr($placeholder, 1), $params));
            $bindings[':' . ltrim($name, ':')] = $placeholder;
            $params[$placeholder] = $value;
        }
        if (!$bindings) {
            return [$query->sql, $params];
        }

        // Only MySQL strings and PostgreSQL escape strings treat backslashes as escapes.
        $mysql = $this->queryBuilder instanceof mysql\QueryBuilder;
        $pgsql = $this->queryBuilder instanceof pgsql\QueryBuilder;
        $escapedString = "'(?:''|\\\\.|[^'\\\\]++)*+'";
        $pattern = '~('
            . ($this->queryBuilder instanceof oci\QueryBuilder
                ? '\b[nN]?[qQ]\'(?:\[.*?\]|\{.*?\}|\(.*?\)|<.*?>|(?<delimiter>\S[\x80-\xbf]*).*?\k<delimiter>)\'|'
                : '')
            . ($pgsql ? '\b[eE]' . $escapedString . '|' : '')
            . ($mysql ? $escapedString : "'[^']*'")
            . ($mysql ? '|"(?:""|\\\\.|[^"\\\\]++)*+"' : '|"[^"]*"')
            . '|`(?:``|[^`]++)*+`'                                      // backtick identifier
            . '|\[\[[\w. -]+\]\]'                                       // Yii column placeholder
            // PostgreSQL uses dollar quotes and treats brackets as array syntax.
            . ($pgsql
                ? '|(?<![\w$\x80-\xff])(?<dollar>\$(?:[a-zA-Z_\x80-\xff][\w\x80-\xff]*)?\$).*?\k<dollar>'
                : '|\[(?:\]\]|[^\]]++)*+\]')
            . ($mysql ? '|(?:#|--(?=[\x00-\x20\x7f]))[^\r\n]*' : '|--[^\r\n]*')
            . '|/\*.*?\*/'                                               // block comment
            . ')(*SKIP)(*F)'
            . '|(?<!:):[a-zA-Z0-9_\x80-\xff]+~s';

        $sql = preg_replace_callback($pattern, static fn ($match) => $bindings[$match[0]] ?? $match[0], $query->sql);
        if ($sql === null) {
            throw new Exception('Failed to bind raw subquery parameters. PCRE error ' . preg_last_error() . '.');
        }
        return [$sql, $params];
    }
}
