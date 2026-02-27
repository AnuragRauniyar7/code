<?php
session_start();  // Start the session at the very top

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch blogs sorted by date (newest first)
$sql = "SELECT id, title, snippet, date FROM blogs ORDER BY date DESC";
$result = $conn->query($sql);

$blogs = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $blogs[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Blog - UNIVENT</title>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #7b68ee;
      --primary-dark: #5f4dc0;
      --secondary: #2d3748;
      --text-light: #2d3748;
      --bg-color: #f5f7fa;
      --card-bg: rgba(255, 255, 255, 0.9);
      --shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    * {
      margin: 0; padding: 0; box-sizing: border-box;
    }

    body {
     background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      color: var(--text-light);
      font-family: 'Outfit', sans-serif;
      padding-top: 80px;
      min-height: 100vh;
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
      color: #2a2a2a;
    }
    .nav-right {
      display: flex;
      gap: 25px;
      align-items: center;
    }
    .nav-right a {
      color: #2a2a2a;
      text-decoration: none;
      font-weight: 600;
      font-size: 1.05rem;
      border-bottom: 3px solid transparent;
      transition: all 0.3s ease;
    }
    .nav-right a:hover,
    .nav-right a.active {
      color: #7b68ee;
      border-bottom: 3px solid #7b68ee;
    }
    .profile-icon {
      width: 36px;
      height: 36px;
      background: #7b68ee;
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
    h1 {
      text-align: center;
      font-size: 2.2rem;
      margin: 30px 0 40px;
      color:rgba(255, 255, 255, 0.9);
      padding-bottom: 15px;
      border-bottom: 2px solid var(--primary);
      display: inline-block;
      margin-left: 50%;
      transform: translateX(-50%);
    }

    .blog-container {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 25px;
      padding: 0 20px;
    }

    .blog-card {
      background: var(--card-bg);
      border: none;
      border-radius: 12px;
      padding: 25px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      cursor: pointer;
      box-shadow: var(--shadow);
    }

    .blog-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 30px rgba(123, 104, 238, 0.2);
    }

    .blog-card h3 {
      font-size: 1.3rem;
      margin-bottom: 12px;
      color: var(--primary);
    }

    .blog-card p {
      font-size: 1rem;
      color: #555;
      line-height: 1.6;
      margin-bottom: 15px;
    }

    .blog-card .date {
      margin-top: 15px;
      font-size: 0.85rem;
      color: #718096;
      font-style: italic;
    }

    .blog-card a.read-more {
      color: var(--primary);
      font-weight: 600;
      margin-top: 10px;
      display: inline-block;
      text-decoration: none;
      transition: color 0.3s ease;
    }
    .blog-card a.read-more:hover {
      color: var(--primary-dark);
      text-decoration: underline;
    }

    .bio {
      text-align: center;
      margin: 60px auto 20px;
      max-width: 700px;
      font-style: italic;
      color: #666;
      padding: 15px;
      background: var(--card-bg);
      border-radius: 10px;
      box-shadow: var(--shadow);
    }

    /* Add Blog Post button styles */
    .add-blog-post-container {
      max-width: 1100px;
      margin: 40px auto 80px;
      text-align: center;
    }
    .add-blog-post {
      display: inline-block;
      padding: 12px 30px;
      background-color: var(--primary);
      color: white;
      font-weight: 600;
      font-size: 1rem;
      border-radius: 50px;
      text-decoration: none;
      transition: all 0.3s ease;
      border: none;
      cursor: pointer;
      box-shadow: 0 4px 15px rgba(123, 104, 238, 0.3);
    }
    .add-blog-post:hover {
      background-color: var(--primary-dark);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(123, 104, 238, 0.4);
    }

    @media (max-width: 600px) {
      nav {
        flex-direction: column;
        padding: 12px 20px;
      }
      nav .nav-right {
        flex-wrap: wrap;
        gap: 15px;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

<nav>
  <div class="brand">UNIVENT</div>
  <div class="nav-right">
    <a href="home_dashboard.php">Home</a>
    <a href="event_list.php">Event</a>
    <a href="contact.php">Contact</a>
    <a href="blog.php" class="active">Blog</a>
    <a href="profile.php" class="profile-icon" title="Profile">P</a>
  </div>
</nav>


<h1><i class="fas fa-book-open"></i> Latest Insights & Stories</h1>

<div class="blog-container">
  <?php foreach ($blogs as $blog): ?>
    <div class="blog-card" tabindex="0">
      <h3><?= htmlspecialchars($blog['title']) ?></h3>
      <p><?= htmlspecialchars($blog['snippet']) ?></p>
      <div class="date"><?= date("F j, Y", strtotime($blog['date'])) ?></div>
      <a href="blog_detail.php?id=<?= intval($blog['id']) ?>" class="read-more">Read More &raquo;</a>

<?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'organizer')): ?>
  <br>
  <a href="delete_blog.php?id=<?= intval($blog['id']) ?>" 
     onclick="return confirm('Are you sure you want to delete this blog post?');"
     style="color: #ff4d4d; font-weight: bold;">Delete</a>
<?php endif; ?>

    </div>
  <?php endforeach; ?>
</div>

<div class="bio">
  "Every story shared plants a seed of inspiration. At UNIVENT, your voice helps cultivate a thriving, connected campus."
</div>

<!-- Add Blog Post button for organizers only -->
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'organizer'): ?>
  <div class="add-blog-post-container">
    <a href="add_blog.php" class="add-blog-post">+ Add New Blog Post</a>
  </div>
<?php endif; ?>

</body>
</html>
