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

// Fetch achievements
$sql = "SELECT * FROM achievements ORDER BY awarded_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>UNIVENT Achievements</title>
  <style>
    body {
        margin: 0;
        font-family: 'Segoe UI', sans-serif;
        background-color: #2f6b3f;
        color: #e0f3d5;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding-top: 100px;
        min-height: 100vh;
    }
    header {
        position: fixed;
        top: 20px;
        left: 30px;
        font-size: 2rem;
        font-weight: bold;
        color: #c0eec0;
        animation: fadeInSlide 1s ease-in-out forwards;
        opacity: 0;
    }
    @keyframes fadeInSlide {
        from { opacity: 0; transform: translateX(-30px); }
        to { opacity: 1; transform: translateX(0); }
    }
    h1 {
        text-align: center;
        margin-bottom: 40px;
        font-size: 2rem;
    }
    .badge-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 20px;
        width: 90%;
        max-width: 1000px;
        animation: fadeInUp 1s ease;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .badge-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid #c3e7b7;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        transition: transform 0.3s ease;
    }
    .badge-card:hover {
        transform: scale(1.03);
    }
    .badge-card img {
        width: 80px;
        height: 80px;
        object-fit: contain;
        margin-bottom: 12px;
        filter: drop-shadow(0 0 5px #9bd089);
    }
    .badge-title {
        font-size: 1.3rem;
        font-weight: bold;
        color: #f0ffdc;
    }
    .badge-user {
        font-size: 1rem;
        color: #d5f5bc;
        margin: 5px 0;
    }
    .badge-description {
        font-size: 0.95rem;
        color: #e5ffe0;
    }
    .badge-time {
        margin-top: 10px;
        font-size: 0.8rem;
        color: #b8d5a1;
    }
  </style>
</head>
<body>

<header>UNIVENT</header>
<h1>Volunteer Achievements & Badges</h1>

<div class="badge-container">
<?php
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $iconPath = "uploads/badges/" . htmlspecialchars($row['badge_icon']);
        echo '<div class="badge-card">';
        echo '<img src="' . $iconPath . '" alt="Badge Icon">';
        echo '<div class="badge-title">' . htmlspecialchars($row['badge_title']) . '</div>';
        echo '<div class="badge-user">Awarded to: ' . htmlspecialchars($row['user_name']) . '</div>';
        echo '<div class="badge-description">' . htmlspecialchars($row['description']) . '</div>';
        echo '<div class="badge-time">Date: ' . date('F j, Y', strtotime($row['awarded_at'])) . '</div>';
        echo '</div>';
    }
} else {
    echo "<p style='text-align:center; font-size:1.2rem;'>No achievements yet.</p>";
}
?>
</div>

</body>
</html>
