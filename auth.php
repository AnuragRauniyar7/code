<?php
session_start();
include 'databaseconnection.php';

$registerSuccess = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name     = htmlspecialchars(trim($_POST["name"]));
    $email    = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    $password = $_POST["password"];
    $role     = strtolower($_POST["role"]);

    //  Add this block to enforce password rules
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
        $error = "Password must be at least 8 characters long, include a letter, a number, and a special character.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";

    } elseif (!in_array($role, ['organizer', 'volunteer'])) {
        $error = "Invalid role selected.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
            if ($stmt->execute()) {
                $registerSuccess = true;
            } else {
                $error = "Registration error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $name, $hashedPassword, $role);
        $stmt->fetch();

        if (password_verify($password, $hashedPassword)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $role;

            header("Location: " . ($role === 'organizer' ? "organizer_dashboard.php" : "home_dashboard.php"));
            exit;
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "No user found with this email.";
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>UNIVENT - Auth</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
        }
        body {
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: "";
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('l.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            z-index: -1;
        }

        h1.brand {
            position: absolute;
            top: 30px;
            left: 30px;
            font-family: 'poppins', sans-serif;
            font-size: 3rem;
            color: #ffffff;
            animation: pulse 3s infinite ease-in-out;
            margin: 0;
        }

        .tagline {
            position: absolute;
            top: 30px;
            right: 30px;
            font-size: 1.2rem;
            color: #ffffff;
            font-weight: bold;
            text-shadow: 0 0 5px #000;
            opacity: 0.8;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }

        .container {
  background-color: rgba(0, 0, 0, 0.07);
  padding: 2.5rem;
  border-radius: 20px;
  width: 90%;
  max-width: 400px;
  box-shadow: 0 0 20px rgba(255, 255, 255, 0.1);


  border: 1px solid rgba(255, 255, 255, 0.3);

  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  
}

        
        

        h2 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: #f0e5d8;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            background: rgba(0, 0, 0, 0.5);
            color: white;
            .input-icon {
  position: relative;
  width: 100%;
}

        }

        select option {
            color: black;
        }

        input::placeholder {
            color: #ccc;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.8);
            color: black;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: white;
        }

        .switch {
            text-align: center;
            margin-top: 10px;
        }

        .switch button {
            background: none;
            border: 1px solid #fff;
            padding: 10px;
            color: white;
        }

        .error {
            color: #ff9999;
            text-align: center;
            margin-bottom: 1rem;
        }

        .success-box {
            text-align: center;
            animation: fadeIn 1.2s ease-in;
        }

        .success-box h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 2.5rem;
            color: #ffcf99;
        }

        .success-box p {
            font-size: 1.4rem;
            color: #f0e5d8;
        }

        .success-box a {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 25px;
            background: rgba(255, 255, 255, 0.8);
            color: black;
            font-weight: bold;
            border-radius: 8px;
            text-decoration: none;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        @media (max-width: 480px) {
            h1.brand {
                font-size: 2rem;
                left: 20px;
            }
            .tagline {
                font-size: 0.9rem;
                right: 20px;
            }
            .container {
                padding: 1.8rem;
            }
        }
    </style>
</head>
<body>

    <h1 class="brand">UNIVENT</h1>
    <div class="tagline">Stay Connected With Event</div>

    <?php if ($registerSuccess): ?>
        <div class="success-box">
            <h2>UNIVENT</h2>
            <p>Registration Successful</p>
            <a href="auth.php">Login</a>
        </div>
    <?php else: ?>
        <div class="container">
            <h2><?= isset($_POST['showRegister']) ? 'Create Account' : 'Login' ?></h2>
            <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>

            <?php if (isset($_POST['showRegister'])): ?>
                <form method="POST">
                    <input type="text" name="name" placeholder="Your Name" required>
                    <input type="email" name="email" placeholder="Email" required >
                    <input type="password" name="password" placeholder="Password" required >
                    <select name="role" required>
                        <option value="" hidden>Select role</option>
                        <option value="organizer">Organizer</option>
                        <option value="volunteer">Volunteer</option>
                    </select>
                    <button type="submit" name="register">Register</button>
                </form>
                <form method="POST" class="switch">
                    <button type="submit">Already have an account? Login</button>
                </form>
            <?php else: ?>
                <form method="POST">
                    <input type="email" name="email" placeholder="Email" required >
                    <input type="password" name="password" placeholder="Password" required >
                    <button type="submit" name="login">Login</button>
                </form>
                <form method="POST" class="switch">
                    <button type="submit" name="showRegister">Create Account</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</body>
</html>
