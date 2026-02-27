<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Example: Hardcoded FAQs — Replace with DB fetch if you want
$faqs = [
    [
        "question" => "What is UNIVENT?",
        "answer" => "UNIVENT is a platform dedicated to university events, allowing students to discover, register, and volunteer for various events."
    ],
    [
        "question" => "How can I register for an event?",
        "answer" => "You can browse the event listings and click on the registration button associated with each event to sign up."
    ],
    [
        "question" => "Can I volunteer for multiple events?",
        "answer" => "Yes, you can volunteer for multiple events by selecting each event you're interested in and completing the volunteer registration process."
    ],
    [
        "question" => "Who can organize events on UNIVENT?",
        "answer" => "Currently, university event managers and authorized organizers can create and manage events on the platform."
    ],
    [
        "question" => "How do I contact UNIVENT support?",
        "answer" => "You can reach out via the Contact page or send an email to support@univent.com."
    ],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>UNIVENT - FAQ</title>
    <style>
        /* Dark light green background */
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #2f6b3f; /* dark green */
            color: #d4f1c5; /* light green text */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* UNIVENT text top right */
        header {
            padding: 15px 20px;
            font-size: 1.8rem;
            font-weight: bold;
            color: #b6d7a8; /* lighter green */
            user-select: none;
            text-align: right;
        }

        /* FAQ container */
        .faq-container {
            max-width: 900px;
            margin: 20px auto 60px;
            padding: 0 20px;
            flex-grow: 1;
        }

        h1 {
            text-align: center;
            margin-bottom: 40px;
            font-weight: 700;
            color: #e0f2b8;
        }

        /* FAQ item style */
        .faq-item {
            background: rgba(255, 255, 255, 0.1);
            margin-bottom: 18px;
            border-radius: 8px;
            padding: 15px 25px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .faq-item:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .faq-question {
            font-weight: 600;
            font-size: 1.1rem;
            position: relative;
        }

        .faq-answer {
            margin-top: 10px;
            line-height: 1.5;
            display: none;
            font-weight: 400;
            font-size: 1rem;
            color: #d4f1c5;
        }

        /* Show answer when active */
        .faq-item.active .faq-answer {
            display: block;
        }

        /* Add arrow icon */
        .faq-question::after {
            content: "▼";
            position: absolute;
            right: 0;
            font-size: 0.9rem;
            transition: transform 0.3s ease;
        }

        .faq-item.active .faq-question::after {
            transform: rotate(180deg);
        }

        /* Responsive */
        @media (max-width: 600px) {
            header {
                font-size: 1.4rem;
                padding: 12px 15px;
            }

            .faq-container {
                padding: 0 12px;
            }
        }
    </style>
</head>
<body>
    <header>UNIVENT</header>

    <main class="faq-container">
        <h1>Frequently Asked Questions</h1>

        <?php foreach ($faqs as $faq): ?>
            <div class="faq-item">
                <div class="faq-question"><?= htmlspecialchars($faq['question']) ?></div>
                <div class="faq-answer"><?= nl2br(htmlspecialchars($faq['answer'])) ?></div>
            </div>
        <?php endforeach; ?>

    </main>

    <script>
        // Toggle FAQ answers on click
        document.querySelectorAll('.faq-item').forEach(item => {
            item.addEventListener('click', () => {
                item.classList.toggle('active');
            });
        });
    </script>
</body>
</html>
