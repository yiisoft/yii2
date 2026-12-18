<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\db;

/**
 * Tracks placeholders renamed while building a statement, including its UNION members.
 *
 * @internal
 * @since 2.0.56
 */
final class ExpressionParameters
{
    /** @var QueryBuilder */
    private $queryBuilder;
    /** @var array<string, string> Assigned placeholders mapped to their original names. */
    public $aliases = [];
    /** @var string|null The clause currently being built. */
    public $clause;
    /** @var bool Whether ORDER BY must reference a column of a SQLite compound query. */
    public $compound = false;
    /** @var array Rendered columns, their placeholders in SQL order and their bound values. */
    private $columns = [];

    public function __construct(QueryBuilder $queryBuilder, ?self $outer = null)
    {
        $this->queryBuilder = $queryBuilder;
        if ($outer !== null && $outer->clause === 'UNION' && $queryBuilder instanceof sqlite\QueryBuilder) {
            $this->compound = true;
            $this->columns = &$outer->columns;
        }
    }

    /**
     * Match a rendered expression, including operands bound by other expression builders.
     * Only change the placeholders, preserving the caller's SQL and ordering modifiers.
     */
    public function column(string $sql, array &$params): string
    {
        if (!$this->clause || strpos($sql, ':') === false) {
            return $sql;
        }
        $names = $values = [];
        $key = $this->scan($sql, static function ($token) use (&$names, &$values, $params) {
            if ($token[0] === ':') {
                $names[] = $token;
                $values[] = $params[$token] ?? $params[substr($token, 1)] ?? null;
                return "\0";
            }
            // Ignore comments but preserve case and spaces inside quoted SQL.
            return strncmp($token, '/*', 2) === 0 || strncmp($token, '--', 2) === 0 ? '' : "'" . bin2hex($token) . "'";
        });
        if (!$names) {
            return $sql;
        }
        $key = preg_replace("/\s+AS\s+(?:\w+|'[0-9a-f]+')\s*$/i", '', $key);
        $key = preg_replace('/\s+/', '', strtolower($key));
        // Ignore redundant parentheses around a single identifier or parameter.
        do {
            $key = preg_replace('/(?<![\w$])\(([\w.\x00]+)\)/', '$1', $key, -1, $count);
        } while ($count);

        if ($this->clause !== 'SELECT') {
            $resolved = $this->resolve($key, $names, $values, $params);
            if ($resolved !== $names) {
                foreach (array_diff($names, $resolved) as $name) {
                    $this->aliases[$name] = $this->aliases[$name] ?? $name;
                }
                $i = 0;
                $sql = $this->scan($sql, static function ($token) use ($resolved, &$i) {
                    return $token[0] === ':' ? $resolved[$i++] : $token;
                });
                $names = $resolved;
            }
        }
        if ($this->clause === 'SELECT' || $this->clause === 'GROUP BY') {
            if ($this->queryBuilder instanceof sqlite\QueryBuilder) {
                foreach ($names as $i => $name) {
                    $names[$i] = $this->aliases[$name] ?? $name;
                }
            }
            $this->columns[] = [$key, $names, $values];
        }
        return $sql;
    }

    private function resolve(string $sql, array $names, array $values, array &$params): array
    {
        $ranks = [];
        foreach ($this->columns as [$column, $originals, $bindings]) {
            $start = 0;
            while (($pos = strpos($sql, $column, $start)) !== false) {
                $start = $pos + strlen($column);
                $index = substr_count(substr($sql, 0, $pos), "\0");
                $exact = true;
                foreach ($bindings as $i => $value) {
                    if (!$this->sameValue($values[$index + $i], $value, true)) {
                        continue 2;
                    }
                    $exact = $exact && $this->sameValue($values[$index + $i], $value);
                }
                // Prefer a complete column over a subexpression, then an exact PDO type match.
                $rank = [strlen($column), $exact];
                if (isset($ranks[$index]) && $ranks[$index] >= $rank) {
                    continue;
                }
                foreach ($originals as $i => $original) {
                    $ranks[$index + $i] = $rank;
                    $names[$index + $i] = $this->compound
                        ? $this->bind($original, [$original => $bindings[$i]], $params, [])
                        : $original;
                }
            }
        }
        return $names;
    }

    /**
     * @param array|null $member Original placeholder names when importing another query's bindings.
     */
    public function bind(string $sql, array $values, array &$params, ?array $member = null): string
    {
        $renames = $aliases = $newParams = $next = [];
        // PostgreSQL may infer a parameter's type from its use in SELECT. SQLite
        // needs the same placeholder across members of a compound query.
        $reuse = ($this->queryBuilder instanceof pgsql\QueryBuilder && ($this->clause === 'SELECT' || $this->columns))
            || ($this->queryBuilder instanceof sqlite\QueryBuilder && ($this->clause === 'SELECT' || $member !== null));
        foreach ($values as $key => $value) {
            $placeholder = ':' . ltrim((string) $key, ':');
            $name = $member[$placeholder] ?? $placeholder;
            $bare = substr($name, 1);
            $existing = array_key_exists($name, $params) ? $name : $bare;
            if ($name === $placeholder && !array_key_exists($existing, $params)) {
                $newParams[$key] = $value;
                continue;
            }

            $target = $reuse ? $this->findBinding($name, $existing, $value, $params) : null;
            if ($target === null) {
                // A SQLite placeholder can end in a parenthesized suffix.
                $prefix = strpos($bare, '(') === false ? $bare : 'qp';
                $suffix = $next[$prefix] ?? count($params);
                do {
                    $candidate = $prefix . $suffix++;
                    $target = ':' . $candidate;
                } while (
                    array_key_exists($target, $params) || array_key_exists($candidate, $params)
                    || array_key_exists($target, $values) || array_key_exists($candidate, $values)
                    || array_key_exists($target, $newParams)
                );
                $next[$prefix] = $suffix;
                $newParams[$target] = $value;
                $aliases[$target] = $name;
            }
            if ($target !== $placeholder) {
                $renames[$placeholder] = $target;
            }
        }
        if ($renames) {
            $sql = $this->scan($sql, static function ($token) use ($renames) {
                return $renames[$token] ?? $token;
            });
        }
        if ($newParams) {
            $params = array_merge($params, $newParams);
            $this->aliases += $aliases;
        }
        return $sql;
    }

