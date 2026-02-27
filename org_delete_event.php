<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);


$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ✅ Get the logged-in organizer/admin ID
$organizer_id = $_SESSION['user_id'];

$msg = "";
$error = "";

// Handle edit or delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $id = intval($_POST['id'] ?? 0);

  if ($action === 'delete' && $id > 0) {
    // ✅ Delete only if event belongs to this organizer
    $stmt = $conn->prepare("DELETE FROM univent_events WHERE id = ? AND organizer_id = ?");
    $stmt->bind_param("ii", $id, $organizer_id);
    if ($stmt->execute()) {
      header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode("Event deleted successfully."));
      exit();
    } else {
      $error = "Failed to delete event.";
    }
    $stmt->close();
  } elseif ($action === 'edit' && $id > 0) {
    $name = trim($_POST['event_name'] ?? '');
    $venue = trim($_POST['event_venue'] ?? '');
    $date = $_POST['event_date'] ?? '';

    if (!$name || !$venue || !$date) {
      $error = "All fields are required.";
    } else {
      $stmt = $conn->prepare("UPDATE univent_events SET event_name=?, event_venue=?, event_date=? WHERE id=? AND organizer_id=?");
      $stmt->bind_param("sssii", $name, $venue, $date, $id, $organizer_id);
      if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode("Event updated successfully."));
        exit();
      } else {
        $error = "Failed to update event.";
      }
      $stmt->close();
    }
  }
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];
if (isset($_GET['error'])) $error = $_GET['error'];

// ✅ Only fetch this organizer's events
$stmt = $conn->prepare("SELECT * FROM univent_events WHERE organizer_id = ? ORDER BY event_date ASC");
$stmt->bind_param("i", $organizer_id);
$stmt->execute();
$result = $stmt->get_result();
$events = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Manage Events - UNIVENT</title>
<style>
  /* Header container */
  .header-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 0 20px;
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
  
  /* Base styling */
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
    margin: 0; padding: 20px;
    color: #222;
  }
  h1 {
    text-align: center;
    margin-bottom: 24px;
    color: #007BFF;
    letter-spacing: 1.1px;
  }
  .container {
    max-width: 960px;
    margin: 0 auto;
    background: #fff;
    padding: 32px 40px;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.1);
  }
  table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 10px;
    margin-top: 12px;
  }
  thead tr th {
    background-color: #007BFF;
    color: #fff;
    font-weight: 600;
    text-align: left;
    padding: 14px 18px;
    border-radius: 8px 8px 0 0;
    user-select: none;
  }
  tbody tr {
    background-color: #fefefe;
    box-shadow: 0 2px 6px rgb(0 0 0 / 0.07);
    transition: background-color 0.3s ease;
    border-radius: 8px;
  }
  tbody tr:hover {
    background-color: #e6f0ff;
  }
  td {
    padding: 14px 18px;
    vertical-align: middle;
    border: none;
  }
  .actions {
    white-space: nowrap;
  }

  /* Buttons */
  .actions button {
    margin-right: 10px;
    padding: 8px 16px;
    font-weight: 600;
    font-size: 15px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    color: white;
    box-shadow: 0 3px 6px rgb(0 0 0 / 0.12);
    transition: background-color 0.25s ease;
    user-select: none;
  }
  .edit-btn {
    background-color: #f0ad4e;
  }
  .edit-btn:hover {
    background-color: #ec971f;
  }
  .delete-btn {
    background-color: #d9534f;
  }
  .delete-btn:hover {
    background-color: #c9302c;
  }
  .save-btn {
    background-color: #5cb85c;
  }
  .save-btn:hover {
    background-color: #449d44;
  }
  .cancel-btn {
    background-color: #6c757d;
  }
  .cancel-btn:hover {
    background-color: #5a6268;
  }

  /* Inputs in edit form */
  form.edit-form input[type="text"],
  form.edit-form input[type="date"] {
    width: 95%;
    padding: 8px 12px;
    font-size: 15px;
    margin-bottom: 6px;
    border: 1.5px solid #ccc;
    border-radius: 6px;
    transition: border-color 0.3s ease;
  }
  form.edit-form input[type="text"]:focus,
  form.edit-form input[type="date"]:focus {
    border-color: #007BFF;
    outline: none;
  }

  /* Message boxes */
  .message {
    padding: 14px 20px;
    border-radius: 8px;
    margin-bottom: 28px;
    font-weight: 700;
    font-size: 1.1rem;
    opacity: 1;
    transition: opacity 0.6s ease;
  }
  .success {
    background-color: #d4edda;
    color: #155724;
    border: 1.5px solid #c3e6cb;
  }
  .error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1.5px solid #f5c6cb;
  }

  /* Responsive */
  @media (max-width: 700px) {
    table, thead, tbody, th, td, tr {
      display: block;
    }
    thead tr {
      display: none;
    }
    tbody tr {
      margin-bottom: 24px;
      background: #fff;
      box-shadow: 0 3px 12px rgb(0 0 0 / 0.06);
      border-radius: 10px;
      padding: 16px;
    }
    tbody tr td {
      padding-left: 50%;
      position: relative;
      border: none;
      text-align: left;
      font-size: 15px;
    }
    tbody tr td::before {
      position: absolute;
      top: 50%;
      left: 18px;
      width: 40%;
      white-space: nowrap;
      font-weight: 700;
      transform: translateY(-50%);
      color: #555;
    }
    tbody tr td:nth-of-type(1)::before { content: "Name"; }
    tbody tr td:nth-of-type(2)::before { content: "Venue"; }
    tbody tr td:nth-of-type(3)::before { content: "Date"; }
    tbody tr td:nth-of-type(4)::before { content: "Actions"; }
    .actions button {
      margin: 6px 0;
      width: 100%;
    }
  }
