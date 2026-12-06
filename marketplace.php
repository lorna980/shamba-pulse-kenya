<?php
require_once 'config/db.php';
require_once 'assets/crop_svg.php';

if (isset($_GET['mark_sold'])) {
    $sold_id = (int) $_GET['mark_sold'];
    $upd = $pdo->prepare("UPDATE farmer_listings SET status = 'Sold' WHERE id = :id");
    $upd->execute([':id' => $sold_id]);
    header("Location: marketplace.php");
    exit;
}

$county_filter = isset($_GET['county']) ? trim($_GET['county']) : '';

$counties = $pdo->query("SELECT DISTINCT county FROM farmer_listings WHERE status = 'Available' ORDER BY county ASC")->fetchAll(PDO::FETCH_COLUMN);

if ($county_filter !== '') {
    $stmt = $pdo->prepare("SELECT * FROM farmer_listings WHERE status = 'Available' AND county = :county ORDER BY created_at DESC");
    $stmt->execute([':county' => $county_filter]);
} else {
    $stmt = $pdo->query("SELECT * FROM farmer_listings WHERE status = 'Available' ORDER BY created_at DESC");
}
$listings = $stmt->fetchAll();

function formatWhatsAppNumber($phone) {
    $clean = preg_replace('/\D/', '', $phone);
    if (strpos($clean, '0') === 0) {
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
    <script>
        function openWhatsApp(phone, farmer, crop) {
            var s = String.fromCharCode(47);
            var q = String.fromCharCode(63);
            var msg = encodeURIComponent("Hello " + farmer + ", I saw your " + crop + " listing on ShambaPulse Kenya and would like to buy.");
            var url = "https:" + s + s + "wa.me" + s + phone + q + "text=" + msg;
            window.open(url, "_blank");
        }
    </script>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">🌱 ShambaPulse Kenya</a>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="index.php" class="btn btn-outline-light">Market & Weather</a>
            <a href="marketplace.php" class="btn btn-warning">Farmer Marketplace (<?php echo count($listings); ?>)</a>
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

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px;">
                <a href="marketplace.php" class="btn <?php echo $county_filter === '' ? 'btn-success' : 'btn-outline-green'; ?>">All Counties</a>
                <?php foreach ($counties as $c): ?>
                    <a href="marketplace.php?county=<?php echo urlencode($c); ?>" class="btn <?php echo $county_filter === $c ? 'btn-success' : 'btn-outline-green'; ?>">
                        <?php echo htmlspecialchars($c); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($listings)): ?>
                <p style="color:#666;">No active produce listings found. Click "+ Post Your Harvest" to add the first one!</p>
            <?php else: ?>
                <div class="crop-grid">
                    <?php foreach ($listings as $item): 
                        $wa_number = formatWhatsAppNumber($item['phone_number']);
                    ?>
                    <div class="crop-card">
                        <div class="crop-visual" style="height:170px;">
                            <?php if (!empty($item['photo_path']) && file_exists($item['photo_path'])): ?>
                                <img src="<?php echo htmlspecialchars($item['photo_path']); ?>" alt="<?php echo htmlspecialchars($item['crop_name']); ?>">
                            <?php else: ?>
                                <?php echo renderCropVisual('Horticulture', null, $item['crop_name']); ?>
                            <?php endif; ?>
                            <span class="badge badge-up" style="position:absolute; top:10px; right:10px; box-shadow:0 2px 4px rgba(0,0,0,0.15);">
                                📍 <?php echo htmlspecialchars($item['county']); ?> County
                            </span>
                        </div>

                        <div class="crop-body">
                            <h4 style="margin:0 0 6px 0;"><?php echo htmlspecialchars($item['crop_name']); ?></h4>
                            <div style="font-size:0.88rem; color:#4b5563; margin-bottom:4px;">
                                <strong>Stock:</strong> <?php echo htmlspecialchars($item['quantity_available']); ?>
                            </div>
                            <div style="font-size:0.88rem; color:#4b5563; margin-bottom:10px;">
                                <strong>Farmer:</strong> <?php echo htmlspecialchars($item['farmer_name']); ?>
                            </div>

                            <div style="font-size:1.3rem; font-weight:800; color:#166534; margin-bottom:14px;">
                                KES <?php echo number_format($item['asking_price_kes'], 2); ?> <small style="font-size:0.75rem; font-weight:normal; color:#666;">/ unit</small>
                            </div>

                            <div style="display:flex; gap:8px;">
                                <a href="tel:<?php echo htmlspecialchars($item['phone_number']); ?>" class="btn btn-outline-green" style="flex:1; text-align:center;">📞 Call</a>
                                <button type="button" onclick="openWhatsApp('<?php echo $wa_number; ?>', '<?php echo htmlspecialchars($item['farmer_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['crop_name'], ENT_QUOTES); ?>')" class="btn btn-success" style="flex:1; text-align:center;">💬 WhatsApp</button>
                            </div>

                            <div style="margin-top:8px;">
                                <a href="marketplace.php?mark_sold=<?php echo $item['id']; ?>" onclick="return confirm('Mark this harvest listing as Sold?');" class="btn" style="width:100%; text-align:center; background:#f3f4f6; color:#374151; border:1px solid #d1d5db; font-size:0.82rem;">✓ Mark as Sold</a>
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