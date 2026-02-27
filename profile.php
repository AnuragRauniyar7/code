<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Dummy logged-in user ID for demo; replace with real session user id
$user_id = $_SESSION['user_id'] ?? 1;

// Fetch user details
$sql = "SELECT name, email, role, created_at FROM users WHERE id = $user_id";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    die("User not found.");
}
$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Profile - UNIVENT</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
  /* Reset */
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
  }

  :root {
    --primary: #7b68ee;
    --primary-dark: #5f4dc0;
    --secondary: #2d3748;
    --accent: #f6ad55;
    --text: #2d3748;
    --light-bg: #f8fafc;
    --card-bg: rgba(255, 255, 255, 0.9);
    --shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
  }

  body {
    padding-top: 70px;
 background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
    min-height: 100vh;
    color: var(--text);
  }

  nav {
   width: 100%;
      background-color: white;
      padding: 10px 40px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: fixed;
      top: 0;
      z-index: 1000;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  }

  .brand {
    font-family: 'Orbitron', sans-serif;
    font-size: 1.8rem;
    font-weight: bold;
    color: var(--primary);
    letter-spacing: 1px;
  }

  .nav-right {
    display: flex;
    gap: 25px;
    align-items: center;
  }

  .nav-right a {
    color: var(--secondary);
    text-decoration: none;
    font-weight: 500;
    font-size: 1rem;
    padding: 8px 0;
    position: relative;
    transition: all 0.3s ease;
  }

  .nav-right a::after {
    content: '';
    position: absolute;
    width: 0;
    height: 3px;
    bottom: 0;
    left: 0;
    background-color: var(--primary);
    transition: width 0.3s ease;
  }

  .nav-right a:hover::after,
  .nav-right a.active::after {
    width: 100%;
  }

  .nav-right a:hover,
  .nav-right a.active {
    color: var(--primary);
  }

  .profile-icon {
    width: 36px;
    height: 36px;
    background: var(--primary);
    border-radius: 50%;
    text-align: center;
    line-height: 36px;
    font-size: 16px;
    color: white;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  }

  .profile-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
  }

  /* Profile Container */
  .container {
    max-width: 700px;
    margin: 60px auto 60px;
    background-color: rgba(255, 255, 255, 0.9);
    padding: 40px 30px;
    border-radius: 12px;
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
  }

  h1 {
    font-size: 2.2rem;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 15px;
    color: #2a2a2a;
    padding-bottom: 10px;
    border-bottom: 2px solid #7b68ee;
  }

  .profile-field {
    margin-bottom: 25px;
  }

  .profile-field {
    margin-bottom: 25px;
  }

  .profile-field label {
    font-weight: 600;
    color: #555;
    display: block;
    margin-bottom: 8px;
  }

  .profile-field p {
    font-size: 1.1rem;
    color: #333;
    margin: 0;
    padding: 8px 0;
  }

  .status {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: #4CAF50;
    margin-right: 8px;
  }

  /* Action buttons */
  .actions {
    margin-top: 30px;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
  }

  .btn {
    cursor: pointer;
    padding: 10px 18px;
    background-color: #5c3a21;
    border-radius: 8px;
    color: white;
    font-weight: 600;
    text-align: center;
    border: none;
    font-size: 1rem;
    transition: background-color 0.3s ease;
  }

  .btn:hover {
    background-color: #814d2b;
  }

  /* Logout Button */
  .logout {
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid #eee;
    text-align: center;
  }

  .logout a {
    display: inline-block;
    padding: 10px 25px;
    background-color: #7b68ee;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: 500;
    transition: background-color 0.3s ease;
  }

  .logout a:hover {
    background-color: #5f4dc0;
  }

  /* Stats */
  .stats {
    display: flex;
    justify-content: space-around;
    margin: 30px 0;
    text-align: center;
  }

  .stat-item {
    padding: 0 15px;
  }

  .stat-value {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--primary);
    line-height: 1.2;
  }

  .stat-label {
    font-size: 0.85rem;
    color: #718096;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 5px;
  }

  /* Responsive Design */
  @media (max-width: 768px) {
    .container {
      padding: 20px 15px;
      margin: 50px 15px;
    }
    
    h1 {
      font-size: 1.8rem;
    }
  }
</style>
<script>
  // Show/hide edit forms
  function toggleEdit(formId) {
    const form = document.getElementById(formId);
    if (form.style.display === "block") {
      form.style.display = "none";
    } else {
      form.style.display = "block";
      // scroll into view
      form.scrollIntoView({behavior: "smooth"});
    }
  }
</script>
</head>
<body>

<!-- Navigation Bar -->
<nav>
  <div class="brand">UNIVENT</div>
  <div class="nav-right">
    <a href="home_dashboard.php" class="<?= ($currentPage ?? '') == 'home_dashboard.php' ? 'active' : '' ?>">Home</a>
    <a href="event_list.php" class="<?= ($currentPage ?? '') == 'event_list.php' ? 'active' : '' ?>">Event</a>
    <a href="contact.php" class="<?= ($currentPage ?? '') == 'contact.php' ? 'active' : '' ?>">Contact</a>
    <a href="blog.php" class="<?= ($currentPage ?? '') == 'blog.php' ? 'active' : '' ?>">Blog</a>
    <a href="profile.php" class="<?= ($currentPage ?? '') == 'profile.php' ? 'active' : '' ?>">
      <div class="profile-icon" title="Profile">P</div>
    </a>
  </div>
</nav>

<!-- Profile Content -->
<div class="container">
  <h1>
    <i class="fas fa-user-circle"></i>
    My Profile
  </h1>

  <div class="profile-field">
    <label>Name</label>
    <p><?= htmlspecialchars($user['name']) ?></p>
  </div>

  <div class="profile-field">
    <label>Email</label>
    <p><?= htmlspecialchars($user['email']) ?></p>
  </div>

  <div class="profile-field">
    <label>Role</label>
    <p><?= ucfirst(htmlspecialchars($user['role'])) ?></p>
  </div>

  <div class="profile-field">
    <label>Status</label>
    <p><span class="status"></span> Online</p>
  </div>

  <div class="profile-field">
    <label>Member Since</label>
    <p><?= date("F j, Y", strtotime($user['created_at'])) ?></p>
  </div>

  <div class="logout">
    <a href="logout.php">
      <i class="fas fa-sign-out-alt"></i> Logout
    </a>
  </div>
</div>

</body>
</html>