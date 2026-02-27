<?php
// Simple attendance sheet for organizers
session_start();

// You can add your real organizer session check here
// Example:
// if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organizer') {
//     die("Access denied. Only organizers allowed.");
// }

$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// Handle attendance update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $event_id = intval($_POST['event_id']);
    // Reset all volunteers attendance for the event to 0 first
    $conn->query("UPDATE volunteer_registrations SET present = 0 WHERE event_id = $event_id");

    if (!empty($_POST['present'])) {
        // Mark selected volunteers as present
        $present_ids = array_map('intval', $_POST['present']);
        $ids_string = implode(',', $present_ids);
        $conn->query("UPDATE volunteer_registrations SET present = 1 WHERE id IN ($ids_string)");
    }

    $message = "Attendance updated successfully!";
}

// Fetch all events for dropdown
$events_result = $conn->query("SELECT id, name, date FROM events ORDER BY date ASC");

// If event selected, fetch volunteers
$selected_event_id = $_POST['event_id'] ?? null;
$volunteers = [];
if ($selected_event_id) {
    $stmt = $conn->prepare("SELECT id, name, email, present FROM volunteer_registrations WHERE event_id = ?");
    $stmt->bind_param("i", $selected_event_id);
    $stmt->execute();
    $volunteers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Attendance Sheet - UNIVENT</title>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;600&display=swap" rel="stylesheet" />
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
    body {
      background: linear-gradient(135deg, #0f0f0f, #1f1f1f);
      color: #ffcc99;
      padding: 40px 20px;
      min-height: 100vh;
    }
    h1 {
      font-family: 'Orbitron', sans-serif;
      text-align: center;
      margin-bottom: 30px;
      text-shadow: 0 0 10px #d4a373;
    }
    form, .attendance-form {
      max-width: 700px;
      margin: 0 auto 30px auto;
      background: #1a1a1a;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 0 15px #5a3e36;
    }
    label, select {
      display: block;
      font-weight: 600;
      margin-bottom: 10px;
      font-size: 1.1rem;
      color: #ffcc99;
    }
    select {
      width: 100%;
      padding: 10px;
      border-radius: 6px;
      border: 2px solid #5a3e36;
      background: #222;
      color: #fff;
      font-size: 1rem;
      margin-bottom: 20px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
      margin-bottom: 15px;
    }
    th, td {
      border: 1px solid #5a3e36;
      padding: 10px 12px;
      text-align: left;
      font-size: 1rem;
    }
    th {
      background: #5a3e36;
      color: #fff;
      font-weight: 700;
      text-transform: uppercase;
    }
    tr:nth-child(even) {
      background: rgba(255,255,255,0.05);
    }
    input[type="checkbox"] {
      transform: scale(1.3);
      accent-color: #ffcc99;
      cursor: pointer;
    }
    button {
      background: #5a3e36;
      color: white;
      border: none;
      padding: 12px 25px;
      font-size: 1.1rem;
      font-weight: 600;
      border-radius: 8px;
      cursor: pointer;
      transition: background 0.3s ease;
      display: block;
      margin: 0 auto;
    }
    button:hover {
      background: #7a564d;
    }
    .message {
      max-width: 700px;
      margin: 20px auto;
      text-align: center;
      font-weight: 600;
      font-size: 1.2rem;
      color: #adff2f;
      text-shadow: 0 0 10px #7a564d;
    }
  </style>
</head>
<body>

<h1>Volunteer Attendance Sheet</h1>

<form method="POST" action="">
  <label for="event_id">Select Event to Manage Attendance:</label>
  <select name="event_id" id="event_id" onchange="this.form.submit()">
    <option value="">-- Select Event --</option>
    <?php while($event = $events_result->fetch_assoc()): ?>
      <option value="<?= $event['id'] ?>" <?= ($selected_event_id == $event['id']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($event['name']) ?> (<?= htmlspecialchars($event['date']) ?>)
      </option>
    <?php endwhile; ?>
  </select>
</form>

<?php if ($selected_event_id): ?>
  <?php if (count($volunteers) > 0): ?>
    <form method="POST" class="attendance-form">
      <input type="hidden" name="event_id" value="<?= $selected_event_id ?>">
      <table>
        <thead>
          <tr>
            <th>Volunteer Name</th>
            <th>Email</th>
            <th>Present</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($volunteers as $vol): ?>
            <tr>
              <td><?= htmlspecialchars($vol['name']) ?></td>
              <td><?= htmlspecialchars($vol['email']) ?></td>
              <td>
                <input type="checkbox" name="present[]" value="<?= $vol['id'] ?>" <?= $vol['present'] ? 'checked' : '' ?>>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <button type="submit">Save Attendance</button>
    </form>
  <?php else: ?>
    <p style="text-align:center; color:#ccc; margin-top: 30px;">
      No volunteers registered for this event.
    </p>
  <?php endif; ?>
<?php endif; ?>

<?php if ($message): ?>
  <div class="message"><?= $message ?></div>
<?php endif; ?>

</body>
</html>
