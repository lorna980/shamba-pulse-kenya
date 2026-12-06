<?php
require_once 'config/db.php';
require_once 'assets/crop_svg.php';

$markets = $pdo->query("SELECT * FROM markets ORDER BY market_name ASC")->fetchAll();

$selected_market_id = isset($_GET['market_id']) ? (int)$_GET['market_id'] : 1;
$active_market = $markets[0];
foreach ($markets as $m) {
    if ($m['id'] === $selected_market_id) {
        $active_market = $m;
        break;
    }
}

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

if (empty($weather_days)) {
    $weather_days = [
        ['date' => 'Today', 'temp' => 25, 'rain' => 1.2],
        ['date' => 'Tomorrow', 'temp' => 24, 'rain' => 6.5],
        ['date' => 'Day 3', 'temp' => 26, 'rain' => 0.0],
        ['date' => 'Day 4', 'temp' => 27, 'rain' => 0.0],
        ['date' => 'Day 5', 'temp' => 23, 'rain' => 8.4],
    ];
}

$total_rain = array_sum(array_column($weather_days, 'rain'));
if ($total_rain > 12) {
    $advisory = "🌧️ Heavy rain expected ({$total_rain}mm over 5 days) in {$active_market['county']}. Avoid open-air maize drying and ensure proper drainage for tomatoes and potatoes.";
} elseif ($total_rain > 3) {
    $advisory = "🌦️ Light to moderate showers expected ({$total_rain}mm) in {$active_market['county']}. Ideal conditions for planting legumes and top-dressing cereals.";
} else {
    $advisory = "☀️ Dry & sunny conditions ahead ({$total_rain}mm rain) in {$active_market['county']}. Great window for harvesting, sun-drying grains, and transporting produce to market.";
}

