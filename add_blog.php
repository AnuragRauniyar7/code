<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = trim($_POST['title']);
  $snippet = trim($_POST['snippet']);
  $content = trim($_POST['content']);
  $author = trim($_POST['author']);
  
  // Handle image upload
  $image_path = null;
  if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/'; // Make sure this folder exists and is writable
    if (!is_dir($upload_dir)) {
      mkdir($upload_dir, 0755, true);
    }
    
    $tmp_name = $_FILES['image']['tmp_name'];
    $filename = basename($_FILES['image']['name']);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    // Validate file extension (optional, for security)
    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed_exts)) {
      $message = "Invalid image file type. Allowed types: jpg, jpeg, png, gif, webp.";
    } else {
      $new_filename = time() . '_' . preg_replace("/[^a-z0-9\._-]/", "_", strtolower($filename));
      $target_file = $upload_dir . $new_filename;

      if (move_uploaded_file($tmp_name, $target_file)) {
        $image_path = $target_file;
      } else {
        $message = "Failed to upload image.";
      }
    }
  }

  if (!$message) {
    if ($title && $snippet && $content && $author) {
      // Insert with image path
      $stmt = $conn->prepare("INSERT INTO blogs (title, snippet, content, date, author, image) VALUES (?, ?, ?, NOW(), ?, ?)");
      $stmt->bind_param("sssss", $title, $snippet, $content, $author, $image_path);
      $stmt->execute();
      $stmt->close();

      $message = "<span style='color: #bef5a6;'>Blog post added successfully!</span>";
    } else {
      $message = "<span style='color: #e76f51;'>Please fill in all fields.</span>";
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Add Blog Post - UNIVENT</title>
  <style>
    body {
      background: #0a0a0a;
      color: #d0f0a9;
      font-family: 'Outfit', sans-serif;
      max-width: 700px;
      margin: 60px auto;
      padding: 40px;
    }
    h1 {
      color: #bef5a6;
      margin-bottom: 20px;
    }
    label {
      display: block;
      margin-top: 15px;
      font-weight: bold;
    }
    input, textarea {
      width: 100%;
      padding: 10px;
      margin-top: 5px;
      background: #111;
      color: #d0f0a9;
      border: 1px solid #444;
      border-radius: 4px;
    }
    button {
      margin-top: 20px;
      background: #e76f51;
      color: #fff;
      border: none;
      padding: 12px 20px;
      border-radius: 4px;
      font-weight: bold;
      cursor: pointer;
    }
    button:hover {
      background: #c75b3a;
    }
    .message {
      margin-top: 20px;
    }
  </style>
</head>
<body>

  <h1>Add New Blog Post</h1>

  <?php if ($message): ?>
    <div class="message"><?= $message ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <label>Title:</label>
    <input type="text" name="title" required>

    <label>Snippet:</label>
    <textarea name="snippet" rows="3" required></textarea>

    <label>Full Content:</label>
    <textarea name="content" rows="8" required></textarea>

    <label>Author:</label>
    <input type="text" name="author" value="Admin" required>

    <label>Upload Image:</label>
    <input type="file" name="image" accept="image/*">

    <button type="submit">Add Post</button>
  </form>

</body>
</html>
