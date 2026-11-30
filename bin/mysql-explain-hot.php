#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Parse MySQL general_log and EXPLAIN hot queries touching presets/products.
 *
 * Usage (DDEV):
 *   ddev mysql-explain-hot
 *   ddev mysql-explain-hot --limit=30
 */

$opts = getopt('', ['limit:', 'log:', 'out:', 'help']);

if (isset($opts['help'])) {
    fwrite(STDOUT, <<<HELP
Parse logs/mysql-general.log and run EXPLAIN on unique presets/products queries.

Options:
  --limit=N   Max unique queries to explain (default: 40)
  --log=PATH  General log path (default: logs/mysql-general.log)
  --out=PATH  Write report here (default: logs/mysql-explain-hot.txt)
  --help

HELP);
    exit(0);
}

$root = dirname(__DIR__);
$logPath = $opts['log'] ?? ($root . '/logs/mysql-general.log');
$outPath = $opts['out'] ?? ($root . '/logs/mysql-explain-hot.txt');
$limit = max(1, (int) ($opts['limit'] ?? 40));

if (!is_file($logPath)) {
    fwrite(STDERR, "Log not found: {$logPath}\n");
    exit(1);
}

$host = getenv('DB_HOST') ?: 'db';
$port = (int) (getenv('DB_PORT') ?: 3306);
$dbname = getenv('DB_NAME') ?: 'db';
$user = getenv('DB_USER') ?: 'db';
$pass = getenv('DB_PASS') ?: 'db';

// Inside db container there is often no DB_* ; use local root socket-style defaults.
if (!getenv('DB_HOST') && is_dir('/mnt/ddev-project-logs')) {
    $host = '127.0.0.1';
    $user = 'root';
    $pass = 'root';
    $dbname = 'db';
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    fwrite(STDERR, 'DB connect failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$raw = file_get_contents($logPath);
if ($raw === false) {
    fwrite(STDERR, "Cannot read {$logPath}\n");
    exit(1);
}

/**
 * Extract Query/Execute SQL statements from MySQL general_log text.
 *
 * @return list<string>
 */
function extractQueries(string $raw): array
{
    $queries = [];
    $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
    $current = null;

    foreach ($lines as $line) {
        // MySQL 8 general_log: "<time>\t <id> Query\t<sql>"
        if (preg_match('/\t\s*\d+\s+(?:Query|Execute)\t(.*)$/s', $line, $m) === 1) {
            if ($current !== null && $current !== '') {
                $queries[] = $current;
            }
            $current = trim($m[1]);
            continue;
        }

        // Continuation lines are indented leftovers of multi-line SQL.
        if ($current !== null && $line !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $line) !== 1) {
            $current .= ' ' . trim($line);
        }
    }

    if ($current !== null && $current !== '') {
        $queries[] = $current;
    }

    return $queries;
}

/**
 * Keep only statements that touch presets/products and can be EXPLAINed.
 */
function isHotQuery(string $sql): bool
{
    if (preg_match('/\b(presets|products)\b/i', $sql) !== 1) {
        return false;
    }

    if (preg_match('/^\s*(SELECT|UPDATE|DELETE|INSERT)\b/i', $sql) !== 1) {
        return false;
    }

    // Skip noise from logging/session/schema introspection.
    if (preg_match('/\b(general_log|performance_schema|information_schema|mysql\.)\b/i', $sql) === 1) {
        return false;
    }

    return true;
}

/**
 * Normalize SQL for dedupe (collapse whitespace / string & number literals lightly).
 */
function normalizeSql(string $sql): string
{
    $sql = preg_replace('/\s+/', ' ', trim($sql)) ?? trim($sql);
    $sql = preg_replace("/'([^'\\\\]|\\\\)*'/", '?', $sql) ?? $sql;
    $sql = preg_replace('/\b\d+(\.\d+)?\b/', '?', $sql) ?? $sql;
    return strtolower($sql);
}

$extracted = extractQueries($raw);
$hot = [];
foreach ($extracted as $sql) {
    if (!isHotQuery($sql)) {
        continue;
    }
    $key = normalizeSql($sql);
    if (!isset($hot[$key])) {
        $hot[$key] = $sql;
    }
}

$hot = array_values($hot);
$totalHot = count($hot);
$hot = array_slice($hot, 0, $limit);

$report = [];
$report[] = 'MySQL EXPLAIN hot queries from general_log';
$report[] = 'Log: ' . $logPath;
$report[] = 'Unique hot queries: ' . $totalHot . ' (showing ' . count($hot) . ')';
$report[] = str_repeat('=', 72);

foreach ($hot as $i => $sql) {
    $n = $i + 1;
    $report[] = "";
    $report[] = "---- #{$n} ----";
    $report[] = $sql;

    $explainSql = 'EXPLAIN ' . $sql;
    try {
        $rows = $pdo->query($explainSql)->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            $report[] = '(EXPLAIN returned no rows)';
            continue;
        }
        $cols = array_keys($rows[0]);
        $report[] = implode("\t", $cols);
        foreach ($rows as $row) {
            $line = [];
            foreach ($cols as $col) {
                $val = $row[$col];
                $line[] = $val === null ? 'NULL' : (string) $val;
            }
            $report[] = implode("\t", $line);
        }

        // Flag likely full scans / missing index use.
        foreach ($rows as $row) {
            $type = (string) ($row['type'] ?? '');
            $key = (string) ($row['key'] ?? '');
            $extra = (string) ($row['Extra'] ?? '');
            $warnings = [];
            if ($type === 'ALL') {
                $warnings[] = 'type=ALL (full table scan)';
            }
            if ($key === '' || $key === 'NULL') {
                $warnings[] = 'no key used';
            }
            if (stripos($extra, 'using filesort') !== false) {
                $warnings[] = 'Using filesort';
            }
            if (stripos($extra, 'using temporary') !== false) {
                $warnings[] = 'Using temporary';
            }
            if ($warnings !== []) {
                $report[] = 'WARN table=' . ($row['table'] ?? '?') . ': ' . implode('; ', $warnings);
            }
        }
    } catch (Throwable $e) {
        $report[] = 'EXPLAIN failed: ' . $e->getMessage();
    }
}

$text = implode("\n", $report) . "\n";
if (!is_dir(dirname($outPath))) {
    mkdir(dirname($outPath), 0777, true);
}
file_put_contents($outPath, $text);

fwrite(STDOUT, $text);
fwrite(STDOUT, "Wrote {$outPath}\n");