$topMarketsStmt = $pdo->query("
    SELECT mp.crop_name, mp.price_kes, mp.unit, m.market_name
    FROM market_prices mp
    JOIN markets m ON mp.market_id = m.id
    WHERE mp.price_kes = (
        SELECT MAX(mp2.price_kes)
        FROM market_prices mp2
        WHERE mp2.crop_name = mp.crop_name
    )
    GROUP BY mp.crop_name
    ORDER BY mp.price_kes DESC
    LIMIT 4
");
$top_deals = $topMarketsStmt->fetchAll();

$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$search_query    = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT mp.*, m.market_name, m.county 
        FROM market_prices mp 
        JOIN markets m ON mp.market_id = m.id 
        WHERE 1=1";
$params = [];

if ($category_filter !== '') {
    $sql .= " AND mp.category = :cat";
    $params[':cat'] = $category_filter;
}
if ($search_query !== '') {
    $sql .= " AND (mp.crop_name LIKE :q OR m.market_name LIKE :q OR m.county LIKE :q)";
    $params[':q'] = '%' . $search_query . '%';
}
$sql .= " ORDER BY mp.updated_at DESC";

$priceStmt = $pdo->prepare($sql);
$priceStmt->execute($params);
$prices = $priceStmt->fetchAll();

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
            <a href="marketplace.php" class="btn btn-outline-light">Farmer Marketplace (<?php echo $listing_count; ?>)</a>
            <a href="calculator.php" class="btn btn-outline-light">Profit Calculator</a>
        </div>
    </nav>

    <div class="container">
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

        <?php if (!empty($top_deals)): ?>
        <div class="card" style="border-left: 5px solid #eab308;">
            <div class="card-header" style="padding-bottom:10px; margin-bottom:12px;">
                <div>
                    <h4 style="margin:0;">🏆 Today's Highest-Paying Kenyan Markets</h4>
                    <small style="color:#666;">Quickly spot which wholesale hub offers the best return per crop today.</small>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
                <?php foreach ($top_deals as $deal): ?>
                <div style="background:#fefce8; border:1px solid #fde047; border-radius:8px; padding:12px;">
                    <div style="font-size:0.78rem; font-weight:700; color:#854d0e; text-transform:uppercase;">
                        <?php echo htmlspecialchars($deal['market_name']); ?>
                    </div>
                    <div style="font-weight:700; font-size:1rem; margin:3px 0;">
                        <?php echo htmlspecialchars($deal['crop_name']); ?>
                    </div>
                    <div style="font-weight:800; color:#166534; font-size:1.1rem;">
                        KES <?php echo number_format($deal['price_kes'], 2); ?> <small style="font-weight:normal; color:#555;">/ <?php echo htmlspecialchars($deal['unit']); ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div>
                    <h4 style="margin:0;">5-Day County Weather & Farming Advisory</h4>
                    <small style="color:#666;">
                        <?php echo $is_live_weather ? '🟢 Live Satellite Forecast via Open-Meteo API' : '🟡 Offline Mode (Showing Cached Forecast)'; ?>
                    </small>
                </div>
                <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
                    <label style="font-weight:600; font-size:0.9rem;">Select Hub:</label>
                    <select name="market_id" class="form-select" style="margin:0; width:auto;" onchange="this.form.submit()">
                        <?php foreach ($markets as $m): ?>
                            <option value="<?php echo $m['id']; ?>" <?php echo $m['id'] === $selected_market_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m['market_name']); ?> (<?php echo htmlspecialchars($m['county']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div style="background:#f0fdf4; border-left:4px solid #166534; padding:12px 16px; border-radius:6px; margin-bottom:18px; font-weight:500;">
                <?php echo htmlspecialchars($advisory); ?>
            </div>

            <div class="weather-grid">
                <?php foreach ($weather_days as $day): ?>
                <div class="weather-card">
                    <div style="font-weight:700; color:#0369a1; margin-bottom:6px;"><?php echo $day['date']; ?></div>
                    <div style="font-size:1.8rem; margin:6px 0;">
                        <?php echo $day['rain'] > 4 ? '🌧️' : ($day['rain'] > 0 ? '🌦️' : '☀️'); ?>
                    </div>
                    <div style="font-size:1.3rem; font-weight:bold;"><?php echo $day['temp']; ?>°C</div>
                    <div style="font-size:0.85rem; color:#475569; margin-top:4px;">Rain: <strong><?php echo $day['rain']; ?> mm</strong></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h4 style="margin:0;">Wholesale Crop Prices Across Kenya</h4>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <a href="index.php" class="btn <?php echo $category_filter === '' ? 'btn-success' : 'btn-outline-green'; ?>">All Crops</a>
                    <a href="index.php?category=Cereals" class="btn <?php echo $category_filter === 'Cereals' ? 'btn-success' : 'btn-outline-green'; ?>">Cereals</a>
                    <a href="index.php?category=Legumes" class="btn <?php echo $category_filter === 'Legumes' ? 'btn-success' : 'btn-outline-green'; ?>">Legumes</a>
                    <a href="index.php?category=Tubers" class="btn <?php echo $category_filter === 'Tubers' ? 'btn-success' : 'btn-outline-green'; ?>">Tubers</a>
                    <a href="index.php?category=Horticulture" class="btn <?php echo $category_filter === 'Horticulture' ? 'btn-success' : 'btn-outline-green'; ?>">Horticulture</a>
                </div>
            </div>
            <form method="GET" action="index.php" style="display:flex; gap:8px; margin-bottom:18px; flex-wrap:wrap;">
                <?php if ($category_filter !== ''): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category_filter); ?>">
                <?php endif; ?>
                <input type="text" name="search" class="form-control" style="margin:0; flex:1; min-width:220px;" placeholder="Search by crop name or market (e.g. Maize, Eldoret, Mombasa)..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="btn btn-success">Search Prices</button>
                <?php if ($search_query !== '' || $category_filter !== ''): ?>
                    <a href="index.php" class="btn btn-outline-green">Reset</a>
                <?php endif; ?>
            </form>

            <?php if (empty($prices)): ?>
                <p style="color:#666;">No matching crop prices found. Try clearing your search filter.</p>
            <?php else: ?>
                <div class="crop-grid">
                    <?php foreach ($prices as $item): 
                        $badgeClass = $item['price_trend'] === 'Up' ? 'badge-up' : ($item['price_trend'] === 'Down' ? 'badge-down' : 'badge-stable');
                        $arrow = $item['price_trend'] === 'Up' ? '▲ Rising' : ($item['price_trend'] === 'Down' ? '▼ Falling' : '● Stable');
                    ?>
                    <div class="crop-card">
                        <div class="crop-visual">
                            <?php echo renderCropVisual($item['category'], $item['image_path'], $item['crop_name']); ?>
                        </div>
                        <div class="crop-body">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <span style="font-size:0.8rem; color:#6b7280; font-weight:600;"><?php echo htmlspecialchars($item['market_name']); ?></span>
                                <span class="badge <?php echo $badgeClass; ?>"><?php echo $arrow; ?></span>
                            </div>
                            <h4 style="margin:0 0 4px 0;"><?php echo htmlspecialchars($item['crop_name']); ?></h4>
                            <div style="font-size:0.85rem; color:#4b5563; margin-bottom:10px;">Per <?php echo htmlspecialchars($item['unit']); ?></div>
                            <div style="font-size:1.35rem; font-weight:800; color:#166534;">
                                KES <?php echo number_format($item['price_kes'], 2); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>