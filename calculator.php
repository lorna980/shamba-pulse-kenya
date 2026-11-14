<?php
require_once 'config/db.php';

// Fetch unique crop names from market_prices
$crops = $pdo->query("SELECT DISTINCT crop_name FROM market_prices ORDER BY crop_name ASC")->fetchAll(PDO::FETCH_COLUMN);
$listing_count = $pdo->query("SELECT COUNT(*) FROM farmer_listings WHERE status = 'Available'")->fetchColumn();

$selected_crop   = isset($_POST['crop_name']) ? $_POST['crop_name'] : ($crops[0] ?? 'Dry White Maize');
$quantity        = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 20;
$transport_per_u = isset($_POST['transport_cost']) ? max(0, (float)$_POST['transport_cost']) : 250;
$farming_cost    = isset($_POST['farming_cost']) ? max(0, (float)$_POST['farming_cost']) : 15000;

$comparisons = [];
if (!empty($selected_crop)) {
    $stmt = $pdo->prepare("
        SELECT mp.crop_name, mp.unit, mp.price_kes, mp.price_trend, m.market_name, m.county 
        FROM market_prices mp 
        JOIN markets m ON mp.market_id = m.id 
        WHERE mp.crop_name = :crop 
        ORDER BY mp.price_kes DESC
    ");
    $stmt->execute([':crop' => $selected_crop]);
    $comparisons = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Harvest Profit Calculator | ShambaPulse Kenya</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">🌱 ShambaPulse Kenya</a>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="index.php" class="btn btn-outline-light">Market & Weather</a>
            <a href="marketplace.php" class="btn btn-outline-light">Farmer Marketplace (<?= $listing_count ?>)</a>
            <a href="calculator.php" class="btn btn-warning">Profit Calculator</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 style="margin:0;">🧮 Harvest Net Profit & Best Market Estimator</h3>
                    <small style="color:#666;">Compare your net earnings across Kenyan wholesale hubs after deducting transport and input costs.</small>
                </div>
            </div>

            <form method="POST" action="calculator.php" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px; align-items:end;">
                <div>
                    <label>Select Your Harvested Crop</label>
                    <select name="crop_name" class="form-select" style="margin-bottom:0;">
                        <?php foreach ($crops as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $c === $selected_crop ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Quantity (Bags / Crates)</label>
                    <input type="number" name="quantity" class="form-control" style="margin-bottom:0;" min="1" value="<?= $quantity ?>" required>
                </div>

                <div>
                    <label>Transport Cost per Bag (KES)</label>
                    <input type="number" name="transport_cost" class="form-control" style="margin-bottom:0;" min="0" value="<?= $transport_per_u ?>" required>
                </div>

                <div>
                    <label>Total Farm Input Costs (KES)</label>
                    <input type="number" name="farming_cost" class="form-control" style="margin-bottom:0;" min="0" value="<?= $farming_cost ?>" required>
                </div>

                <div>
                    <button type="submit" class="btn btn-success" style="width:100%; padding:11px;">Calculate Best Market</button>
                </div>
            </form>
        </div>

        <!-- Comparison Results -->
        <?php if (!empty($comparisons)): ?>
        <div class="crop-grid">
            <?php foreach ($comparisons as $index => $row): 
                $gross_revenue   = $row['price_kes'] * $quantity;
                $total_transport = $transport_per_u * $quantity;
                $net_profit      = $gross_revenue - $total_transport - $farming_cost;
                $is_best         = ($index === 0);
            ?>
            <div class="card" style="margin-bottom:0; border-top: 5px solid <?= $is_best ? '#166534' : '#94a3b8' ?>; position:relative;">
                <?php if ($is_best): ?>
                    <span class="badge badge-up" style="position:absolute; top:15px; right:15px;">🏆 Highest Return</span>
                <?php endif; ?>

                <div style="font-size:0.85rem; color:#64748b; font-weight:600;"><?= htmlspecialchars($row['county']) ?> County</div>
                <h3 style="margin:4px 0 12px 0;"><?= htmlspecialchars($row['market_name']) ?></h3>

                <div style="font-size:0.9rem; line-height:1.8; border-top:1px solid #f1f5f9; padding-top:10px;">
                    <div>Market Rate: <strong>KES <?= number_format($row['price_kes'], 2) ?></strong> / <?= htmlspecialchars($row['unit']) ?></div>
                    <div>Gross Revenue (<?= $quantity ?> units): <strong>KES <?= number_format($gross_revenue, 2) ?></strong></div>
                    <div style="color:#b91c1c;">Transport Deduction: - KES <?= number_format($total_transport, 2) ?></div>
                    <div style="color:#b91c1c;">Farm Inputs Deduction: - KES <?= number_format($farming_cost, 2) ?></div>
                </div>

                <div style="margin-top:14px; padding-top:12px; border-top:2px dashed #e2e8f0;">
                    <div style="font-size:0.8rem; color:#475569; text-transform:uppercase; font-weight:700;">Estimated Net Profit</div>
                    <div style="font-size:1.5rem; font-weight:800; color: <?= $net_profit >= 0 ? '#166534' : '#dc2626' ?>;">
                        KES <?= number_format($net_profit, 2) ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>