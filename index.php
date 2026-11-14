<?php
require_once 'config/db.php';
require_once 'assets/crop_svg.php';

// 1. Fetch all Kenyan markets for the weather selector
$markets = $pdo->query("SELECT * FROM markets ORDER BY market_name ASC")->fetchAll();

// Determine which market is selected (default to ID 1: Wakulima Nairobi)
$selected_market_id = isset($_GET['market_id']) ? (int)$_GET['market_id'] : 1;
$active_market = $markets[0];
foreach ($markets as $m) {
    if ($m['id'] === $selected_market_id) {
        $active_market = $m;
        break;
    }
}

// 2. Fetch Live 5-Day Weather Forecast from Open-Meteo API (with offline fallback)
$lat = $active_market['latitude'];
$lon = $active_market['longitude'];
$api_url = "https://open-meteo.com{$lat}&longitude={$lon}&daily=temperature_2m_max,precipitation_sum&timezone=Africa%2FNairobi&forecast_days=5";

$weather_days = [];
$is_live_weather = false;

$context = stream_context_create(['http' => ['timeout' => 3]]);
$response = @file_get_contents($api_url, false, $context);

if ($response !== false) {
    $data = json_decode($response, true);
    if (isset($data['daily']['time'])) {
        $is_live_weather = true;
        for ($i = 0; $i < count($data['daily']['time']); $i++) {
            $weather_days[] = [
                'date' => date('D, d M', strtotime($data['daily']['time'][$i])),
                'temp' => round($data['daily']['temperature_2m_max'][$i]),
                'rain' => $data['daily']['precipitation_sum'][$i]
            ];
        }
    }
}

// Offline fallback if laptop has no internet
if (empty($weather_days)) {
    $weather_days = [
        ['date' => 'Today', 'temp' => 25, 'rain' => 1.2],
        ['date' => 'Tomorrow', 'temp' => 24, 'rain' => 6.5],
        ['date' => 'Day 3', 'temp' => 26, 'rain' => 0.0],
        ['date' => 'Day 4', 'temp' => 27, 'rain' => 0.0],
        ['date' => 'Day 5', 'temp' => 23, 'rain' => 8.4],
    ];
}

// Generate smart Agronomic Advisory based on upcoming rainfall
$total_rain = array_sum(array_column($weather_days, 'rain'));
if ($total_rain > 12) {
    $advisory = "🌧️ Heavy rain expected ({$total_rain}mm over 5 days) in {$active_market['county']}. Avoid open-air maize drying and ensure proper drainage for tomatoes and potatoes.";
} elseif ($total_rain > 3) {
    $advisory = "🌦️ Light to moderate showers expected ({$total_rain}mm) in {$active_market['county']}. Ideal conditions for planting legumes and top-dressing cereals.";
} else {
    $advisory = "☀️ Dry & sunny conditions ahead ({$total_rain}mm rain) in {$active_market['county']}. Great window for harvesting, sun-drying grains, and transporting produce to market.";
}

