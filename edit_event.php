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

$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$event_id) {
    die("❌ Invalid event ID.");
}

// Fetch event and make sure it belongs to logged-in user
$stmt = $conn->prepare("SELECT * FROM univent_events WHERE id = ? AND organizer_id = ?");
$stmt->bind_param("ii", $event_id, $organizer_id);
$stmt->execute();
$result = $stmt->get_result();
$event = $result->fetch_assoc();

if (!$event) {
    die("❌ Event not found or you do not have permission to edit it.");
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_name = trim($_POST['event_name']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $event_venue = trim($_POST['event_venue']);
    $description = trim($_POST['description']);

    if (!$event_name || !$event_date || !$event_time || !$event_venue) {
        $message = "❌ Please fill in all required fields.";
    } else {
        $update = $conn->prepare("UPDATE univent_events SET event_name = ?, event_date = ?, event_time = ?, event_venue = ?, description = ? WHERE id = ? AND organizer_id = ?");
        $update->bind_param("ssssssi", $event_name, $event_date, $event_time, $event_venue, $description, $event_id, $organizer_id);

        if ($update->execute()) {
            $message = "✅ Event updated successfully!";
            // Refresh event data
            $stmt = $conn->prepare("SELECT * FROM univent_events WHERE id = ? AND organizer_id = ?");
            $stmt->bind_param("ii", $event_id, $organizer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $event = $result->fetch_assoc();
        } else {
            $message = "❌ Update failed: " . $conn->error;
        }
        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Event</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 20px; }
    input, textarea { width: 100%; padding: 10px; margin-bottom: 15px; }
    label { font-weight: bold; }
    button { padding: 10px 20px; background: #0077cc; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
    .message { margin: 15px 0; font-weight: bold; }
  </style>
</head>
<body>
  <h1>Edit Event</h1>
  <?php if ($message) echo "<p class='message'>$message</p>"; ?>

  <form method="post">
    <label>Event Name:</label>
    <input type="text" name="event_name" value="<?= htmlspecialchars($event['event_name']) ?>" required>

    <label>Event Date:</label>
    <input type="date" name="event_date" value="<?= htmlspecialchars($event['event_date']) ?>" required>

    <label>Event Time:</label>
    <input type="time" name="event_time" value="<?= htmlspecialchars($event['event_time']) ?>" required>

    <label>Event Venue:</label>
    <input type="text" name="event_venue" value="<?= htmlspecialchars($event['event_venue']) ?>" required>

    <label>Description:</label>
    <textarea name="description"><?= htmlspecialchars($event['description']) ?></textarea>

    <button type="submit">Update Event</button>
  </form>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
