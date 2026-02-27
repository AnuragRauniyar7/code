<?php
session_start();

// Check if we have registration data in the session
if (!isset($_SESSION['volunteer_registration'])) {
    header("Location: regivol.php");
    exit();
}

$registration = $_SESSION['volunteer_registration'];
$name = htmlspecialchars($registration['name']);
$events = $registration['events'];

// Clear the session data to prevent refresh issues
unset($_SESSION['volunteer_registration']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You for Registering - UNIVENT</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background: #f5f7fa;
            color: #333;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
            text-align: center;
        }
        .logo {
            font-family: 'Orbitron', sans-serif;
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 1.5rem;
        }
        .confirmation-box {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
        }
        .success-icon {
            font-size: 4rem;
            color: #2ecc71;
            margin-bottom: 1rem;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
        }
        .event-list {
            text-align: left;
            max-width: 400px;
            margin: 0 auto 2rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .event-list ul {
            list-style-type: none;
            padding: 0;
        }
        .event-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        .event-list li:last-child {
            border-bottom: none;
        }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #2980b9;
        }
        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
        }
        .back-button a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }
        .back-button a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="back-button">
        <a href="event_list.php"><i class="fas fa-arrow-left"></i> Back to Events</a>
    </div>
    
    <div class="container">
        <div class="logo">UNIVENT</div>
        
        <div class="confirmation-box">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1>Thank You for Registering, <?= $name ?>!</h1>
            
            <p>Your volunteer application has been received for the following event(s):</p>
            
            <div class="event-list">
                <ul>
                    <?php foreach ($events as $event): ?>
                        <li><?= htmlspecialchars($event) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <p>The event organizer will review your application shortly. You'll receive an email once a decision has been made.</p>
            
            <a href="event_list.php" class="btn">Back to Events</a>
        </div>
    </div>
</body>
</html>
