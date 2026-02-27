<?php
// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch manager-defined package
$packageDetails = "";
$pkgResult = $conn->query("SELECT details FROM convocation_packages LIMIT 1");
if ($pkgResult && $pkgResult->num_rows > 0) {
    $pkg = $pkgResult->fetch_assoc();
    $packageDetails = $pkg['details'];
}

// CONTROL REGISTRATION STATUS HERE
$registrationOpen = false;  // Change to true to open registration

$successMsg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && $registrationOpen) {
    $name = htmlspecialchars(trim($_POST["name"]));
    $email = htmlspecialchars(trim($_POST["email"]));
    $role = isset($_POST["role"]) ? $_POST["role"] : "";

    $stmt = $conn->prepare("INSERT INTO convocation_volunteers (full_name, email, roles, package) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $role, $packageDetails);
    if ($stmt->execute()) {
        $successMsg = " Thank you for registering as a convocation volunteer!";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>UNIVENT Convocation Volunteers</title>
  <style>
    body {
      margin: 0;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background: #f4e0e0de;
       background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      padding-top: 60px;
      min-height: 100vh;
    }

    header {
      position: fixed;
      top: 15px;
      left: 20px;
      font-size: 2rem;
      font-weight: bold;
      color:rgba(241, 233, 229, 0.74);
      user-select: none;
      text-shadow: 0 0 8pxrgb(44, 14, 0);
    }

    .container {
      max-width: 600px;
      margin: auto;
      background: #111;
      padding: 25px 30px;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(160, 82, 45, 0.3);
      color: #fff;
    }

    h1 {
      text-align: center;
      margin-bottom: 20px;
      font-weight: 700;
      color: #f2e6e1ff;
    }

    label {
      font-weight: 600;
      display: block;
      margin: 10px 0 6px;
      cursor: pointer;
      user-select: none;
    }

    input[type="text"],
    input[type="email"] {
      width: 100%;
      padding: 8px 10px;
      border-radius: 6px;
      border: 1px solid #555;
      font-size: 0.95rem;
      background-color: #000;
      color: #f6dfd4ff;
    }

    input[type="text"]:focus,
    input[type="email"]:focus {
      border-color: #d4d1d0ff;
      outline: none;
      box-shadow: 0 0 6px #e5e1dfff;
    }

    .checkbox-group {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 15px;
      margin-top: 8px;
    }

    .checkbox-group.hidden {
      display: none;
    }

    .checkbox-group label {
      font-weight: normal;
      background: #222;
      border-radius: 16px;
      padding: 6px 12px;
      cursor: pointer;
      border: 1px solid #e6d3d3ff;
      font-size: 0.9rem;
      user-select: none;
      color: rgba(247, 243, 241, 1);
    }

    .checkbox-group label:hover {
      background: #333;
    }

    .checkbox-group input[type="radio"] {
      margin-right: 6px;
    }

    input[type="submit"] {
      background: #fbede7ff;
      color: #fff;
      border: none;
      padding: 10px 20px;
      font-size: 1rem;
      border-radius: 8px;
      cursor: pointer;
      transition: background 0.3s;
      margin-top: 10px;
      display: block;
      width: 100%;
      font-weight: bold;
    }

    input[type="submit"]:hover {
      background: #fffdfaff;
    }

    .success {
      text-align: center;
      color: #ece3d7ff;
      font-size: 1.1rem;
      margin-bottom: 18px;
      font-weight: 600;
    }

    .package-box {
      background-color: #111;
      padding: 12px 15px;
      border-radius: 10px;
      margin: 12px 0 20px;
      border: 1px dashed #cec9c7ff;
      font-weight: 600;
      color: #dcd7d4ff;
      font-size: 0.9rem;
      user-select: none;
    }

    .package-box.hidden {
      display: none;
    }

    .bio {
      margin-top: 30px;
      background: #1c1c1c;
      padding: 15px 20px;
      border-radius: 10px;
      text-align: center;
      font-style: italic;
      color: #d2b48c;
      font-size: 0.9rem;
      box-shadow: 0 0 8px rgba(160, 82, 45, 0.2);
    }

    .notice {
      background-color: #a0522d;
      padding: 15px 20px;
      border-radius: 12px;
      margin-bottom: 20px;
      font-weight: 700;
      text-align: center;
      color: #fff;
      box-shadow: 0 0 12px rgba(160, 82, 45, 0.6);
      user-select: none;
    }
  </style>
  <script>
    function toggleRoles() {
      const rolesGroup = document.getElementById('rolesCheckboxGroup');
      rolesGroup.classList.toggle('hidden');
    }

    function togglePackage() {
      const packageBox = document.getElementById('packageBox');
      packageBox.classList.toggle('hidden');
    }
  </script>
</head>
<body>

<div class="container">
  <h1>Convocation Volunteer Registration</h1>

  <?php if (!$registrationOpen): ?>
    <div class="notice">
      🚧 Registration is currently <strong>Coming Soon</strong>. Please check back later!
    </div>
  <?php elseif ($successMsg): ?>
    <div class="success"><?= $successMsg ?></div>
  <?php else: ?>
    <form method="POST">
      <label for="name">Full Name:</label>
      <input type="text" name="name" id="name" required />

      <label for="email">Email:</label>
      <input type="email" name="email" id="email" required />

      <label onclick="toggleRoles()">Roles &#9662;</label>
      <div class="checkbox-group hidden" id="rolesCheckboxGroup">
        <label><input type="radio" name="role" value="Seat Management" required /> Seat Management</label>
        <label><input type="radio" name="role" value="Planning" /> Planning</label>
        <label><input type="radio" name="role" value="Parking" /> Parking</label>
        <label><input type="radio" name="role" value="Water Supply" /> Water Supply</label>
        <label><input type="radio" name="role" value="Stage Setup" /> Stage Setup</label>
        <label><input type="radio" name="role" value="Security" /> Security</label>
        <label><input type="radio" name="role" value="Hospitality" /> Hospitality</label>
        <label><input type="radio" name="role" value="Guest Handling" /> Guest Handling</label>
      </div>

      <?php if ($packageDetails): ?>
        <label onclick="togglePackage()">Package &#9662;</label>
        <div class="package-box hidden" id="packageBox"><?= htmlspecialchars($packageDetails) ?></div>
      <?php endif; ?>

      <input type="submit" value="Register as Volunteer" />
    </form>
  <?php endif; ?>

  <div class="bio">
     Convocation is more than ceremony—it's a celebration of dedication. Volunteering helps create unforgettable moments for everyone involved. Thank you for being part of this legacy!
  </div>
</div>

</body>
</html>
