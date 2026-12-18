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
    /** @var array<string, string> Expression that first determined a PostgreSQL parameter's type. */
    private $origins = [];
    /** @var array<string, array<string, string>> PostgreSQL operands by expression and placeholder. */
    private $operands = [];
    /** @var array<string, bool> GROUP BY bindings take precedence over HAVING and ORDER BY. */
    private $group = [];
    /** @var array<string, bool> Anonymous operands allocated by QueryBuilder::bindParam(). */
    public $generated = [];
    /** @var string|null The clause currently being built. */
    public $clause;
    /** @var bool Whether ORDER BY must reference a column of a SQLite compound query. */
    public $compound = false;
    /** @var array Rendered SELECT and GROUP BY expressions with their bindings in SQL order. */
    private $columns = [];

    public function __construct(QueryBuilder $queryBuilder, ?self $outer = null, bool $conflict = false)
    {
        $this->queryBuilder = $queryBuilder;
        if ($outer === null) {
            return;
        }
        if (!$conflict) {
            $this->aliases = &$outer->aliases;
        }
        if ($outer->clause === 'UNION' && $queryBuilder instanceof sqlite\QueryBuilder) {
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
        // Named PostgreSQL parameters already match unless a collision changed a name.
        if (!$this->aliases && !$this->generated && $this->queryBuilder instanceof pgsql\QueryBuilder) {
            return $sql;
        }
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
            foreach (preg_split('~([\[(](?:[^()\[\]]++|(?1))*+[\])])(*SKIP)(*F)|,~', $key) as $part) {
                $size = substr_count($part, "\0");
                if (!$size) {
                    continue;
                }
                // Keep both readings when a trailing identifier may be an implicit alias.
                $columns = [$part];
                if ($this->clause === 'SELECT') {
                    $columns[] = preg_replace('/\s+(?:AS\s+)?(?:[\w$\x80-\xff]+|\x27[0-9a-f]+\x27)\s*$/i', '', $part);
                }
                foreach (array_unique($columns) as $column) {
                    $column = $this->normalize($column);
                    while ($column[0] === '(' && substr($column, -1) === ')') {
                        $column = substr($column, 1, -1);
                    }
                    $this->columns[] = [$column, array_slice($names, $offset, $size), array_slice($values, $offset, $size), $this->clause];
                }
                $offset += $size;
            }
            return $sql;
        }

        $resolved = $this->resolve($this->normalize($key), $values, $params);
        if (!$resolved) {
            return $sql;
        }
        // A replaced name may still occur elsewhere in the statement.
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
            // Match id with item.id, keeping different explicit qualifiers distinct.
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

    /**
     * @param array|null $member Original placeholder names when importing another query's bindings.
     */
    public function bind(string $sql, array $values, array &$params, ?array $member = null): string
    {
        $renames = $aliases = $newParams = $next = [];
        // Raw SQL owns its bindings. A nested Query can depend on the outer parameter's inferred type.
        $expression = $member === null && !preg_match('/^\s*SELECT\b/i', $sql);
        $pgsql = ($expression || $member !== null) && $this->queryBuilder instanceof pgsql\QueryBuilder;
        $reuse = $this->queryBuilder instanceof sqlite\QueryBuilder
            && ($this->clause === 'SELECT' || ($expression && $this->clause === 'ORDER BY')
                || ($member !== null && ($this->compound || $this->clause === 'UNION')));
        foreach ($values as $key => $value) {
            $placeholder = ':' . ltrim((string) $key, ':');
            $name = $member[$placeholder] ?? $placeholder;
            $bare = substr($name, 1);
            $existing = array_key_exists($name, $params) ? $name : $bare;
            if ($this->clause === 'GROUP BY') {
                $this->group[$name] = true;
            }
            if ($name === $placeholder && !array_key_exists($existing, $params)) {
                if ($pgsql) {
                    $this->origins[$name] = $sql;
                }
                $newParams[$key] = $value;
                continue;
            }

            $target = $reuse || $pgsql ? $this->findBinding($name, $existing, $value, $params, $pgsql) : null;
            if ($pgsql && $target !== null) {
                $key = $target === $name ? $existing : $target;
                $origin = $this->origins[$target] ?? '';
                if (($member !== null && $target !== $name)
                    || ($origin !== $sql && $this->requiresSeparateBinding($name, $origin, $sql, $params[$key], $value))) {
                    $target = null;
                } elseif (!isset($this->group[$name]) || $this->clause === 'GROUP BY') {
                    // In 2.0.55 the last declaration supplied the PDO type, with GROUP BY bound last.
                    $params[$key] = $value;
                }
            }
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
            if ($pgsql) {
                $this->origins[$target] ??= $sql;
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
     * PostgreSQL needs the original parameter's inferred type unless two
     * expressions independently constrain it to incompatible types.
     */
    private function requiresSeparateBinding(string $name, string $origin, string $sql, $original, $value): bool
    {
        $db = $this->queryBuilder->db;
        if ($db->getIsActive() ? $db->pdo->getAttribute(\PDO::ATTR_EMULATE_PREPARES)
            : ($db->emulatePrepare ?? $db->attributes[\PDO::ATTR_EMULATE_PREPARES] ?? false)) {
            return false;
        }
        $this->operands[$sql] ??= $this->operandTypes($sql);
        $type = $this->operands[$sql][$name] ?? null;
        if ($type !== 'text' && $type !== 'comparison') {
            return false;
        }
        $this->operands[$origin] ??= $this->operandTypes($origin);
        $first = $this->operands[$origin][$name] ?? null;
        if ($type === 'text' && $first !== 'text') {
            $scalar = $this->binding($value, false)[0];
            return $scalar === null || (is_numeric($scalar) && (string) (int) $scalar === (string) $scalar);
        }
        return $type === 'comparison' && $first === 'arithmetic' && !$this->sameValue($original, $value);
    }

    private function operandTypes(string $sql): array
    {
        $code = $this->scan($sql, static function ($token) {
            if ($token[0] === ':') {
                return $token;
            }
            // Quoted numbers, including intervals and currency, can rely on the inferred type.
            return $token[0] === "'" && !preg_match('/[0-9]/', $token) ? "'" : ' ';
        });
        do {
            $code = preg_replace('/(?<![\w$])\(\s*(:\w+)\s*\)/', '$1', $code, -1, $count);
        } while ($count);
        preg_match_all(
            '~\b(?:length|char(?:acter)?_length|[lrb]?trim|left|right|repeat|string_agg)\s*\(\s*\K:\w+(?=\s*[,)]|\s+FROM\b)'
            . '|(?<!:):\w+(?=\s+I?LIKE\b)~i',
            $code,
            $text
        );
        preg_match_all('/(?<!:)(:\w+)\s+IS\s+(?:NOT\s+)?NULL/i', $code, $nulls);
        preg_match_all('~(?<!:):\w+(?=\s*[=<>!]+\s*\x27)|\x27\s*[=<>!]+\s*\K:\w+~', $code, $comparisons);
        preg_match_all('~[-+*/%]\s*\K:\w+|(?<!:):\w+(?=\s*[-+*/%])~', $code, $arithmetic);
        // A null test has no type of its own, even when another operand needs text.
        $types = array_fill_keys($text[0], 'text') + array_fill_keys($comparisons[0], 'comparison');
        return array_fill_keys($arithmetic[0], 'arithmetic') + array_diff_key($types, array_flip($nulls[1]));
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

        if ($value === null || $type === \PDO::PARAM_NULL) {
            return [null, \PDO::PARAM_NULL];
        }
        // Compare equivalent scalar representations only for dependent expressions.
        if ($reference && is_scalar($value) && in_array($type, [\PDO::PARAM_INT, \PDO::PARAM_BOOL, \PDO::PARAM_STR], true)) {
            if ($type !== \PDO::PARAM_STR && (is_bool($value) || (is_numeric($value) && (int) $value == $value))) {
                $value = (int) $value;
            }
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
            // A PostgreSQL dollar-quoted string cannot start inside an identifier.
            . '|(?<![A-Za-z0-9_$\x80-\xff])(?<dollar>\$(?:[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*)?\$).*?\k<dollar>'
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
