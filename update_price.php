<?php
require_once 'config/db.php';

$message = '';
$markets = $pdo->query("SELECT * FROM markets ORDER BY market_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $market_id   = (int) $_POST['market_id'];
    $crop_name   = trim($_POST['crop_name']);
    $category    = $_POST['category'];
    $unit        = trim($_POST['unit']);
    $price_kes   = (float) $_POST['price_kes'];
    $price_trend = $_POST['price_trend'];
    $image_path  = null;

    // Optional crop image upload
    if (isset($_FILES['crop_image']) && $_FILES['crop_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['crop_image']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_name = uniqid('crop_', true) . '.' . $ext;
            $destination = 'uploads/' . $new_name;
            if (move_uploaded_file($_FILES['crop_image']['tmp_name'], $destination)) {
                $image_path = $destination;
            }
        } else {
            $message = "Only JPG, PNG, or WEBP images are allowed.";
        }
    }

    if (empty($message) && !empty($crop_name) && $price_kes > 0) {
        $sql = "INSERT INTO market_prices (market_id, crop_name, category, image_path, unit, price_kes, price_trend) 
                VALUES (:mid, :crop, :cat, :img, :unit, :price, :trend)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':mid'   => $market_id,
            ':crop'  => $crop_name,
            ':cat'   => $category,
            ':img'   => $image_path,
            ':unit'  => $unit,
            ':price' => $price_kes,
            ':trend' => $price_trend
        ]);

        header("Location: index.php");
        exit;
    } elseif (empty($message)) {
        $message = "Please fill in all fields with a valid wholesale price.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Market Price | ShambaPulse Kenya</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">🌱 ShambaPulse Kenya</a>
        <a href="index.php" class="btn btn-outline-light">← Back to Dashboard</a>
    </nav>

    <div class="container" style="max-width: 600px;">
        <div class="card">
            <div class="card-header">
                <h4 style="margin:0;">📊 Submit Daily Wholesale Market Price</h4>
            </div>

            <?php if ($message): ?>
                <div style="background:#fee2e2; color:#991b1b; padding:10px; border-radius:6px; margin-bottom:15px;">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <label>Wholesale Market Hub</label>
                <select name="market_id" class="form-select" required>
                    <?php foreach ($markets as $m): ?>
                        <option value="<?= $m['id'] ?>">
                            <?= htmlspecialchars($m['market_name']) ?> (<?= htmlspecialchars($m['county']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Crop Name</label>
                <input type="text" name="crop_name" class="form-control" placeholder="e.g. Green Grams (Ndengu)" required>

                <div style="display:flex; gap:15px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:200px;">
                        <label>Crop Category</label>
                        <select name="category" class="form-select" required>
                            <option value="Cereals">Cereals</option>
                            <option value="Legumes">Legumes</option>
                            <option value="Tubers">Tubers</option>
                            <option value="Horticulture">Horticulture</option>
                        </select>
                    </div>
                    <div style="flex:1; min-width:200px;">
                        <label>Standard Unit</label>
                        <input type="text" name="unit" class="form-control" placeholder="e.g. 90kg Bag" required>
                    </div>
                </div>

                <div style="display:flex; gap:15px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:200px;">
                        <label>Current Wholesale Price (KES)</label>
                        <input type="number" step="0.01" name="price_kes" class="form-control" placeholder="e.g. 8500" required>
                    </div>
                    <div style="flex:1; min-width:200px;">
                        <label>Price Trend vs Last Week</label>
                        <select name="price_trend" class="form-select" required>
                            <option value="Up">▲ Rising (Up)</option>
                            <option value="Stable">● Stable</option>
                            <option value="Down">▼ Falling (Down)</option>
                        </select>
                    </div>
                </div>

                <label>Crop Photo (Optional)</label>
                <input type="file" name="crop_image" class="form-control" accept="image/*">

                <button type="submit" class="btn btn-success" style="width:100%; padding:12px;">Publish Market Price</button>
            </form>
        </div>
    </div>
</body>
</html>