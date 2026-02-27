<?php
include 'databaseconnection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name    = htmlspecialchars(trim($_POST["name"]));
    $email   = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    $message = htmlspecialchars(trim($_POST["message"]));
    $rating  = intval($_POST["rating"]);

    $stmt = $conn->prepare("INSERT INTO feedback (name, email, message, rating) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $name, $email, $message, $rating);

    if ($stmt->execute()) {
        // Prevent form resubmission and show success message
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
        exit;
    } else {
        $error_msg = "Error submitting feedback.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>UNIVENT Feedback</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #2a5d34, #5ea967);
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      flex-direction: column;
      position: relative;
    }

    .univent-text {
      position: absolute;
      top: 15px;
      left: 15px;
      font-weight: 900;
      font-size: 28px;
      color: #c3e6c3;
      text-shadow: 0 0 8px #a5d6a7;
      user-select: none;
      letter-spacing: 2px;
      z-index: 10;
    }

    .feedback-box {
      background: rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(12px);
      padding: 30px;
      border-radius: 20px;
      box-shadow: 0 0 25px rgba(0, 0, 0, 0.3);
      width: 400px;
      color: #f0f8f0;
      z-index: 1;
    }

    h2 {
      color: #a5d6a7;
      text-align: center;
      margin-bottom: 15px;
    }

    input, textarea, select {
      width: 100%;
      padding: 10px;
      margin-top: 10px;
      border: 1px solid #ccc;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.2);
      color: #e1f4db;
      font-size: 14px;
    }

    input::placeholder,
    textarea::placeholder {
      color: #c0d7c6;
    }

    button {
      background: #007a3d;
      color: white;
      border: none;
      padding: 12px;
      margin-top: 15px;
      width: 100%;
      border-radius: 10px;
      cursor: pointer;
      font-weight: bold;
      font-size: 16px;
      transition: background 0.3s ease;
    }

    button:hover {
      background: #005826;
    }

    .emoji-rating {
      text-align: center;
      font-size: 25px;
      margin-top: 10px;
    }

    .emoji-rating span {
      cursor: pointer;
      padding: 0 8px;
      transition: transform 0.2s;
      user-select: none;
    }

    .emoji-rating span:hover,
    .emoji-rating span.selected {
      transform: scale(1.3);
    }

    .motivational {
      text-align: center;
      margin-top: 20px;
      font-style: italic;
      color: #c0d7c6;
    }

    .success-message {
      color: #a5d6a7;
      font-weight: bold;
      text-align: center;
      margin-bottom: 10px;
      transition: opacity 0.5s ease;
    }

    .hidden {
      opacity: 0;
      visibility: hidden;
    }

    .error-message {
      color: #f44336;
      font-weight: bold;
      text-align: center;
      margin-bottom: 10px;
    }
  </style>
</head>
<body>
  

  <div class="feedback-box">
    <h2>Share Your Feedback</h2>

    <?php if (isset($_GET['success'])): ?>
      <p class="success-message" id="successMsg">Thank you for your feedback!</p>
    <?php elseif (!empty($error_msg)): ?>
      <p class="error-message"><?= htmlspecialchars($error_msg) ?></p>
    <?php endif; ?>

    <form method="post" action="">
      <input type="text" name="name" placeholder="Your Name" required />
      <input type="email" name="email" placeholder="Your Email" required />
      <textarea name="message" placeholder="Your Message" rows="4" required></textarea>

      <div class="emoji-rating" id="rating-container" role="radiogroup" aria-label="Rate your experience">
        <label>Rate your experience:</label><br />
        <span tabindex="0" role="radio" aria-checked="false" data-rate="1" aria-label="Very bad">😞</span>
        <span tabindex="0" role="radio" aria-checked="false" data-rate="2" aria-label="Bad">😐</span>
        <span tabindex="0" role="radio" aria-checked="true" data-rate="3" aria-label="Neutral" class="selected">😊</span>
        <span tabindex="0" role="radio" aria-checked="false" data-rate="4" aria-label="Good">😃</span>
        <span tabindex="0" role="radio" aria-checked="false" data-rate="5" aria-label="Excellent">🤩</span>
        <input type="hidden" name="rating" id="rating" value="3" />
      </div>

      <button type="submit">Submit Feedback</button>
    </form>

    <div class="motivational">
      "Your words fuel our future events. Thank you for helping us grow!" 🌱
    </div>
  </div>

  <script>
    // Hide success message after 3 seconds
    const successMsg = document.getElementById('successMsg');
    if (successMsg) {
      setTimeout(() => {
        successMsg.classList.add('hidden');
      }, 3000);
    }

    // Emoji rating selector
    const emojis = document.querySelectorAll('#rating-container span');
    const ratingInput = document.getElementById('rating');

    function updateAria(selectedIndex) {
      emojis.forEach((emoji, idx) => {
        emoji.setAttribute('aria-checked', idx === selectedIndex ? 'true' : 'false');
      });
    }

    emojis.forEach((emoji, index) => {
      emoji.addEventListener('click', () => {
        emojis.forEach(e => e.classList.remove('selected'));
        emoji.classList.add('selected');
        ratingInput.value = emoji.getAttribute('data-rate');
        updateAria(index);
      });

      emoji.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          emoji.click();
        }
      });
    });
  </script>
</body>
</html>
