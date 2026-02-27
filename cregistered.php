<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all registrations
$sql = "SELECT * FROM convocation_volunteers ORDER BY id DESC";
$result = $conn->query($sql);
$volunteers = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $volunteers[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registered Volunteers</title>
  <style>
    body {
      margin: 0;
      font-family: "Segoe UI", sans-serif;
      background: #000;
      color: #f0f0f0;
      padding: 60px 20px 40px;
    }

    header {
      position: fixed;
      top: 20px;
      left: 25px;
      font-size: 1.8rem;
      font-weight: bold;
      color: #00ffcc;
      text-shadow: 1px 1px 3px #0ff;
      z-index: 10;
      user-select: none;
    }

    h1 {
      text-align: center;
      color: #ffffff;
      margin-bottom: 40px;
    }

    .volunteer-list {
      max-width: 700px;
      margin: auto;
    }

    .volunteer-name {
      background: #222;
      color: #00ffcc;
      padding: 14px 20px;
      margin: 12px 0;
      border: none;
      width: 100%;
      text-align: left;
      font-size: 1.05rem;
      font-weight: 500;
      border-radius: 10px;
      cursor: pointer;
      transition: background 0.3s, transform 0.2s;
      border: 1px solid #00ffcc40;
    }

    .volunteer-name:hover {
      background: #333;
      transform: translateY(-2px);
    }

    .details {
      max-height: 0;
      overflow: hidden;
      transition: max-height 0.5s ease, padding 0.5s ease;
      background: #111;
      border-left: 4px solid #00ffcc;
      border-radius: 0 0 10px 10px;
      margin-bottom: 10px;
      padding: 0 20px;
      color: #ddd;
      box-shadow: 0 0 10px rgba(0,255,204,0.1);
    }

    .details.open {
      max-height: 500px;
      padding: 15px 20px;
    }

    .details p {
      margin: 8px 0;
      font-size: 0.95rem;
    }

    .label {
      font-weight: bold;
      color: #00ffcc;
    }

    .no-data {
      text-align: center;
      font-style: italic;
      color: #aaa;
      margin-top: 50px;
    }

    @media screen and (max-width: 600px) {
      .volunteer-name {
        font-size: 1rem;
        padding: 12px 16px;
      }

      .details p {
        font-size: 0.9rem;
      }
    }
  </style>
</head>
<body>


<h1>Registered Convocation Volunteers</h1>

<div class="volunteer-list">
  <?php if (count($volunteers) > 0): ?>
    <?php foreach ($volunteers as $volunteer): ?>
      <button class="volunteer-name" onclick="toggleDetails('details-<?= $volunteer['id'] ?>')">
        <?= htmlspecialchars($volunteer['full_name']) ?>
      </button>
      <div class="details" id="details-<?= $volunteer['id'] ?>">
        <p><span class="label">Email:</span> <?= htmlspecialchars($volunteer['email']) ?></p>
        <p><span class="label">Phone:</span> <?= htmlspecialchars($volunteer['phone']) ?></p>
        <p><span class="label">Role:</span> <?= htmlspecialchars($volunteer['roles']) ?></p>
        <p><span class="label">Package:</span> <?= nl2br(htmlspecialchars($volunteer['package'])) ?></p>
        <p><span class="label">Registered At:</span> <?= date("F j, Y - g:i A", strtotime($volunteer['created_at'] ?? '')) ?></p>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="no-data">No registrations found yet.</div>
  <?php endif; ?>
</div>

<script>
  function toggleDetails(id) {
    const box = document.getElementById(id);
    box.classList.toggle('open');
  }
</script>

</body>
</html>

<?php $conn->close(); ?>
