<?php
session_start();

// Optional: check if user is admin
// if ($_SESSION['role'] !== 'admin') {
//   die("Access denied.");
// }

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle update for attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_attendance'])) {
    $id = intval($_POST['id']);
    $present = isset($_POST['present']) ? 1 : 0;

    $stmt = $conn->prepare("UPDATE volunteer_registrations SET present = ? WHERE id = ?");
    $stmt->bind_param("ii", $present, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ✅ SELECT ALL volunteers without filtering by organizer
$query = "
    SELECT vr.id, vr.name, vr.email, vr.present, vr.registered_at, vr.reason, e.title AS event_name
    FROM volunteer_registrations vr
    JOIN events e ON vr.event_id = e.id
    ORDER BY vr.registered_at DESC
";

$result = $conn->query($query);
$volunteers = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>All Volunteers - UNIVENT</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f0f4f8;
      padding: 30px;
      color: #333;
    }

    .container {
      max-width: 1100px;
      margin: 0 auto;
      background: #fff;
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    }

    h1 {
      text-align: center;
      color: #007BFF;
      margin-bottom: 28px;
      font-size: 28px;
    }

    table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0 12px;
    }

    thead th {
      background: #007BFF;
      color: white;
      padding: 14px 16px;
      border-radius: 6px 6px 0 0;
      text-align: left;
    }

    tbody tr {
      background: #fefefe;
      box-shadow: 0 2px 6px rgba(0,0,0,0.05);
      border-radius: 8px;
    }

    tbody td {
      padding: 14px 16px;
      vertical-align: middle;
    }

    form {
      display: inline-block;
    }

    button {
      padding: 6px 12px;
      border: none;
      border-radius: 6px;
      font-weight: bold;
      cursor: pointer;
      color: white;
      transition: background-color 0.3s ease;
    }

    .btn-save {
      background-color: #28a745;
    }

    .btn-save:hover {
      background-color: #218838;
    }

    .checkbox {
      width: 18px;
      height: 18px;
    }

    @media (max-width: 768px) {
      table, thead, tbody, tr, td, th {
        display: block;
      }
      thead {
        display: none;
      }
      tbody tr {
        margin-bottom: 20px;
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
      }
      tbody td {
        padding-left: 50%;
        position: relative;
      }
      tbody td::before {
        position: absolute;
        left: 16px;
        font-weight: bold;
        color: #555;
        width: 45%;
        white-space: nowrap;
      }
      td:nth-of-type(1)::before { content: "Name"; }
      td:nth-of-type(2)::before { content: "Email"; }
      td:nth-of-type(3)::before { content: "Event"; }
      td:nth-of-type(4)::before { content: "Present"; }
      td:nth-of-type(5)::before { content: "Reason"; }
      td:nth-of-type(6)::before { content: "Action"; }
    }
  </style>
</head>
<body>

<div class="container">
  <h1>All Volunteers</h1>

  <?php if (empty($volunteers)): ?>
    <p>No volunteer registrations found.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Event</th>
          <th>Present</th>
          <th>Reason</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($volunteers as $v): ?>
          <tr>
            <td><?= htmlspecialchars($v['name']) ?></td>
            <td><?= htmlspecialchars($v['email']) ?></td>
            <td><?= htmlspecialchars($v['event_name']) ?></td>
            <td>
              <form method="POST">
                <input type="hidden" name="id" value="<?= $v['id'] ?>">
                <input type="checkbox" class="checkbox" name="present" <?= $v['present'] ? 'checked' : '' ?> />
            </td>
            <td><?= htmlspecialchars($v['reason']) ?></td>
            <td>
                <button type="submit" name="update_attendance" class="btn-save">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

</body>
</html>
