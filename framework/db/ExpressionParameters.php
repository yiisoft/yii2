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
    /** @var bool Whether names can be reused in this database driver. */
    private $supportsReuse;
    /** @var Query|null Query whose SELECT list is being built. */
    private $selecting;
    /** @var bool Whether a clause refers to a selected or grouped expression. */
    private $resolving = false;
    /** @var array|null Bindings of selected columns in a SQLite compound query. */
    private $selected;
    /** @var array<string, string> Assigned placeholders mapped to their original names. */
    private $aliases = [];

    public function __construct(QueryBuilder $queryBuilder, ?self $outer = null)
    {
        $this->queryBuilder = $queryBuilder;
        $this->supportsReuse = $queryBuilder instanceof sqlite\QueryBuilder || $queryBuilder instanceof pgsql\QueryBuilder;
        $this->selected = $outer->selected ?? null;
    }

    public function buildSelect(Query $query, &$params): string
    {
        if ($query->union && $this->queryBuilder instanceof sqlite\QueryBuilder) {
            $this->selected = $this->selected ?? [];
        }
        $previous = $this->selecting;
        $this->selecting = $query;
        try {
            $sql = $this->queryBuilder->buildSelect($query->select, $params, $query->distinct, $query->selectOption);
        } finally {
            $this->selecting = $previous;
        }
        $this->rememberSelect($sql, $params);
        return $sql;
    }

    public function buildHaving($condition, &$params): string
    {
        $previous = $this->resolving;
        $this->resolving = $this->queryBuilder instanceof pgsql\QueryBuilder;
        try {
            return $this->queryBuilder->buildHaving($condition, $params);
        } finally {
            $this->resolving = $previous;
        }
    }

    /**
     * Record parameters used by SELECT, including those provided by Query::params().
     */
    private function rememberSelect(string $sql, array $params): void
    {
        if ($this->selected === null || !$params) {
            return;
        }
        $used = [];
        $this->replace($sql, [], $used);
        foreach ($used as $name => $unused) {
            $key = array_key_exists($name, $params) ? $name : substr($name, 1);
            if (array_key_exists($key, $params)) {
                $this->selected[$this->aliases[$name] ?? $name][] = $params[$key];
            }
        }
    }

    public function buildReference(ExpressionInterface $column, &$params): string
    {
        $previous = $this->resolving;
        // Conditions and arrays can build their own nested parameterized expressions.
        $this->resolving = !$column instanceof Query;
        try {
            return $this->queryBuilder->buildExpression($column, $params);
        } finally {
            $this->resolving = $previous;
        }
    }

    /**
     * SQLite must resolve a compound ORDER BY to a selected column. Prefer the same
     * PDO type when the same number is selected both as an integer and as text.
     */
    private function selectedValue(string $name, $value)
    {
        $match = $value;
        foreach ($this->selected[$name] ?? [] as $selected) {
            if ($this->sameValue($selected, $value, true)) {
                $match = $selected;
                if ($this->binding($selected, false)[1] === $this->binding($value, false)[1]) {
                    break;
                }
            }
        }
        return $match;
    }

    public function bind(string $sql, array $values, array &$params, ?self $member = null): string
    {
        $renames = [];
        $aliases = [];
        $newParams = [];
        foreach ($values as $key => $value) {
            $placeholder = ':' . ltrim((string) $key, ':');
            $name = $member->aliases[$placeholder] ?? $placeholder;
            if ($this->resolving && $this->selected) {
                $value = $this->selectedValue($name, $value);
            }
            $bare = substr($name, 1);
            $existing = array_key_exists($name, $params) ? $name : $bare;
            if ($name === $placeholder && !array_key_exists($existing, $params)) {
                $newParams[$key] = $value;
                continue;
            }

            $target = $this->findBinding($name, $existing, $value, $params, $member);
            if ($target === null) {
                $suffix = count($params);
                // A SQLite placeholder can end in a parenthesized suffix.
                $prefix = strpos($bare, '(') === false ? $bare : 'qp';
                do {
                    $candidate = $prefix . $suffix++;
                    $target = ':' . $candidate;
                } while (
                    array_key_exists($target, $params) || array_key_exists($candidate, $params)
                    || array_key_exists($target, $values) || array_key_exists($candidate, $values)
                    || array_key_exists($target, $newParams)
                );
                $newParams[$target] = $value;
                $aliases[$target] = $name;
            }
            if ($target !== $placeholder) {
                $renames[$placeholder] = $target;
            }
        }
        if ($renames) {
            $sql = $this->replace($sql, $renames);
        }
        $params = array_merge($params, $newParams);
        $this->aliases += $aliases;
        if ($member !== null) {
            $this->selected = $member->selected;
        }
        return $sql;
    }

    private function findBinding(string $name, string $key, $value, array $params, ?self $member): ?string
    {
        if (!$this->supportsReuse || (!$this->resolving && $this->selecting === null && $member === null)) {
            return null;
        }
        $reference = $this->queryBuilder instanceof pgsql\QueryBuilder
            && ($this->resolving || ($this->selecting && ($this->selecting->groupBy || $this->selecting->orderBy)));
        if (array_key_exists($key, $params) && $this->sameValue($params[$key], $value, $reference)) {
            return $name;
        }
        foreach ($this->aliases as $alias => $original) {
            if ($original === $name && array_key_exists($alias, $params) && $this->sameValue($params[$alias], $value, $reference)) {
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
        $used = [];
        $this->replace($sql, [], $used);
        foreach ($this->aliases as $alias => $name) {
            foreach ([$alias, $name] as $key) {
                $bare = substr($key, 1);
                if (!isset($used[$key]) && !array_key_exists($key, $inherited) && !array_key_exists($bare, $inherited)) {
                    unset($params[$key], $params[$bare]);
                }
            }
        }
    }

    private function sameValue($a, $b, bool $reference): bool
    {
        return $a === $b || $this->binding($a, $reference) === $this->binding($b, $reference);
    }

    private function binding($value, bool $reference): array
    {
        list($value, $type) = Command::prepareBinding($value, $this->queryBuilder->db->getSchema());

        // PDO_PGSQL sends integers and strings as text. Grouping and ordering
        // must reference the same placeholder when those texts are identical.
        if ($reference
            && ($type === \PDO::PARAM_INT || $type === \PDO::PARAM_STR)
            && (is_int($value) || is_string($value))) {
            return [(string) $value, \PDO::PARAM_STR];
        }
        return [$value, $type];
    }

    private function replace(string $sql, array $renames, ?array &$used = null): string
    {
        // Replace in one pass so that a renamed placeholder is never rewritten again.
        $sqlite = $this->queryBuilder instanceof sqlite\QueryBuilder;
        $pgsql = $this->queryBuilder instanceof pgsql\QueryBuilder;
        $pattern = '~('
            // PostgreSQL treats backslashes as escapes only in E'...' strings.
            . ($pgsql ? "(?<![A-Za-z0-9_])[Ee]'(?:''|\\\\.|[^'\\\\])*+'|" : '')
            . ($sqlite || $pgsql ? "'(?:''|[^'])*+'" : "'(?:''|\\\\.|[^'\\\\])*+'")
            . ($sqlite || $pgsql ? '|"(?:""|[^"])*+"' : '|"(?:""|\\\\.|[^"\\\\])*+"')
            . '|`(?:``|[^`])*`'                                          // backtick identifier
            . '|\[\[[\w. -]+\]\]'                                       // Yii column placeholder
            // PostgreSQL brackets delimit array constructors and subscripts, not identifiers.
            . ($pgsql ? '' : '|\[(?:\]\]|[^\]])*\]')
            . '|(?<dollar>\$(?:[A-Za-z_][A-Za-z0-9_]*)?\$).*?\k<dollar>' // PostgreSQL dollar-quoted string
            . ($this->queryBuilder instanceof mysql\QueryBuilder ? '|(?:#|--(?=\s|$))[^\r\n]*' : '|--[^\r\n]*')
            // PostgreSQL allows nested block comments.
            . ($pgsql
                ? '|(?<comment>/\*(?:[^*/]++|/(?!\*)|\*(?!/)|(?&comment))*+\*/)'
                : '|/\*.*?\*/')
            . ')(*SKIP)(*F)'
            . ($sqlite ? '|(?<!:):[A-Za-z0-9_$\x80-\xff]+(?:::[A-Za-z0-9_$\x80-\xff]+)*(?:\([^)\s]*\))?' : '|(?<!:):[A-Za-z0-9_]+')
            . '~s';
        $result = preg_replace_callback($pattern, static function ($match) use ($renames, &$used) {
            if ($used !== null) {
                $used[$match[0]] = true;
            }
            return $renames[$match[0]] ?? $match[0];
        }, $sql);
        if ($result === null) {
            throw new Exception('Unable to rename SQL parameters (PCRE error ' . preg_last_error() . ').');
        }

        return $result;
    }
}
