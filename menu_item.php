<?php
session_start();
include 'admin/db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: Order.php');
    exit;
}

$stmt = $conn->prepare('SELECT * FROM menu_items WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$item = $res->fetch_assoc();
$stmt->close();

if (!$item) {
    header('Location: Order.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($item['name']); ?> - Foodie Hunt</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container my-4">
    <a href="Order.php" class="btn" style="background:#e40754;color:#fff;border:none;padding:8px 12px;border-radius:8px;margin-bottom:10px;">&larr; Back to Menu</a>

    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start;">
        <div style="flex:1;min-width:260px;max-width:420px;">
            <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width:100%;border-radius:8px;object-fit:cover;">
        </div>
        <div style="flex:2;min-width:300px;">
            <h2 style="margin-top:0;"><?php echo htmlspecialchars($item['name']); ?></h2>
            <p style="font-size:18px;color:#e40754;font-weight:700;">₹<?php echo number_format($item['price'],2); ?></p>
            <p><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>

            <div style="display:flex;gap:10px;margin-top:14px;">
                <a href="Order.php?add=<?php echo intval($item['id']); ?>" class="btn" style="background:transparent;color:#e40754;border:1px solid #e40754;padding:8px 12px;border-radius:6px;text-decoration:none;">Add to Cart</a>
                <a href="checkout.php?add=<?php echo intval($item['id']); ?>" class="btn" style="background:#e40754;color:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;">Order Now</a>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<?php include 'footer.php'; ?>
</body>
</html>