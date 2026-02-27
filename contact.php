<?php
// Contact form backend handler

$success = "";
$error = "";

// Replace with your own DB connection details
$servername = "localhost";
$username = "root";
$password = "";  // your DB password
$dbname = "univent";  // YOUR DATABASE NAME

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  // Get and sanitize input
  $name = trim($_POST["name"]);
  $email = trim($_POST["email"]);
  $message = trim($_POST["message"]);

  if (!empty($name) && !empty($email) && !empty($message)) {
    // Create DB connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
      $error = "Database connection failed: " . $conn->connect_error;
    } else {
      // Make sure you have the `contact_messages` table created
      $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
      $stmt->bind_param("sss", $name, $email, $message);

      if ($stmt->execute()) {
        $success = "Thank you! Your message has been sent.";
      } else {
        $error = "Something went wrong. Please try again.";
      }

      $stmt->close();
      $conn->close();
    }
  } else {
    $error = "Please fill in all fields.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Contact Us | UNIVENT</title>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      font-family: 'Outfit', sans-serif;
     background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      color: #fff;
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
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
      color: #e76f51;
      border-bottom: 3px solid #e76f51;
    }
    .profile-icon {
      width: 32px;
      height: 32px;
      background: #00796B;
      border-radius: 50%;
      text-align: center;
      line-height: 32px;
      font-size: 16px;
      color: white;
      font-weight: bold;
      cursor: pointer;
    }

    .contact-container {
      padding: 150px 40px 40px;
      max-width: 800px;
      margin: 0 auto;
      text-align: center;
    }

    .contact-card {
      max-width: 400px;
      margin: 0 auto 50px;
      background: rgba(255, 255, 255, 0.12);
      padding: 30px 25px;
      border-radius: 15px;
      backdrop-filter: blur(10px);
      box-shadow: 0 0 15px rgba(0,0,0,0.5);
    }

    .contact-card h1 {
      font-size: 2.5rem;
      margin-bottom: 20px;
      color: #b2a52d;
    }

    .contact-card p {
      font-size: 1.05rem;
      margin-bottom: 30px;
      line-height: 1.4;
      color: #ddd;
    }

    .contact-form input,
    .contact-form textarea {
      width: 100%;
      padding: 12px 15px;
      margin-bottom: 15px;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      background: #222;
      color: #fff;
      resize: vertical;
    }

    .contact-form button {
      width: 100%;
      padding: 12px 0;
      background: #b2a52d;
      border: none;
      border-radius: 30px;
      font-weight: bold;
      cursor: pointer;
      font-size: 1.05rem;
      color: #111;
      transition: background 0.3s ease;
    }

    .contact-form button:hover {
      background: #968a23;
    }

    .message {
      margin-top: 15px;
      font-size: 1rem;
      color: #f0d43b;
    }

    .contact-info {
      max-width: 400px;
      margin: 0 auto;
      text-align: center;
    }

    .contact-info h2 {
      font-size: 1.8rem;
      margin-bottom: 15px;
      border-bottom: 2px solid #b2a52d;
      display: inline-block;
      padding-bottom: 5px;
    }

    .contact-info p {
      margin-top: 15px;
      font-size: 1.05rem;
      line-height: 1.5;
      color: #ddd;
    }

    .contact-info strong {
      color: #f0d43b;
    }
  </style>
</head>
<body>
<nav>
  <div class="brand">UNIVENT</div>
  <div class="nav-right">
    <a href="home_dashboard.php">Home</a>
    <a href="event_list.php">Event</a>
    <a href="contact.php" class="active">Contact</a>
    <a href="blog.php">Blog</a>
    <a href="profile.php" class="profile-icon" title="Profile">P</a>
  </div>
</nav>

<div class="contact-container">

  <div class="contact-card">
    <h1>Contact Us</h1>
    <p>Have questions, suggestions, or just want to say hi? We'd love to hear from you!</p>

    <?php if ($success) echo "<div class='message' id='success-message'>$success</div>"; ?>
    <?php if ($error) echo "<div class='message' style='color: #e76f51;'>$error</div>"; ?>

    <form class="contact-form" action="" method="post">
      <input type="text" name="name" placeholder="Your Name" required/>
      <input type="email" name="email" placeholder="Your Email" required/>
      <textarea name="message" rows="4" placeholder="Your Message" required></textarea>
      <button type="submit">Send Message</button>
    </form>
  </div>

  <div class="contact-info">
    <h2>Reach Us Directly</h2>
    <p>Feel free to reach out to the UNIVENT team for support, partnerships or event details.</p>
    <p><strong>Email:</strong> UNIVENT@gmail.com</p>
    <p><strong>Phone:</strong> 9811112222</p>
  </div>

</div>

<script>
  // Hide success message after 2 seconds
  const successMessage = document.getElementById('success-message');
  if (successMessage) {
    setTimeout(() => {
      successMessage.style.display = 'none';
    }, 2000);
  }
</script>

</body>
</html>
