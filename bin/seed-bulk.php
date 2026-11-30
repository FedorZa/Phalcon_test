#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Bulk seed presets/products for local load testing (DDEV).
 *
 * Usage:
 *   ddev seed-bulk
 *   ddev seed-bulk --presets=5000 --wipe
 *   ddev seed-bulk --presets=1000 --products-per-preset=3-8 --unassigned=500 --booked-ratio=0.1
 */

$opts = getopt('', [
    'presets:',
    'products-per-preset:',
    'unassigned:',
    'booked-ratio:',
    'wipe',
    'batch-size:',
    'help',
]);

if (isset($opts['help'])) {
    fwrite(STDOUT, <<<HELP
Bulk seed presets and products (random-hash names).

Options:
  --presets=N                 Number of presets to insert (default: 5000)
  --products-per-preset=A-B   Linked products per preset, inclusive range (default: 3-8)
  --unassigned=N              Products with preset_id NULL (default: 500)
  --booked-ratio=F            Fraction of presets marked booked, 0..1 (default: 0.1)
  --batch-size=N              Rows per multi-insert (default: 500)
  --wipe                      Truncate products + presets before seeding
  --help                      Show this help

Example:
  ddev seed-bulk --presets=5000 --wipe

HELP);
    exit(0);
}

$presetCount = max(0, (int) ($opts['presets'] ?? 5000));
$unassigned = max(0, (int) ($opts['unassigned'] ?? 500));
$bookedRatio = (float) ($opts['booked-ratio'] ?? 0.1);
$batchSize = max(1, (int) ($opts['batch-size'] ?? 500));
$wipe = isset($opts['wipe']);

$rangeRaw = (string) ($opts['products-per-preset'] ?? '3-8');
if (preg_match('/^(\d+)-(\d+)$/', $rangeRaw, $m) === 1) {
    $productsMin = (int) $m[1];
    $productsMax = (int) $m[2];
} elseif (preg_match('/^\d+$/', $rangeRaw) === 1) {
    $productsMin = $productsMax = (int) $rangeRaw;
} else {
    fwrite(STDERR, "Invalid --products-per-preset={$rangeRaw}, expected N or MIN-MAX\n");
    exit(1);
}

if ($productsMin < 0 || $productsMax < $productsMin) {
    fwrite(STDERR, "Invalid products-per-preset range: {$productsMin}-{$productsMax}\n");
    exit(1);
}

if ($bookedRatio < 0.0 || $bookedRatio > 1.0) {
    fwrite(STDERR, "Invalid --booked-ratio={$bookedRatio}, expected 0..1\n");
    exit(1);
}

$host = getenv('DB_HOST') ?: 'db';
$port = (int) (getenv('DB_PORT') ?: 3306);
$dbname = getenv('DB_NAME') ?: 'db';
$user = getenv('DB_USER') ?: 'db';
$pass = getenv('DB_PASS') ?: 'db';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    fwrite(STDERR, 'DB connect failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$hash = static function (int $bytes = 8): string {
    return bin2hex(random_bytes($bytes));
};

$money = static function (int $minCents, int $maxCents): string {
    $cents = random_int($minCents, $maxCents);
    return number_format($cents / 100, 2, '.', '');
};

$started = microtime(true);
fwrite(STDOUT, sprintf(
    "Seeding presets=%d products/preset=%d-%d unassigned=%d booked_ratio=%.2f wipe=%s\n",
    $presetCount,
    $productsMin,
    $productsMax,
    $unassigned,
    $bookedRatio,
    $wipe ? 'yes' : 'no'
));

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');

if ($wipe) {
    $pdo->exec('TRUNCATE TABLE products');
    $pdo->exec('TRUNCATE TABLE presets');
    fwrite(STDOUT, "Wiped products + presets\n");
}

$pdo->beginTransaction();

