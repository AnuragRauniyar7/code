<?php
session_start();

if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    // Clear all session variables
    $_SESSION = [];

    // Destroy the session cookie if exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Destroy session
    session_destroy();

    // Redirect to index.php (no login)
  header("Location: index.html");

    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Logout - UNIVENT</title>
    <style>
        body {
            background-color: #000;
            color: #fff;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            flex-direction: column;
            text-align: center;
        }
        .box {
            background-color: #2a2a2a;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 0 15px #adff2f;
            max-width: 400px;
        }
        h2 {
            color: #adff2f;
            margin-bottom: 20px;
        }
        .btn {
            padding: 10px 22px;
            margin: 10px 5px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        .logout-btn {
            background-color: #ff4d4d;
            color: white;
        }
        .logout-btn:hover {
            background-color: #d63031;
        }
        .cancel-btn {
            background-color: #55efc4;
            color: #004d40;
        }
        .cancel-btn:hover {
            background-color: #00b894;
        }
        .index-link {
            margin-top: 30px;
            display: inline-block;
            color: #a8ff78;
            text-decoration: none;
            font-style: italic;
        }
        .index-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>Are you sure you want to logout?</h2>
        <a href="logout.php?confirm=yes"><button class="btn logout-btn">Yes, Logout</button></a>
        <button class="btn cancel-btn" onclick="window.history.back()">No, Cancel</button>
        <br>
        <a href="index.php" class="index-link">← Back to Home (Index)</a>
    </div>
</body>
</html>