    private function findBinding(string $name, string $key, $value, array $params): ?string
    {
        if (array_key_exists($key, $params) && $this->sameValue($params[$key], $value)) {
            return $name;
        }
        foreach ($this->aliases as $alias => $original) {
            if ($original === $name && array_key_exists($alias, $params) && $this->sameValue($params[$alias], $value)) {
                return $alias;
            }
        }
        return null;
    }

    /**
     * A replaced binding can still be used elsewhere in the statement. Only discard it
     * once the statement is complete, leaving placeholders owned by the caller alone.
     */
    public function removeUnused(string $sql, array &$params, array $inherited): void
    {
        if (!$this->aliases) {
            return;
        }
        $unused = $this->aliases + array_flip($this->aliases);
        $this->scan($sql, static function ($token) use (&$unused) {
            unset($unused[$token]);
            return $token;
        });
        foreach ($unused as $name => $value) {
            $bare = substr($name, 1);
            if (!array_key_exists($name, $inherited) && !array_key_exists($bare, $inherited)) {
                unset($params[$name], $params[$bare]);
            }
        }
    }

    private function sameValue($a, $b, bool $reference = false): bool
    {
        return $a === $b || $this->binding($a, $reference) === $this->binding($b, $reference);
    }

    private function binding($value, bool $reference): array
    {
        list($value, $type) = Command::prepareBinding($value, $this->queryBuilder->db->getSchema());

        // Allow a numeric parameter to refer to the same selected column when
        // it is supplied as text. Independent bindings retain their PDO types.
        if ($reference
            && ($type === \PDO::PARAM_INT || $type === \PDO::PARAM_STR)
            && (is_int($value) || is_float($value) || is_string($value))) {
            return [(string) $value, \PDO::PARAM_STR];
        }
        return [$value, $type];
    }

    private function scan(string $sql, callable $callback): string
    {
        // Replace in one pass so that a renamed placeholder is never rewritten again.
        $sqlite = $this->queryBuilder instanceof sqlite\QueryBuilder;
        $pgsql = $this->queryBuilder instanceof pgsql\QueryBuilder;
        // libpq quotes a backslash twice when standard_conforming_strings is off.
        $db = $this->queryBuilder->db;
        $standard = $pgsql && (strpos($sql, "\\'") === false || !$db->getIsActive() || $db->pdo->quote('\\') === "'\\'");
        $pattern = '~('
            . ($pgsql ? "(?<![A-Za-z0-9_])[Ee]'(?:''|\\\\.|[^'\\\\])*+'|" : '')
            . ($sqlite || $standard ? "'(?:''|[^'])*+'" : "'(?:''|\\\\.|[^'\\\\])*+'")
            . ($sqlite || $pgsql ? '|"(?:""|[^"])*+"' : '|"(?:""|\\\\.|[^"\\\\])*+"')
            . '|`(?:``|[^`])*`'                                          // backtick identifier
            . '|\[\[[\w. -]+\]\]'                                       // Yii column placeholder
            // PostgreSQL brackets delimit array constructors and subscripts, not identifiers.
            . ($pgsql ? '' : '|\[(?:\]\]|[^\]])*\]')
            . '|(?<![A-Za-z0-9_$\x80-\xff])(?<dollar>\$(?:[A-Za-z_][A-Za-z0-9_]*)?\$).*?\k<dollar>' // PostgreSQL dollar-quoted string
            . ($this->queryBuilder instanceof mysql\QueryBuilder ? '|(?:#|--(?=\s|$))[^\r\n]*' : '|--[^\r\n]*')
            // PostgreSQL allows nested block comments.
            . ($pgsql
                ? '|(?<comment>/\*(?:[^*/]++|/(?!\*)|\*(?!/)|(?&comment))*+\*/)'
                : '|/\*.*?\*/')
            . ')'
            . ($sqlite ? '|(?<!:):[A-Za-z0-9_$\x80-\xff]+(?:::[A-Za-z0-9_$\x80-\xff]+)*(?:\([^)\s]*\))?' : '|(?<!:):[A-Za-z0-9_]+')
            . '~s';
        $result = preg_replace_callback($pattern, static function ($match) use ($callback) {
            return $callback($match[0]);
        }, $sql);
        if ($result === null) {
            throw new Exception('Unable to rename SQL parameters (PCRE error ' . preg_last_error() . ').');
        }

        return $result;
    }
}
