<?php
/**
 * AI Engine — pure-PHP statistical helpers used across the app.
 * No real ML; deterministic business logic dressed up as "AI insights".
 */
require_once __DIR__ . '/auth.php';

class AIEngine {

    /** Avg daily sales (units) over the last N days, derived from outgoing inventory transactions. */
    public static function avgDailySales(int $productId, int $days = 90): float {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(quantity),0) AS qty
             FROM inventory_transactions
             WHERE product_id = ? AND type='OUT'
               AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)"
        );
        $stmt->execute([$productId, $days]);
        $qty = (float)$stmt->fetchColumn();
        return $days > 0 ? round($qty / $days, 2) : 0.0;
    }

    /** Suggested reorder qty: cover lead-time demand + safety stock. */
    public static function reorderSuggestion(array $product, int $leadTimeDays = 7, float $safetyFactor = 1.25): int {
        $avg = self::avgDailySales((int)$product['id']);
        $target = (int)ceil($avg * $leadTimeDays * $safetyFactor);
        $deficit = $target - (int)$product['stock'];
        return max(0, $deficit);
    }

    /** Classify product: SHORTAGE | OVERSTOCK | DEAD | FAST | HEALTHY */
    public static function classify(array $product): string {
        $stock = (int)$product['stock'];
        $reorder = (int)$product['reorder_level'];
        $max = (int)$product['max_threshold'];
        $avg = self::avgDailySales((int)$product['id']);
        if ($stock <= $reorder) return 'SHORTAGE';
        if ($max > 0 && $stock >= $max) return 'OVERSTOCK';
        if ($avg < 0.1 && $stock > 0) return 'DEAD';
        if ($avg >= 2) return 'FAST';
        return 'HEALTHY';
    }

    /** 3-month moving average forecast for next month (units). */
    public static function forecastNextMonth(int $productId): int {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(quantity),0)/3 AS f
             FROM inventory_transactions
             WHERE product_id=? AND type='OUT'
               AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)"
        );
        $stmt->execute([$productId]);
        return (int)round((float)$stmt->fetchColumn());
    }

    /** Confidence % based on sample size of transactions. */
    public static function confidence(int $productId): int {
        $stmt = db()->prepare("SELECT COUNT(*) FROM inventory_transactions WHERE product_id=?");
        $stmt->execute([$productId]);
        $n = (int)$stmt->fetchColumn();
        return (int)min(100, $n * 8);
    }

    /** Inventory turnover ratio = COGS (qty sold) / avg inventory. */
    public static function turnover(int $productId, int $days = 90): float {
        $sold = self::avgDailySales($productId, $days) * $days;
        $stmt = db()->prepare("SELECT stock FROM products WHERE id=?");
        $stmt->execute([$productId]);
        $stock = max(1, (int)$stmt->fetchColumn());
        return round($sold / $stock, 2);
    }

    /** Overall inventory health score 0–100 across all products. */
    public static function healthScore(): int {
        $rows = db()->query("SELECT id, stock, reorder_level, max_threshold FROM products")->fetchAll();
        if (!$rows) return 100;
        $score = 0;
        foreach ($rows as $p) {
            $c = self::classify($p);
            $score += match ($c) {
                'HEALTHY'   => 100,
                'FAST'      => 90,
                'OVERSTOCK' => 55,
                'SHORTAGE'  => 35,
                'DEAD'      => 25,
                default     => 70,
            };
        }
        return (int)round($score / count($rows));
    }

    /** Generate + persist notifications + ai_predictions for all products. */
    public static function runScan(): array {
        $pdo = db();
        $products = $pdo->query("SELECT * FROM products")->fetchAll();
        $created = 0;
        foreach ($products as $p) {
            $class = self::classify($p);
            $reorder = self::reorderSuggestion($p);
            $forecast = self::forecastNextMonth((int)$p['id']);
            $conf = self::confidence((int)$p['id']);

            $ins = $pdo->prepare(
                "INSERT INTO ai_predictions (product_id, classification, forecast_qty, reorder_qty, confidence, created_at)
                 VALUES (?,?,?,?,?,NOW())"
            );
            $ins->execute([$p['id'], $class, $forecast, $reorder, $conf]);

            if (in_array($class, ['SHORTAGE','OVERSTOCK','DEAD'], true)) {
                $msg = match ($class) {
                    'SHORTAGE'  => "Low stock on {$p['name']} — reorder ~{$reorder} units.",
                    'OVERSTOCK' => "Overstock detected on {$p['name']} — consider promotion.",
                    'DEAD'      => "Dead stock: {$p['name']} has no recent sales.",
                };
                $n = $pdo->prepare("INSERT INTO notifications (type, message, product_id, created_at) VALUES (?,?,?,NOW())");
                $n->execute([$class, $msg, $p['id']]);
                $created++;
            }
        }
        return ['scanned' => count($products), 'alerts' => $created];
    }
}
