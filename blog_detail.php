<?php
// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$blog_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($blog_id <= 0) {
  die("Invalid blog post ID.");
}

$stmt = $conn->prepare("SELECT title, content, date, author, image FROM blogs WHERE id = ?");
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  die("Blog post not found.");
}

$blog = $result->fetch_assoc();

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($blog['title']) ?> - UNIVENT Blog</title>
  <style>
    body {
      background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      color: #d0f0a9;
      font-family: 'Outfit', sans-serif;
      max-width: 900px;
      margin: 60px auto;
      padding: 40px;
      line-height: 1.6;
    }
    h1 {
      color: #bef5a6;
      margin-bottom: 20px;
    }
    .meta {
      font-style: italic;
      color: #a5d68c;
      margin-bottom: 30px;
    }
    .content {
      white-space: pre-wrap;
      font-size: 1.1rem;
    }
    .blog-image {
      max-width: 100%;
      margin-bottom: 30px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.7);
    }
    a.back {
      display: inline-block;
      margin-top: 40px;
      color: #e76f51;
      font-weight: 600;
      text-decoration: none;
    }
    a.back:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

  <h1><?= htmlspecialchars($blog['title']) ?></h1>
  <div class="meta">
    By <?= htmlspecialchars($blog['author']) ?> | <?= date("F j, Y", strtotime($blog['date'])) ?>
  </div>

  <?php if (!empty($blog['image'])): ?>
    <img src="<?= htmlspecialchars($blog['image']) ?>" alt="Blog Image" class="blog-image">
  <?php endif; ?>

  <div class="content">
    <?= nl2br(htmlspecialchars($blog['content'])) ?>
  </div>

  <a href="blog.php" class="back">&laquo; Back to Blog</a>

</body>
</html>
