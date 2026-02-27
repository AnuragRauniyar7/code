<?php
session_start();
include 'databaseconnection.php';

// Check if user is logged in and has organizer or manager role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['organizer', 'manager'])) {
    header("Location: auth.php");
    exit();
}

$isOrganizer = isset($_SESSION['role']) && ($_SESSION['role'] === 'organizer' || $_SESSION['role'] === 'manager');

// Handle "Back / Change Design"
if (isset($_GET['clear']) && $_GET['clear'] === 'true') {
    unset($_SESSION['selected_design']);
    unset($_SESSION['cert_unlocked']);
    header("Location: generate_certificates.php");
    exit;
}

$selectedDesign = $_SESSION['selected_design'] ?? null;
$isUnlocked = $_SESSION['cert_unlocked'] ?? false;
$uploadError = "";

// Handle selection of design
if (isset($_GET['design'])) {
    $_SESSION['selected_design'] = $_GET['design'];
    $selectedDesign = $_GET['design'];
    $_SESSION['cert_unlocked'] = false;
    $isUnlocked = false;
}

// Handle payment proof upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_proof'])) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES["payment_proof"]["name"]);
    $targetFilePath = $targetDir . $fileName;

    $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($fileType, $allowedTypes)) {
        if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);
        if (move_uploaded_file($_FILES["payment_proof"]["tmp_name"], $targetFilePath)) {
            $_SESSION['cert_unlocked'] = true;
            $isUnlocked = true;
        } else {
            $uploadError = "Failed to upload file.";
        }
    } else {
        $uploadError = "Only image files (JPG, PNG, WEBP) are allowed.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Generate Certificates - UNIVENT</title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0; padding: 40px 20px;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #000;
    color: #f0f0f0;
    text-align: center;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
  }
  h1, h2, h3 {
    color: #ffa600ff;
    margin-bottom: 15px;
    text-shadow: 0 0 12px rgba(255, 165, 0, 0.9);
  }
  p {
    max-width: 460px;
    margin: 10px auto 30px;
    color: #bbb;
    font-size: 1rem;
    line-height: 1.4;
  }
  .certificates {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 30px;
    margin-top: 10px;
    max-width: 960px;
    width: 100%;
  }
  .certificate {
    position: relative;
    width: 280px;
    height: 180px;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(255, 165, 0, 0.5);
    background: #111;
    cursor: pointer;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
    border: 2px solid transparent;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
  }
  .certificate:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 40px rgba(255, 165, 0, 0.9);
    border-color: #ffa500;
  }
  .certificate img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border-radius: 15px 15px 0 0;
    filter: blur(4px);
    opacity: 0.6;
    transition: filter 0.3s ease, opacity 0.3s ease;
  }
  .certificate.unlocked img { filter: none; opacity: 1; }
  .lock-overlay {
    position: absolute;
    top: 15px; left: 15px;
    background: rgba(255, 69, 0, 0.85);
    color: #fff;
    font-weight: 300;
    font-size: 18px;
    letter-spacing: 1px;
    text-transform: uppercase;
    padding: 6px 12px;
    border-radius: 10px;
    user-select: none;
    z-index: 10;
    box-shadow: 0 0 8px rgba(255, 69, 0, 0.9);
  }
  .price-label {
    position: absolute;
    bottom: 0;
    width: 100%;
    background: linear-gradient(90deg, rgba(255,165,0,0.85), rgba(255,140,0,0.85));
    color: #111;
    font-weight: 700;
    font-size: 18px;
    padding: 12px 0;
    border-radius: 0 0 15px 15px;
    text-shadow: 0 0 8px rgba(255, 165, 0, 0.9);
    user-select: none;
    box-shadow: 0 0 12px rgba(255, 165, 0, 0.7);
    z-index: 9;
  }
  .certificate.unlocked .lock-overlay,
  .certificate.unlocked .price-label {
    display: none;
  }
  .form-area, .unlock-section {
    margin-top: 45px;
    max-width: 400px;
    width: 90%;
    background: rgba(255, 165, 0, 0.1);
    padding: 30px 25px;
    border-radius: 15px;
    box-shadow: 0 6px 30px rgba(255,165,0,0.5);
    color: #fff;
  }
  input[type="text"], input[type="email"], input[type="file"], button {
    width: 100%;
    margin: 15px 0;
    padding: 14px 18px;
    font-size: 16px;
    border-radius: 10px;
    border: none;
    outline: none;
    font-weight: 600;
  }
  input:focus, button:focus {
    box-shadow: 0 0 16px #ffa500;
    background: rgba(255, 255, 255, 0.15);
    color: #fff;
  }
  button {
    background: linear-gradient(90deg, #ffa500, #ff8c00);
    color: #111;
    cursor: pointer;
    box-shadow: 0 5px 15px rgba(255, 140, 0, 0.9);
    font-weight: 700;
  }
  button:hover {
    background: linear-gradient(90deg, #ff8c00, #ffa500);
    box-shadow: 0 8px 20px rgba(255, 165, 0, 1);
  }
  .back-btn {
    background: #333;
    color: #ffa500;
    margin-top: 15px;
    width: auto;
    padding: 12px 28px;
    border-radius: 12px;
    font-weight: 700;
  }
  .back-btn:hover {
    background-color: #444;
    color: #ffb733;
  }
  .qr {
    display: block;
    width: 180px;
    margin: 20px auto 15px;
    border-radius: 12px;
    box-shadow: 0 0 25px rgba(255, 165, 0, 0.8);
  }
  .qr:hover { transform: scale(1.05); }
  .error {
    color: #ff6666;
    font-weight: 600;
    margin-top: 10px;
    text-shadow: 0 0 5px #ff6666;
  }
  @media(max-width: 650px) {
    .certificate {
      width: 100%;
      max-width: 320px;
      height: 180px;
    }
    .certificate img {
      height: 180px;
    }
  }
</style>
</head>
<body>

<?php if (!$isOrganizer): ?>
  <h2>Access Denied</h2>
  <p>This page is only accessible to event organizers or managers.</p>
<?php else: ?>
  <h1>Generate Certificate</h1>
  <?php if (!$selectedDesign): ?>
    <h3>Select a Certificate Design:</h3>
    <div class="certificates">
      <a href="?design=g1.jpg"><div class="certificate"><img src="g1.jpg"><div class="lock-overlay">LOCKED</div><div class="price-label">Rs. 200</div></div></a>
      <a href="?design=g3.jpg"><div class="certificate"><img src="g3.jpg"><div class="lock-overlay">LOCKED</div><div class="price-label">Rs. 299</div></div></a>
      <a href="?design=g2.jpg"><div class="certificate"><img src="g2.jpg"><div class="lock-overlay">LOCKED</div><div class="price-label">Rs. 399</div></div></a>
    </div>
  <?php else: ?>
    <h3>Selected Design:</h3>
    <div class="certificates">
      <div class="certificate <?= $isUnlocked ? 'unlocked' : '' ?>">
        <img src="<?= htmlspecialchars($selectedDesign) ?>">
        <div class="lock-overlay">LOCKED</div>
        <div class="price-label">
          <?php
          if (strpos($selectedDesign, 'g1') !== false) echo "Rs. 199";
          elseif (strpos($selectedDesign, 'g2') !== false) echo "Rs. 399";
          elseif (strpos($selectedDesign, 'g3') !== false) echo "Rs. 299";
          ?>
        </div>
      </div>
    </div>
    <a href="generate_certificates.php?clear=true"><button class="back-btn">Back / Change Design</button></a>

    <?php if (!$isUnlocked): ?>
      <div class="unlock-section">
        <h3>Pay via eSewa & Upload Proof</h3>
        <p>Scan the QR below and pay the required amount. Then upload your payment proof.</p>
        <img class="qr" src="qr.jpg" alt="QR Code for eSewa">
        <form method="POST" enctype="multipart/form-data">
          <input type="file" name="payment_proof" accept="image/*" required>
          <button type="submit">Submit Payment Proof</button>
        </form>
        <?php if (!empty($uploadError)) echo "<p class='error'>" . htmlspecialchars($uploadError) . "</p>"; ?>
      </div>
    <?php endif; ?>

    <?php if ($isUnlocked): ?>
      <div class="form-area">
        <h2>Send Certificate via Email</h2>
        <form action="send_certificate.php" method="POST">
          <input type="text" name="recipient_name" placeholder="Recipient Name" required>
          <input type="email" name="recipient_email" placeholder="Recipient Email" required>
          <input type="text" name="event_name" placeholder="Event Name" required>
          <input type="hidden" name="certificate_design" value="<?= htmlspecialchars($selectedDesign) ?>">
          <button type="submit">Send Certificate</button>
        </form>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

</body>
</html>
