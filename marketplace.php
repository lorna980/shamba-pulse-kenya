<?php
require_once 'config/db.php';
require_once 'assets/crop_svg.php';

// Optional county filter
$county_filter = isset($_GET['county']) ? trim($_GET['county']) : '';

// Fetch distinct counties for filter buttons
$counties = $pdo->query("SELECT DISTINCT county FROM farmer_listings WHERE status = 'Available' ORDER BY county ASC")->fetchAll(PDO::FETCH_COLUMN);

if ($county_filter !== '') {
    $stmt = $pdo->prepare("SELECT * FROM farmer_listings WHERE status = 'Available' AND county = :county ORDER BY created_at DESC");
    $stmt->execute([':county' => $county_filter]);
} else {
    $stmt = $pdo->query("SELECT * FROM farmer_listings WHERE status = 'Available' ORDER BY created_at DESC");
}
$listings = $stmt->fetchAll();

// Helper to format Kenyan phone numbers (e.g., 0712... -> 254712...) for WhatsApp links
function formatWhatsAppNumber($phone) {
    $clean = preg_replace('/\D/', '', $phone);
    if (str_starts_with($clean, '0')) {
        return '254' . substr($clean, 1);
    }
    return $clean;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direct Farmer Marketplace | ShambaPulse Kenya</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">🌱 ShambaPulse Kenya</a>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="index.php" class="btn btn-outline-light">Market & Weather</a>
            <a href="marketplace.php" class="btn btn-warning">Farmer Marketplace (<?= count($listings) ?>)</a>
            <a href="calculator.php" class="btn btn-outline-light">Profit Calculator</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 style="margin:0;">🚜 Direct Farm-to-Buyer Marketplace</h3>
                    <small style="color:#666;">Buy fresh harvest directly from verified Kenyan farmers—zero middleman fees.</small>
                </div>
                <a href="post_harvest.php" class="btn btn-success">+ Post Your Harvest</a>
            </div>

            <!-- County Filter Bar -->
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
                <a href="marketplace.php" class="btn <?= $county_filter === '' ? 'btn-success' : 'btn-outline-green' ?>">All Counties</a>
                <?php foreach ($counties as $c): ?>
                    <a href="marketplace.php?county=<?= urlencode($c) ?>" class="btn <?= $county_filter === $c ? 'btn-success' : 'btn-outline-green' ?>">
                        <?= htmlspecialchars($c) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Listings Grid -->
            <?php if (empty($listings)): ?>
                <p style="color:#666;">No active produce listings found. Click "+ Post Your Harvest" to add the first one!</p>
            <?php else: ?>
                <div class="crop-grid">
                    <?php foreach ($listings as $item): 
                        $wa_number = formatWhatsAppNumber($item['phone_number']);
                        $wa_text = urlencode("Hello {$item['farmer_name']}, I saw your {$item['crop_name']} listing on ShambaPulse Kenya and would like to buy.");
                    ?>
                    <div class="crop-card">
                        <div class="crop-visual" style="height:170px;">
                            <?php if (!empty($item['photo_path']) && file_exists($item['photo_path'])): ?>
                                <img src="<?= htmlspecialchars($item['photo_path']) ?>" alt="<?= htmlspecialchars($item['crop_name']) ?>">
                            <?php else: ?>
                                <?= renderCropVisual('Horticulture', null, $item['crop_name']) ?>
                            <?php endif; ?>
                            <span class="badge badge-up" style="position:absolute; top:10px; right:10px; box-shadow:0 2px 4px rgba(0,0,0,0.15);">
                                📍 <?= htmlspecialchars($item['county']) ?> County
                            </span>
                        </div>

                        <div class="crop-body">
                            <h4 style="margin:0 0 6px 0;"><?= htmlspecialchars($item['crop_name']) ?></h4>
                            <div style="font-size:0.88rem; color:#4b5563; margin-bottom:4px;">
                                <strong>Stock:</strong> <?= htmlspecialchars($item['quantity_available']) ?>
                            </div>
                            <div style="font-size:0.88rem; color:#4b5563; margin-bottom:10px;">
                                <strong>Farmer:</strong> <?= htmlspecialchars($item['farmer_name']) ?>
                            </div>

                            <div style="font-size:1.3rem; font-weight:800; color:#166534; margin-bottom:14px;">
                                KES <?= number_format($item['asking_price_kes'], 2) ?> <small style="font-size:0.75rem; font-weight:normal; color:#666;">/ unit</small>
                            </div>

                            <div style="display:flex; gap:8px;">
                                <a href="tel:<?= htmlspecialchars($item['phone_number']) ?>" class="btn btn-outline-green" style="flex:1; text-align:center;">📞 Call</a>
                                <a href="https://wa.me<?= $wa_number ?>?text=<?= $wa_text ?>" target="_blank" class="btn btn-success" style="flex:1; text-align:center;">💬 WhatsApp</a>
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