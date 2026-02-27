<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
$form_submitted = false;

// Define poll questions (without communication question)
$questions = [
    "How satisfied are you with UNIVENT events?" => [
        "type" => "radio",
        "options" => ["Very satisfied", "Satisfied", "Neutral", "Dissatisfied", "Very dissatisfied"]
    ],
    "Rate the overall organization of events (1-10)" => [
        "type" => "rating",
        "options" => range(1, 10)
    ],
    "How likely are you to recommend UNIVENT events to a friend? (1-10)" => [
        "type" => "rating",
        "options" => range(1, 10)
    ]
];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $allAnswered = true;
    foreach ($questions as $q => $qdata) {
        if (!isset($_POST['answers'][$q]) || trim($_POST['answers'][$q]) === '') {
            $allAnswered = false;
            break;
        }
    }

    if ($allAnswered) {
        $conn->begin_transaction();

        try {
            $conn->query("INSERT INTO poll_submissions () VALUES ()");
            $submission_id = $conn->insert_id;

            $stmt = $conn->prepare("INSERT INTO poll_answers (submission_id, question, answer) VALUES (?, ?, ?)");

            foreach ($_POST['answers'] as $question => $answer) {
                $question_clean = htmlspecialchars($question);
                $answer_clean = htmlspecialchars($answer);
                $stmt->bind_param("iss", $submission_id, $question_clean, $answer_clean);
                $stmt->execute();
            }

            $stmt->close();
            $conn->commit();

            $message = "Thank you for completing the survey!";
            $form_submitted = true;
        } catch (Exception $e) {
            $conn->rollback();
            $message = "There was an error saving your responses. Please try again.";
            $form_submitted = false;
        }
    } else {
        $message = "Please answer all the questions.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>UNIVENT Poll Survey</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      color: #d4f1c5;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 30px;
    }
    .poll-container {
      max-width: 600px;
      width: 100%;
      background: rgba(255,255,255,0.08);
      padding: 30px 25px;
      border-radius: 12px;
      box-shadow: 0 0 15px #b6d7a899;
      animation: fadeInUp 1s ease forwards;
      opacity: 0;
    }
    @keyframes fadeInUp {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    .poll-container h1 {
      text-align: center;
      margin-bottom: 25px;
      color: #e0f2b8;
      font-weight: 700;
    }
    .question {
      margin-bottom: 20px;
    }
    .question label {
      font-size: 1.1rem;
      margin-bottom: 8px;
      display: block;
      font-weight: 600;
    }
    label.option-label {
      display: flex;
      align-items: center;
      margin: 5px 0;
      cursor: pointer;
    }
    input[type="radio"] {
      margin-right: 10px;
      accent-color: #a4c56d;
      transform: scale(1.2);
      cursor: pointer;
    }
    select {
      font-size: 1.05rem;
      padding: 6px 10px;
      border-radius: 5px;
      border: none;
      background: #d4f1c5;
      color: #2f6b3f;
      font-weight: 700;
      cursor: pointer;
    }
    button {
      margin-top: 15px;
      background: #a4c56d;
      border: none;
      padding: 12px 18px;
      border-radius: 6px;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      color: #2f6b3f;
      transition: background-color 0.3s ease;
      display: block;
      margin-left: auto;
      margin-right: auto;
    }
    button:hover {
      background: #8bb14f;
    }
    .message {
      text-align: center;
      font-size: 1.3rem;
      margin-top: 15px;
      font-weight: bold;
      animation: fadeIn 0.5s ease forwards;
    }
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
  </style>
</head>
<body>

<div class="poll-container">
  <?php if ($form_submitted): ?>
    <h1>UNIVENT Survey</h1>
    <div class="message" id="thankMessage"><?= htmlspecialchars($message) ?></div>
  <?php else: ?>
    <h1>UNIVENT Survey</h1>
    <?php if ($message): ?>
      <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <form method="POST" action="">
      <?php foreach ($questions as $question => $qdata): ?>
        <div class="question">
          <label><?= htmlspecialchars($question) ?></label>
          <?php if ($qdata['type'] === 'radio'): ?>
            <?php foreach ($qdata['options'] as $option): ?>
              <label class="option-label">
                <input type="radio" name="answers[<?= htmlspecialchars($question) ?>]" value="<?= htmlspecialchars($option) ?>" required>
                <?= htmlspecialchars($option) ?>
              </label>
            <?php endforeach; ?>
          <?php elseif ($qdata['type'] === 'rating'): ?>
            <select name="answers[<?= htmlspecialchars($question) ?>]" required>
              <option value="" disabled selected>Select rating</option>
              <?php foreach ($qdata['options'] as $num): ?>
                <option value="<?= $num ?>"><?= $num ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <button type="submit">Submit Survey</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($form_submitted): ?>
<script>
  // After 3 seconds, refresh the page automatically
  setTimeout(() => {
    window.location.href = window.location.href;
  }, 3000);
</script>
<?php endif; ?>

</body>
</html>
