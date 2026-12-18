<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\db;

/**
 * Class ExpressionBuilder builds objects of [[yii\db\Expression]] class.
 *
 * @author Dmitry Naumenko <d.naumenko.a@gmail.com>
 * @since 2.0.14
 */
class ExpressionBuilder implements ExpressionBuilderInterface
{
    use ExpressionBuilderTrait;

    /**
     * {@inheritdoc}
     * @param Expression|ExpressionInterface $expression the expression to be built
     */
    public function build(ExpressionInterface $expression, array &$params = [])
    {
        return $this->buildColumn($expression, $params);
    }

    /**
     * Builds an expression, optionally sharing renamed placeholders between query columns.
     * @param Expression|ExpressionInterface $expression
     * @param array $params
     * @param array|null $bindings Assigned placeholders mapped to their original names.
     * @param array $originals Placeholders renamed inside a UNION member.
     * @return string
     * @internal
     * @since 2.0.56
     */
    public function buildColumn(ExpressionInterface $expression, array &$params, ?array &$bindings = null, array $originals = [])
    {
        $sql = $expression->__toString();
        $values = $expression->params;
        if (!$values) {
            return $sql;
        }
        $renames = [];
        $newParams = [];
        foreach ($values as $key => $value) {
            $placeholder = ':' . ltrim((string) $key, ':');
            $name = $originals[$placeholder] ?? $placeholder;
            $bare = substr($name, 1);
            $existing = array_key_exists($name, $params) ? $name : $bare;
            if (!array_key_exists($existing, $params)) {
                $newParams[$key] = $value;
                continue;
            }

            $target = null;
            if ($bindings !== null) {
                if ($params[$existing] === $value) {
                    $target = $name;
                } else {
                    foreach ($bindings as $alias => $original) {
                        if ($original === $name && $params[$alias] === $value) {
                            $target = $alias;
                            break;
                        }
                    }
                }
            }
            if ($target === null) {
                $suffix = count($params);
                do {
                    $candidate = $bare . $suffix++;
                    $target = ':' . $candidate;
                } while (
                    array_key_exists($target, $params) || array_key_exists($candidate, $params)
                    || array_key_exists($target, $values) || array_key_exists($candidate, $values)
                    || array_key_exists($target, $newParams)
                );
                $newParams[$target] = $value;
                if ($bindings !== null) {
                    $bindings[$target] = $name;
                }
            }
            if ($target !== $placeholder) {
                $renames[$placeholder] = $target;
            }
        }
        $params = array_merge($params, $newParams);
        if (!$renames) {
            return $sql;
        }

        // Replace in one pass so that a renamed placeholder is never rewritten again.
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
            . '|(?<!:)(?:' . implode('|', array_map(static function ($name) {
                return preg_quote($name, '~');
            }, array_keys($renames))) . ')(?![A-Za-z0-9_])'
            . '~s';
        return preg_replace_callback($pattern, static function ($match) use ($renames) {
            return $renames[$match[0]] ?? $match[0];
        }, $sql);
    }
}