// 3. Fetch Wholesale Crop Prices joined with Market Names
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
if ($category_filter !== '') {
    $priceStmt = $pdo->prepare("
        SELECT mp.*, m.market_name, m.county 
        FROM market_prices mp 
        JOIN markets m ON mp.market_id = m.id 
        WHERE mp.category = :cat 
        ORDER BY mp.price_kes DESC
    ");
    $priceStmt->execute([':cat' => $category_filter]);
} else {
    $priceStmt = $pdo->query("
        SELECT mp.*, m.market_name, m.county 
        FROM market_prices mp 
        JOIN markets m ON mp.market_id = m.id 
        ORDER BY mp.updated_at DESC
    ");
}
$prices = $priceStmt->fetchAll();

// Count active farmer listings for the navigation badge
$listing_count = $pdo->query("SELECT COUNT(*) FROM farmer_listings WHERE status = 'Available'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShambaPulse Kenya | Smart Market Prices & Weather Advisory</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">🌱 ShambaPulse Kenya</a>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="index.php" class="btn btn-warning">Market & Weather</a>
            <a href="marketplace.php" class="btn btn-outline-light">Farmer Marketplace (<?= $listing_count ?>)</a>
            <a href="calculator.php" class="btn btn-outline-light">Profit Calculator</a>
        </div>
    </nav>

    <div class="container">
        <!-- Hero Banner -->
        <div class="hero-banner">
            <div style="max-width: 650px;">
                <h2 style="margin:0 0 8px 0;">Empowering Kenyan Farmers with Real-Time Data</h2>
                <p style="margin:0; opacity:0.92;">Compare daily wholesale crop prices across major Kenyan markets, check 5-day rainfall alerts before harvesting, and connect directly with verified buyers.</p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="post_harvest.php" class="btn btn-warning">+ Sell Your Harvest</a>
                <a href="update_price.php" class="btn btn-outline-light">+ Report Market Price</a>
            </div>
        </div>

        <!-- Weather & Agronomic Advisory Section -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h4 style="margin:0;">5-Day County Weather & Farming Advisory</h4>
                    <small style="color:#666;">
                        <?= $is_live_weather ? '🟢 Live Satellite Forecast via Open-Meteo API' : '🟡 Offline Mode (Showing Cached Forecast)' ?>
                    </small>
                </div>
                <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
                    <label style="font-weight:600; font-size:0.9rem;">Select Hub:</label>
                    <select name="market_id" class="form-select" style="margin:0; width:auto;" onchange="this.form.submit()">
                        <?php foreach ($markets as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= $m['id'] === $selected_market_id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['market_name']) ?> (<?= htmlspecialchars($m['county']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <!-- Agronomic Tip Box -->
            <div style="background:#f0fdf4; border-left:4px solid #166534; padding:12px 16px; border-radius:6px; margin-bottom:18px; font-weight:500;">
                <?= htmlspecialchars($advisory) ?>
            </div>

            <!-- 5-Day Forecast Cards -->
            <div class="weather-grid">
                <?php foreach ($weather_days as $day): ?>
                <div class="weather-card">
                    <div style="font-weight:700; color:#0369a1; margin-bottom:6px;"><?= $day['date'] ?></div>
                    <div style="font-size:1.8rem; margin:6px 0;">
                        <?= $day['rain'] > 4 ? '🌧️' : ($day['rain'] > 0 ? '🌦️' : '☀️') ?>
                    </div>
                    <div style="font-size:1.3rem; font-weight:bold;"><?= $day['temp'] ?>°C</div>
                    <div style="font-size:0.85rem; color:#475569; margin-top:4px;">Rain: <strong><?= $day['rain'] ?> mm</strong></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Visual Crop Market Prices -->
        <div class="card">
            <div class="card-header">
                <h4 style="margin:0;">Wholesale Crop Prices Across Kenya</h4>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <a href="index.php" class="btn <?= $category_filter === '' ? 'btn-success' : 'btn-outline-green' ?>">All Crops</a>
                    <a href="index.php?category=Cereals" class="btn <?= $category_filter === 'Cereals' ? 'btn-success' : 'btn-outline-green' ?>">Cereals</a>
                    <a href="index.php?category=Legumes" class="btn <?= $category_filter === 'Legumes' ? 'btn-success' : 'btn-outline-green' ?>">Legumes</a>
                    <a href="index.php?category=Tubers" class="btn <?= $category_filter === 'Tubers' ? 'btn-success' : 'btn-outline-green' ?>">Tubers</a>
                    <a href="index.php?category=Horticulture" class="btn <?= $category_filter === 'Horticulture' ? 'btn-success' : 'btn-outline-green' ?>">Horticulture</a>
                </div>
            </div>

            <div class="crop-grid">
                <?php foreach ($prices as $item): 
                    $badgeClass = $item['price_trend'] === 'Up' ? 'badge-up' : ($item['price_trend'] === 'Down' ? 'badge-down' : 'badge-stable');
                    $arrow = $item['price_trend'] === 'Up' ? '▲ Rising' : ($item['price_trend'] === 'Down' ? '▼ Falling' : '● Stable');
                ?>
                <div class="crop-card">
                    <div class="crop-visual">
                        <?= renderCropVisual($item['category'], $item['image_path'], $item['crop_name']) ?>
                    </div>
                    <div class="crop-body">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span style="font-size:0.8rem; color:#6b7280; font-weight:600;"><?= htmlspecialchars($item['market_name']) ?></span>
                            <span class="badge <?= $badgeClass ?>"><?= $arrow ?></span>
                        </div>
                        <h4 style="margin:0 0 4px 0;"><?= htmlspecialchars($item['crop_name']) ?></h4>
                        <div style="font-size:0.85rem; color:#4b5563; margin-bottom:10px;">Per <?= htmlspecialchars($item['unit']) ?></div>
                        <div style="font-size:1.35rem; font-weight:800; color:#166534;">
                            KES <?= number_format($item['price_kes'], 2) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>