</style>

<script>
  function toggleEditRow(id) {
    const displayRow = document.getElementById('display-' + id);
    const editRow = document.getElementById('edit-' + id);
    if (displayRow.style.display === 'none') {
      displayRow.style.display = '';
      editRow.style.display = 'none';
    } else {
      displayRow.style.display = 'none';
      editRow.style.display = '';
    }
  }

  function confirmDelete(eventName) {
    return confirm(`Are you sure you want to delete the event "${eventName}"? This action cannot be undone.`);
  }

  // Success message fade out after 5 seconds
  window.onload = function() {
    const successMsg = document.querySelector('.message.success');
    if (successMsg) {
      setTimeout(() => {
        successMsg.style.opacity = '0';
        setTimeout(() => successMsg.style.display = 'none', 600);
      }, 5000);
    }
  }
</script>
</head>
<body>

<div class="header-container">
  <a href="organizer_dashboard.php" class="dashboard-btn">
    <i class="fas fa-arrow-left"></i> Back to Dashboard
  </a>
  <h1>Manage Events</h1>
  <div style="width: 150px;"></div> <!-- Spacer for alignment -->
</div>

<div class="container">

  <?php if($msg): ?>
    <div class="message success"><?=htmlspecialchars($msg)?></div>
  <?php endif; ?>
  <?php if($error): ?>
    <div class="message error"><?=htmlspecialchars($error)?></div>
  <?php endif; ?>

  <?php if(empty($events)): ?>
    <p>No events found.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Venue</th>
          <th>Date</th>
          <th class="actions">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($events as $event): ?>
        <tr id="display-<?= $event['id'] ?>">
          <td><?= htmlspecialchars($event['event_name']) ?></td>
          <td><?= htmlspecialchars($event['event_venue']) ?></td>
          <td><?= htmlspecialchars($event['event_date']) ?></td>
          <td class="actions">
            <button class="edit-btn" onclick="toggleEditRow(<?= $event['id'] ?>)">Edit</button>

            <form method="post" style="display:inline;" onsubmit="return confirmDelete('<?= htmlspecialchars(addslashes($event['event_name'])) ?>');">
              <input type="hidden" name="id" value="<?= $event['id'] ?>" />
              <input type="hidden" name="action" value="delete" />
              <button type="submit" class="delete-btn">Delete</button>
            </form>
          </td>
        </tr>

        <!-- Edit form row -->
        <tr id="edit-<?= $event['id'] ?>" style="display:none; background:#fffbe6;">
          <form method="post" class="edit-form">
            <td><input type="text" name="event_name" value="<?= htmlspecialchars($event['event_name']) ?>" required /></td>
            <td><input type="text" name="event_venue" value="<?= htmlspecialchars($event['event_venue']) ?>" required /></td>
            <td><input type="date" name="event_date" value="<?= htmlspecialchars($event['event_date']) ?>" required /></td>
            <td class="actions">
              <input type="hidden" name="id" value="<?= $event['id'] ?>" />
              <input type="hidden" name="action" value="edit" />
              <button type="submit" class="save-btn">Save</button>
              <button type="button" class="cancel-btn" onclick="toggleEditRow(<?= $event['id'] ?>)">Cancel</button>
            </td>
          </form>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

</div>

</body>
</html>
