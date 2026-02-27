<?php
session_start();

// Check if user is logged in and is an organizer or manager
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['organizer', 'manager'])) {
    header("Location: auth.php");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle background image upload
$bgImage = "default_bg.jpg"; // fallback background
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["bgimage"])) {
    $uploadDir = "uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $filename = time() . "_" . basename($_FILES["bgimage"]["name"]);
    $targetPath = $uploadDir . $filename;
    if (move_uploaded_file($_FILES["bgimage"]["tmp_name"], $targetPath)) {
        $bgImage = $targetPath;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Organizer Dashboard - UNIVENT</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <!-- Fonts & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  
  <style>
    * {
      margin: 0; padding: 0; box-sizing: border-box;
      font-family: 'Outfit', sans-serif;
    }
    html, body {
      height: 100%;
      background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      background-size: cover;
      background-position: center;
      background-attachment: fixed;
      background-repeat: no-repeat;
      color: #0a501e;
      overflow-x: hidden;
      animation: fadeIn 1s ease-in;
    }

    @keyframes fadeIn { from {opacity: 0;} to {opacity: 1;} }

    .container {
      max-width: 800px;
      margin: 40px auto 60px;
      padding: 35px 40px;
      background: rgba(255, 255, 255, 0.92);
      border-radius: 14px;
      box-shadow: 0 0 20px rgba(0, 80, 40, 0.2);
      text-align: center;
    }

    h1 {
      font-family: 'Orbitron', monospace;
      font-size: 2rem;
      font-weight: 900;
      margin-bottom: 10px;
      text-shadow: 0 0 8px #96c98a;
    }

    h2 {
      font-family: 'Orbitron', monospace;
      color: #0a501e;
      margin-bottom: 20px;
      animation: pulse 2s infinite alternate;
      font-weight: 900;
      letter-spacing: 1px;
    }

    @keyframes pulse {
      from { text-shadow: 0 0 5px #a1c89b; }
      to { text-shadow: 0 0 15px #82b47a; }
    }

    .description {
      font-size: 1.15rem;
      line-height: 1.6;
      color: #2b5e35;
      margin-bottom: 30px;
      font-weight: 500;
    }

    .section {
      margin-bottom: 45px;
    }

    .section-title {
      font-size: 1.6rem;
      margin-bottom: 18px;
      font-family: 'Orbitron', monospace;
      color: #0a501e;
      border-bottom: 3px dashed #b2d8b0;
      padding-bottom: 6px;
      font-weight: 900;
      letter-spacing: 1px;
    }

    .btn-group {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 18px;
    }

    .btn {
      background: #f5fff0;
      border: 2px solid #9fc89f;
      color: #0a501e;
      padding: 14px 28px;
      border-radius: 8px;
      font-weight: 700;
      transition: background 0.3s, transform 0.3s;
      text-decoration: none;
      min-width: 240px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      font-size: 1.05rem;
      box-shadow: 0 0 10px transparent;
      cursor: pointer;
    }

    .btn i {
      font-size: 1.3rem;
      color: #0a501e;
    }

    .btn:hover {
      background: #e1f5dc;
      transform: scale(1.06);
      box-shadow: 0 0 12px #a8e1a3;
    }

    .note {
      font-size: 0.9rem;
      color: #2b5e35;
      margin-top: 6px;
      font-style: italic;
    }

    .upload-form {
      margin-top: 30px;
      padding: 15px;
      background: rgba(255, 255, 255, 0.9);
      border-radius: 10px;
      box-shadow: 0 0 8px rgba(0, 80, 40, 0.15);
    }

    .upload-form input[type="file"] {
      padding: 10px;
      margin-bottom: 10px;
    }

    .upload-form input[type="submit"] {
      background: #0a501e;
      color: white;
      border: none;
      padding: 10px 18px;
      font-weight: bold;
      border-radius: 6px;
      cursor: pointer;
      transition: background 0.3s;
    }

    .upload-form input[type="submit"]:hover {
      background: #083d17;
    }

    @media (max-width: 700px) {
      .container {
        width: 90%;
        padding: 25px 20px;
      }
      .btn {
        min-width: 100%;
        font-size: 1rem;
      }
    }
  </style>
</head>
<body>

<div class="container">
  <h1>UNIVENT</h1>
  <h2>Welcome, Organizer!</h2>
  <div class="description">
    This is your control panel to manage events, volunteers, and feedback. Stay organized and power KU's most amazing experiences!
  </div>

  <div class="section">
    <div class="section-title">Manage Events</div>
    <div class="btn-group">
      <a href="create_event.php" class="btn"><i class="fas fa-calendar-plus"></i> Create Event</a>
      <a href="event_list.php" class="btn"><i class="fas fa-list"></i> View All Events</a>
      <a href="org_event_list.php" class="btn"><i class="fas fa-calendar-check"></i> My Events</a>
      <a href="org_delete_event.php" class="btn"><i class="fas fa-trash-alt"></i> Manage Events</a>
    </div>
    <div class="note">Manage and organize your events efficiently.</div>
  </div>

  <div class="section">
    <div class="section-title">Volunteer & Control</div>
    <div class="btn-group">
      <a href="org_manage_volunteer.php" class="btn"><i class="fas fa-user-cog"></i> Manage Volunteers</a>
    </div>
  </div>

  <div class="section">
    <div class="section-title"> Generate Certificates</div>
    <div class="btn-group">
      <a href="generate_certificates.php" class="btn"><i class="fas fa-certificate"></i> View All Certificates</a>
    </div>
  </div>

</body>
</html>