try {
    $presetIds = [];
    $presetBuf = [];
    $presetPlaceholders = [];
    $presetParams = [];

    $flushPresets = static function () use (
        $pdo,
        &$presetBuf,
        &$presetPlaceholders,
        &$presetParams,
        &$presetIds
    ): void {
        if ($presetBuf === []) {
            return;
        }

        $sql = 'INSERT INTO presets'
            . ' (name, price, status, products_count, products_total_price, booked_at)'
            . ' VALUES ' . implode(', ', $presetPlaceholders);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($presetParams);

        $firstId = (int) $pdo->lastInsertId();
        for ($i = 0, $n = count($presetBuf); $i < $n; $i++) {
            $presetIds[] = $firstId + $i;
        }

        $presetBuf = [];
        $presetPlaceholders = [];
        $presetParams = [];
    };

    for ($i = 0; $i < $presetCount; $i++) {
        $isBooked = (mt_rand() / mt_getrandmax()) < $bookedRatio;
        $status = $isBooked ? 'booked' : 'available';
        $bookedAt = $isBooked ? gmdate('Y-m-d H:i:s') : null;
        $name = 'preset_' . $hash(8);
        $price = $money(50000, 25000000);

        $presetBuf[] = true;
        $base = count($presetParams);
        $presetPlaceholders[] = sprintf(
            '(:n%d, :p%d, :s%d, 0, 0.00, :b%d)',
            $base,
            $base,
            $base,
            $base
        );
        $presetParams[":n{$base}"] = $name;
        $presetParams[":p{$base}"] = $price;
        $presetParams[":s{$base}"] = $status;
        $presetParams[":b{$base}"] = $bookedAt;

        if (count($presetBuf) >= $batchSize) {
            $flushPresets();
        }
    }
    $flushPresets();

    fwrite(STDOUT, 'Inserted presets: ' . count($presetIds) . "\n");

    $productBuf = [];
    $productPlaceholders = [];
    $productParams = [];
    $totals = []; // preset_id => [count, total]

    $flushProducts = static function () use (
        $pdo,
        &$productBuf,
        &$productPlaceholders,
        &$productParams
    ): void {
        if ($productBuf === []) {
            return;
        }

        $sql = 'INSERT INTO products (preset_id, name, sale_price) VALUES '
            . implode(', ', $productPlaceholders);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($productParams);

        $productBuf = [];
        $productPlaceholders = [];
        $productParams = [];
    };

    $queueProduct = static function (?int $presetId, string $name, string $salePrice) use (
        &$productBuf,
        &$productPlaceholders,
        &$productParams,
        &$totals,
        $batchSize,
        $flushProducts
    ): void {
        $productBuf[] = true;
        $base = count($productParams);
        $productPlaceholders[] = sprintf('(:pid%d, :name%d, :price%d)', $base, $base, $base);
        $productParams[":pid{$base}"] = $presetId;
        $productParams[":name{$base}"] = $name;
        $productParams[":price{$base}"] = $salePrice;

        if ($presetId !== null) {
            if (!isset($totals[$presetId])) {
                $totals[$presetId] = [0, 0.0];
            }
            $totals[$presetId][0]++;
            $totals[$presetId][1] += (float) $salePrice;
        }

        if (count($productBuf) >= $batchSize) {
            $flushProducts();
        }
    };

    $linked = 0;
    foreach ($presetIds as $presetId) {
        $n = random_int($productsMin, $productsMax);
        for ($j = 0; $j < $n; $j++) {
            $queueProduct(
                $presetId,
                'product_' . $hash(8),
                $money(10000, 5000000)
            );
            $linked++;
        }
    }

    for ($i = 0; $i < $unassigned; $i++) {
        $queueProduct(
            null,
            'product_' . $hash(8),
            $money(10000, 5000000)
        );
    }

    $flushProducts();
    fwrite(STDOUT, "Inserted products: linked={$linked} unassigned={$unassigned}\n");

    $update = $pdo->prepare(
        'UPDATE presets SET products_count = :c, products_total_price = :t WHERE id = :id'
    );
    foreach ($totals as $presetId => $pair) {
        $update->execute([
            ':c' => $pair[0],
            ':t' => number_format($pair[1], 2, '.', ''),
            ':id' => $presetId,
        ]);
    }
    fwrite(STDOUT, 'Updated aggregates for presets: ' . count($totals) . "\n");

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$counts = $pdo->query(
    'SELECT'
    . ' (SELECT COUNT(*) FROM presets) AS presets,'
    . ' (SELECT COUNT(*) FROM products) AS products,'
    . " (SELECT COUNT(*) FROM presets WHERE status = 'booked') AS booked,"
    . ' (SELECT COUNT(*) FROM products WHERE preset_id IS NULL) AS unassigned'
)->fetch();

$elapsed = microtime(true) - $started;
fwrite(STDOUT, sprintf(
    "Done in %.1fs. DB totals: presets=%s products=%s booked=%s unassigned=%s\n",
    $elapsed,
    $counts['presets'],
    $counts['products'],
    $counts['booked'],
    $counts['unassigned']
));
