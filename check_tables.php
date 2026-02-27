<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Check volunteer_registrations table
$result = $conn->query("SHOW CREATE TABLE volunteer_registrations");
if ($result && $row = $result->fetch_assoc()) {
    echo "<h2>volunteer_registrations table structure:</h2>";
    echo "<pre>" . htmlspecialchars($row['Create Table']) . "</pre>";
}

// Check events table
$result = $conn->query("SHOW CREATE TABLE events");
if ($result && $row = $result->fetch_assoc()) {
    echo "<h2>events table structure:</h2>";
    echo "<pre>" . htmlspecialchars($row['Create Table']) . "</pre>";
}

// Check univent_events table (referenced in the code)
$result = $conn->query("SHOW CREATE TABLE univent_events");
if ($result && $row = $result->fetch_assoc()) {
    echo "<h2>univent_events table structure:</h2>";
    echo "<pre>" . htmlspecialchars($row['Create Table']) . "</pre>";
}

$conn->close();
?>
