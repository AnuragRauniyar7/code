<?php
session_start();  // Always start session

// Check if user is logged in and is admin or organizer
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'organizer'])) {
    die("Unauthorized access.");
}

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check for blog ID
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "DELETE FROM blogs WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        // Redirect back with success
        header("Location: blog.php?msg=deleted");
        exit();
    } else {
        echo "Error deleting blog: " . $conn->error;
    }
} else {
    echo "No blog ID provided.";
}

$conn->close();
?>
