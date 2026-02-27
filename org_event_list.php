<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);


$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("❌ Connection failed: " . $conn->connect_error);

$organizer_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM univent_events WHERE organizer_id = ? ORDER BY event_date DESC");
$stmt->bind_param("i", $organizer_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>My Events | UNIVENT</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    body {
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      padding: 40px 20px;
      max-width: 900px;
      margin: auto;
    }
    .header-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 40px;
    }
    h1 {
      text-align: center;
      margin: 0 auto;
      color: #ffffffff;
      flex-grow: 1;
    }
    .dashboard-btn {
      background: #3498db;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      text-decoration: none;
      font-weight: bold;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: background 0.3s;
    }
    .dashboard-btn:hover {
      background: #2980b9;
      text-decoration: none;
    }
    .event {
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .event-title {
      font-size: 1.5em;
      font-weight: bold;
      color: #0055aa;
      margin-bottom: 10px;
    }
    .event-date {
      color: #555;
      margin-bottom: 8px;
    }
    .event-venue {
      color: #333;
      margin-bottom: 12px;
    }
    .event-description {
      color: #444;
      line-height: 1.5;
    }
    .no-events {
      text-align: center;
      color: #999;
      font-size: 1.2em;
    }
    .edit-button {
      display: inline-block;
      margin-top: 12px;
      padding: 8px 14px;
      background: #0077cc;
      color: #fff;
      text-decoration: none;
      border-radius: 6px;
      font-weight: bold;
      transition: background 0.3s;
    }
    .edit-button:hover {
      background: #005fa3;
    }
  </style>
</head>
<body>
  <div class="header-container">
    <a href="organizer_dashboard.php" class="dashboard-btn">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
    <h1>My Events</h1>
    <div style="width: 150px;"></div> <!-- Spacer for alignment -->
  </div>

  <?php if ($result->num_rows > 0): ?>
    <?php while ($event = $result->fetch_assoc()): ?>
      <div class="event">
        <div class="event-title"><?= htmlspecialchars($event['event_name']) ?></div>
        <div class="event-date">
          <?= htmlspecialchars($event['event_date']) ?> at <?= htmlspecialchars($event['event_time']) ?>
        </div>
        <div class="event-venue">Venue: <?= htmlspecialchars($event['event_venue']) ?></div>
        <?php if (!empty($event['description'])): ?>
          <div class="event-description"><?= nl2br(htmlspecialchars($event['description'])) ?></div>
        <?php endif; ?>

        <!-- ✅ Edit button -->
        <a class="edit-button" href="edit_event.php?id=<?= urlencode($event['id']) ?>">Edit Event</a>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p class="no-events">No events found for you.</p>
  <?php endif; ?>

  <?php
    $stmt->close();
    $conn->close();
  ?>
</body>
</html>
