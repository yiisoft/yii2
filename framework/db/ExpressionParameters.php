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
    /** @var array<string, string> PostgreSQL placeholders that must denote the same parameter. */
    public $replacements = [];
    /** @var array<string, bool> Anonymous operands allocated by QueryBuilder::bindParam(). */
    public $generated = [];
    /** @var string|null The clause currently being built. */
    public $clause;
    /** @var bool Whether ORDER BY must reference a column of a SQLite compound query. */
    public $compound = false;
    /** @var array Rendered SELECT and GROUP BY expressions with their bindings in SQL order. */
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
        $record = $this->clause === 'SELECT' || $this->clause === 'GROUP BY';
        if (!$this->clause || (!$record && !$this->columns) || strpos($sql, ':') === false) {
            return $sql;
        }
        $names = $values = [];
        $key = $this->scan($this->queryBuilder->db->quoteSql($sql), function ($token) use (&$names, &$values, $params) {
            if ($token[0] === ':') {
                $original = $this->aliases[$token] ?? $token;
                $names[] = $this->clause === 'SELECT' && $this->queryBuilder instanceof sqlite\QueryBuilder ? $original : $token;
                $values[] = $params[$token] ?? $params[substr($token, 1)] ?? null;
                // Generated operands have no user-supplied name.
                $name = isset($this->generated[$token]) ? '' : $original;
                return "\0" . bin2hex($name) . ':';
            }
            if (preg_match('/^["`\[]([a-z_][\w$]*)["`\]]$/D', $token, $matches)) {
                return $matches[1];
            }
            // Ignore comments but preserve case and spaces inside quoted SQL.
            return strncmp($token, '/*', 2) === 0 || strncmp($token, '--', 2) === 0 ? ' ' : "'" . bin2hex($token) . "'";
        });
        if (!$names) {
            return $sql;
        }
        if ($record) {
            if ($this->clause === 'SELECT') {
                $key = preg_replace('/^SELECT\s+(?:DISTINCT\s+)?/i', '', $key);
                $key = preg_replace('~^ON\s*(\((?:[^()]++|(?1))*+\))\s*~i', '$1,', $key);
            }
            // Commas in function arguments belong to a single column.
            $offset = 0;
            foreach (preg_split('~([[(](?:[^()[\]]++|(?1))*+[])])(*SKIP)(*F)|,~', $key) as $part) {
                $size = substr_count($part, "\0");
                if (!$size) {
                    continue;
                }
                $part = preg_replace("/(?:\\s+AS|(?<=[:)]))\\s+(?:\\w+|'[0-9a-f]+')\\s*$/i", '', $part);
                $part = $this->normalize($part);
                while ($part[0] === '(' && substr($part, -1) === ')') {
                    $part = substr($part, 1, -1);
                }
                $this->columns[] = [$part, array_slice($names, $offset, $size), array_slice($values, $offset, $size), $this->clause];
                $offset += $size;
            }
            return $sql;
        }

        $resolved = $this->resolve($this->normalize($key), $values, $params);
        if (!$this->compound) {
            // A group key can appear inside several projections (e.g. ABS(id + :n)).
            // Link their bindings before rewriting the finished PostgreSQL statement.
            foreach ($resolved as $i => $name) {
                $from = $this->canonical($names[$i]);
                $to = $this->canonical($name);
                if ($from !== $to) {
                    $this->replacements[max($from, $to)] = min($from, $to);
                }
            }
            return $sql;
        }
        // Only the compound ORDER BY may use a different arm's bindings.
        $this->aliases += array_combine($names, $names);
        $i = 0;
        return $this->scan($sql, static function ($token) use ($resolved, &$i) {
            return $token[0] === ':' ? ($resolved[$i++] ?? $token) : $token;
        });
    }

    private function normalize(string $key): string
    {
        if ($this->queryBuilder instanceof pgsql\QueryBuilder) {
            $key = preg_replace('/\bcast\s*\([\s(]*(\x00[0-9a-f]+:)[\s)]+as\s+\w+\s*\)/i', '$1', $key);
        }
        // Delimit identifiers before removing whitespace so "id" never matches "valid".
        $key = preg_replace('/[\w$\x80-\xff]+/', '[$0]', strtolower($key));
        $key = preg_replace('/\s+/', '', $key);
        do {
            $key = preg_replace('/\(([\w$.\[\]:\x00\x80-\xff]+)\)/', '$1', $key, -1, $count);
        } while ($count);

        return $key;
    }

    private function resolve(string $key, array $values, array &$params): array
    {
        $ranks = $resolved = [];
        foreach ($this->columns as [$column, $names, $bindings, $clause]) {
            if ($clause === 'SELECT' && $this->clause !== 'ORDER BY') {
                continue;
            }
            $target = $key;
            if ((strpos($key, '].') === false) !== (strpos($column, '].') === false)) {
                list($target, $column) = preg_replace('/\[[a-z_][\w$]*\]\.(?=\[)/', '', [$key, $column]);
            }
            $start = 0;
            while (($pos = strpos($target, $column, $start)) !== false) {
                $start = $pos + strlen($column);
                $index = substr_count(substr($target, 0, $pos), "\0");
                $exact = true;
                foreach ($bindings as $i => $binding) {
                    $actual = $values[$index + $i];
                    if (!$this->sameValue($actual, $binding, true)) {
                        continue 2;
                    }
                    $exact = $exact && $this->sameValue($actual, $binding);
                }
                // Prefer the complete expression, then a match including PDO types.
                $rank = [strlen($column), $exact];
                if (isset($ranks[$index]) && $ranks[$index] >= $rank) {
                    continue;
                }
                foreach ($names as $i => $name) {
                    $ranks[$index + $i] = $rank;
                    $resolved[$index + $i] = $this->compound ? $this->bind($name, [$name => $bindings[$i]], $params, []) : $name;
                }
            }
        }
        return $resolved;
    }

    private function canonical(string $name): string
    {
        while (isset($this->replacements[$name])) {
            $name = $this->replacements[$name];
        }
        return $name;
    }

    /**
     * @param array|null $member Original placeholder names when importing another query's bindings.
     */
    public function bind(string $sql, array $values, array &$params, ?array $member = null): string
    {
        $renames = $aliases = $newParams = $next = [];
        $reuse = $this->queryBuilder instanceof sqlite\QueryBuilder && ($this->clause === 'SELECT' || $member !== null);
        foreach ($values as $key => $value) {
            $placeholder = ':' . ltrim((string) $key, ':');
            $name = $member[$placeholder] ?? $placeholder;
            $bare = substr($name, 1);
            $existing = array_key_exists($name, $params) ? $name : $bare;
            if ($name === $placeholder && !array_key_exists($existing, $params)) {
                $newParams[$key] = $value;
                continue;
            }

            if (!isset($inferred) && $this->queryBuilder instanceof pgsql\QueryBuilder) {
                $inferred = $this->inferredParameters($sql);
            }
            $infer = isset($inferred[$placeholder]);
            $target = $reuse || $infer ? $this->findBinding($name, $existing, $value, $params, $infer) : null;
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
            $sql = $this->scan($sql, static fn ($token) => $renames[$token] ?? $token);
        }
        if ($newParams) {
            $params = array_merge($params, $newParams);
            $this->aliases += $aliases;
        }
        return $sql;
    }

    /**
     * A null test, an operation on two unknowns or a polymorphic function can
     * depend on the type PostgreSQL inferred at a previous use of the parameter.
     */
    private function inferredParameters(string $sql): array
    {
        $code = $this->scan($sql, static function ($token) {
            if ($token[0] === ':') {
                return $token;
            }
            return $token[0] === "'" && !is_numeric(trim($token, "'")) ? "'" : ' ';
        });
        do {
            $code = preg_replace('/(?<![\w$])\(\s*(:\w+)\s*\)/', '$1', $code, -1, $count);
        } while ($count);
        preg_match_all(
            '~(?<!:):\w+\s+(?:IS\s+(?:NOT\s+)?(?:DISTINCT\s+FROM\s+)?NULL|ISNULL|NOTNULL)\b'
            . '|(?<!:)(?::\w+|NULL)\s*(?:[-+*/%#&^|]|<<|>>)\s*(?::\w+|NULL)'
            . '|(?:^|[(,])\s*[-+\x7e]\s*:\w+|^\s*:\w+\s*$'
            . '|\b(?:THEN|THEN\s+NULL\s+ELSE|FROM)\s+:\w+\s*(?:END|ELSE\s+NULL|\))~i',
            $code,
            $contexts
        );
        // Examine direct arguments only. In concat(length(:n)), length() supplies the type.
        preg_match_all(
            '~(?=\b(?:pg_(?:typeof|column_size|column_compression)|concat(?:_ws)?|format|row|to_jsonb?|to_hex'
            . '|count|any_value|sum|avg|min|max|stddev(?:_pop|_samp)?|var(?:iance|_pop|_samp)|bit_(?:or|and|xor)|jsonb?_(?:(?:object_)?agg(?:_strict)?|build_array|build_object)'
            . '|(?:least|greatest|coalesce|nullif)(?!\s*\([^)]*\x27)|json_array|array_(?:agg|fill)|num_(?:non)?nulls|lag|lead|(?:first|last|nth)_value)\s*(\((?:[^()]++|(?1))*+\)))~i',
            $code,
            $calls
        );
        foreach ($calls[1] as $args) {
            $contexts[0][] = preg_replace('~(\((?:[^()]++|(?1))*+\))~', ' ', substr($args, 1, -1));
        }
        preg_match_all('/(?<!:):\w+/', implode(' ', $contexts[0]), $names);
        return array_flip($names[0]);
    }

    private function findBinding(string $name, string $key, $value, array $params, bool $infer): ?string
    {
        if (array_key_exists($key, $params) && $this->sameValue($params[$key], $value, $infer)) {
            return $name;
        }
        foreach ($this->aliases as $alias => $original) {
            if ($original === $name && array_key_exists($alias, $params) && $this->sameValue($params[$alias], $value, $infer)) {
                return $alias;
            }
        }
        return null;
    }

    /**
     * A replaced binding can still be used elsewhere in the statement. Only discard it
     * once the statement is complete, leaving placeholders owned by the caller alone.
     */
    public function finish(string $sql, array &$params, array $inherited): string
    {
        if (!$this->aliases && !$this->replacements) {
            return $sql;
        }
        $unused = $this->aliases + array_flip($this->aliases) + $this->replacements;
        $sql = $this->scan($sql, function ($token) use (&$unused) {
            $token = $this->canonical($token);
            unset($unused[$token]);
            return $token;
        });
        foreach ($unused as $name => $value) {
            $bare = substr($name, 1);
            if (!array_key_exists($name, $inherited) && !array_key_exists($bare, $inherited)) {
                unset($params[$name], $params[$bare]);
            }
        }
        return $sql;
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
            . '|(?<![A-Za-z0-9_$\x80-\xff])(?<dollar>\$(?:[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*)?\$).*?\k<dollar>' // PostgreSQL dollar-quoted string
            . ($this->queryBuilder instanceof mysql\QueryBuilder ? '|(?:#|--(?=\s|$))[^\r\n]*' : '|--[^\r\n]*')
            // PostgreSQL allows nested block comments.
            . ($pgsql
                ? '|(?<comment>/\*(?:[^*/]++|/(?!\*)|\*(?!/)|(?&comment))*+\*/)'
                : '|/\*.*?\*/')
            . ')'
            . ($sqlite ? '|(?<!:):[A-Za-z0-9_$\x80-\xff]+(?:::[A-Za-z0-9_$\x80-\xff]+)*(?:\([^)\s]*\))?' : '|(?<!:):[A-Za-z0-9_]+')
            . '~s';
        $result = preg_replace_callback($pattern, static fn ($match) => $callback($match[0]), $sql);
        if ($result === null) {
            throw new Exception('Unable to rename SQL parameters (PCRE error ' . preg_last_error() . ').');
        }

        return $result;
    }
}
