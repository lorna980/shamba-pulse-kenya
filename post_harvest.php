<?php
require_once 'config/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmer_name = trim($_POST['farmer_name']);
    $phone       = trim($_POST['phone_number']);
    $county      = trim($_POST['county']);
    $crop_name   = trim($_POST['crop_name']);
    $quantity    = trim($_POST['quantity_available']);
    $price       = (float) $_POST['asking_price_kes'];
    $photo_path  = null;

    // Handle real harvest image upload
    if (isset($_FILES['harvest_photo']) && $_FILES['harvest_photo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['harvest_photo']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = uniqid('harvest_', true) . '.' . $ext;
            $destination = 'uploads/' . $new_filename;
            if (move_uploaded_file($_FILES['harvest_photo']['tmp_name'], $destination)) {
                $photo_path = $destination;
            }
        } else {
            $message = "Please upload a valid JPG, PNG, or WEBP photo.";
        }
    }

    if (empty($message) && !empty($farmer_name) && !empty($crop_name) && $price > 0) {
        $sql = "INSERT INTO farmer_listings (farmer_name, phone_number, county, crop_name, quantity_available, asking_price_kes, photo_path) 
                VALUES (:fname, :phone, :county, :crop, :qty, :price, :photo)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':fname'  => $farmer_name,
            ':phone'  => $phone,
            ':county' => $county,
            ':crop'   => $crop_name,
            ':qty'    => $quantity,
            ':price'  => $price,
            ':photo'  => $photo_path
        ]);

        header("Location: marketplace.php");
        exit;
    } elseif (empty($message)) {
        $message = "Please fill in all required fields with a valid price.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Your Harvest | ShambaPulse Kenya</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">🌱 ShambaPulse Kenya</a>
        <a href="marketplace.php" class="btn btn-outline-light">← Back to Marketplace</a>
    </nav>

    <div class="container" style="max-width: 620px;">
        <div class="card">
            <div class="card-header">
                <h4 style="margin:0;">📸 List Your Harvest for Direct Buyers</h4>
            </div>

            <?php if ($message): ?>
                <div style="background:#fee2e2; color:#991b1b; padding:10px; border-radius:6px; margin-bottom:15px;">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div style="display:flex; gap:15px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:200px;">
                        <label>Farmer Full Name</label>
                        <input type="text" name="farmer_name" class="form-control" placeholder="e.g. Peter Mwangi" required>
                    </div>
                    <div style="flex:1; min-width:200px;">
                        <label>Phone / WhatsApp Number</label>
                        <input type="text" name="phone_number" class="form-control" placeholder="e.g. 0712345678" required>
                    </div>
                </div>

                <label>County Location</label>
                <select name="county" class="form-select" required>
                    <option value="Nakuru">Nakuru</option>
                    <option value="Uasin Gishu">Uasin Gishu</option>
                    <option value="Nyandarua">Nyandarua</option>
                    <option value="Kiambu">Kiambu</option>
                    <option value="Kisumu">Kisumu</option>
                    <option value="Machakos">Machakos</option>
                    <option value="Meru">Meru</option>
                    <option value="Bungoma">Bungoma</option>
                </select>

                <label>Crop / Produce Name</label>
                <input type="text" name="crop_name" class="form-control" placeholder="e.g. Fresh Hass Avocados or Grade 1 Maize" required>

                <div style="display:flex; gap:15px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:200px;">
                        <label>Quantity Available</label>
                        <input type="text" name="quantity_available" class="form-control" placeholder="e.g. 60 Bags (90kg)" required>
                    </div>
                    <div style="flex:1; min-width:200px;">
                        <label>Asking Price per Unit (KES)</label>
                        <input type="number" step="0.01" name="asking_price_kes" class="form-control" placeholder="e.g. 3800" required>
                    </div>
                </div>

                <label>Upload Real Harvest Photo (JPG, PNG, WEBP)</label>
                <input type="file" name="harvest_photo" class="form-control" accept="image/*">

                <button type="submit" class="btn btn-success" style="width:100%; padding:12px; font-size:1rem;">Publish Harvest Listing</button>
            </form>
        </div>
    </div>
</body>
</html>