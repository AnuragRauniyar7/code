<?php
// Debug script to check event logo path

// Include the database connection file used by home_dashboard.php
include 'databaseconnection.php';

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set content type and enable error reporting
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the current database name
$result = $conn->query("SELECT DATABASE()");
$row = $result->fetch_row();
$dbname = $row[0];

// Output basic database info
echo "<h1>Event Logo Debug Information</h1>";
echo "<h2>Database Information</h2>";
echo "<p>Database: <strong>$dbname</strong></p>";
echo "<p>Server: <strong>" . $conn->host_info . "</strong></p>";

// Check if the events table exists
$result = $conn->query("SHOW TABLES LIKE 'univent_events'");
if ($result->num_rows > 0) {
    echo "<p>✅ Found 'univent_events' table</p>";
} else {
    die("<p>❌ 'univent_events' table not found in database: $dbname</p>");
}

// First, get the table structure to find available columns
$columns = [];
$result = $conn->query("SHOW COLUMNS FROM univent_events");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
}

// Build query with only existing columns
$selectFields = [];
$possibleFields = ['id', 'event_name', 'event_logo', 'event_image', 'event_date', 'short_description', 'event_description'];

foreach ($possibleFields as $field) {
    if (in_array($field, $columns)) {
        $selectFields[] = $field;
    }
}

if (empty($selectFields)) {
    $selectFields = ['*']; // Fallback to all columns if none of our desired columns exist
}

$query = "SELECT " . implode(", ", $selectFields) . " FROM univent_events ORDER BY event_date ASC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    echo "<h2>All Events in Database</h2>";
    echo "<table border='1' cellpadding='8' style='width: 100%; border-collapse: collapse;'>
            <tr>
                <th>ID</th>
                <th>Event Name</th>
                <th>Date</th>
                <th>Logo Path</th>
                <th>Image Path</th>
                <th>Logo Status</th>
                <th>Logo Preview</th>
            </tr>";
    
    while ($event = $result->fetch_assoc()) {
        // Get logo path if the column exists
        $logoPath = '';
        $logoValue = '';
        if (in_array('event_logo', $selectFields)) {
            $logoValue = $event['event_logo'] ?? '';
            $logoPath = !empty($logoValue) ? 'uploads/event_logos/' . $logoValue : '';
        }
        
        // Get image path if the column exists
        $imagePath = '';
        $imageValue = '';
        if (in_array('event_image', $selectFields)) {
            $imageValue = $event['event_image'] ?? '';
            $imagePath = $imageValue;
        }
        
        // Check if files exist
        $logoExists = !empty($logoPath) && file_exists($logoPath);
        $imageExists = !empty($imagePath) && file_exists($imagePath);
        
        echo "<tr>";
        echo "<td>" . $event['id'] . "</td>";
        echo "<td>" . htmlspecialchars($event['event_name'] ?? '') . "</td>";
        echo "<td>" . ($event['event_date'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($logoValue ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($imageValue ?? 'NULL') . "</td>";
        echo "<td>" . ($logoExists ? "✅ Exists" : "❌ Missing") . "</td>";
        
        // Show logo preview if it exists
        echo "<td>";
        if ($logoExists) {
            $webPath = 'http://' . $_SERVER['HTTP_HOST'] . '/Project/' . $logoPath;
            echo "<a href='$webPath' target='_blank'><img src='$logoPath' style='max-width: 100px; max-height: 60px;'></a>";
        } else if ($imageExists) {
            $webPath = 'http://' . $_SERVER['HTTP_HOST'] . '/Project/' . $imagePath;
            echo "<a href='$webPath' target='_blank'><img src='$imagePath' style='max-width: 100px; max-height: 60px;'></a>";
        } else {
            echo "No image";
        }
        echo "</td>";
        
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No events found in the database.</p>";
}

// Show upcoming events (first 2)
$upcomingQuery = "SELECT " . implode(", ", $selectFields) . " 
                 FROM univent_events 
                 WHERE event_date >= CURDATE() 
                 ORDER BY event_date ASC 
                 LIMIT 2";
$upcomingResult = $conn->query($upcomingQuery);

if ($upcomingResult && $upcomingResult->num_rows > 0) {
    echo "<h2>Upcoming Events (First 2 - Should appear on home dashboard)</h2>";
    echo "<table border='1' cellpadding='8' style='width: 100%; border-collapse: collapse;'>
            <tr>
                <th>ID</th>
                <th>Event Name</th>
                <th>Date</th>
                <th>Logo Path</th>
                <th>Logo Status</th>
                <th>Logo Preview</th>
                <th>Short Description</th>
            </tr>";
    
    while ($event = $upcomingResult->fetch_assoc()) {
        // Get logo path if the column exists
        $logoPath = '';
        $logoValue = '';
        if (in_array('event_logo', $selectFields)) {
            $logoValue = $event['event_logo'] ?? '';
            $logoPath = !empty($logoValue) ? 'uploads/event_logos/' . $logoValue : '';
        }
        
        $logoExists = !empty($logoPath) && file_exists($logoPath);
        
        echo "<tr>";
        echo "<td>" . $event['id'] . "</td>";
        echo "<td>" . htmlspecialchars($event['event_name'] ?? '') . "</td>";
        echo "<td>" . ($event['event_date'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($logoValue ?? 'NULL') . "</td>";
        echo "<td>" . ($logoExists ? "✅ Exists" : "❌ Missing") . "</td>";
        
        // Show logo preview if it exists
        echo "<td>";
        if ($logoExists) {
            $webPath = 'http://' . $_SERVER['HTTP_HOST'] . '/Project/' . $logoPath;
            echo "<a href='$webPath' target='_blank'><img src='$logoPath' style='max-width: 100px; max-height: 60px;'></a>";
        } else {
            echo "No logo";
        }
        echo "</td>";
        
        echo "<td>" . htmlspecialchars($event['short_description'] ?? '') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No upcoming events found.</p>";
}

// Check directory permissions and list files
$uploadDir = 'uploads/event_logos/';
$absolutePath = realpath($uploadDir);

echo "<h2>File System Information</h2>";
echo "<p>Upload directory: <code>$absolutePath</code></p>";

echo "<h3>Directory Permissions</h3>";
if (is_dir($uploadDir)) {
    echo "<p>Is readable: " . (is_readable($uploadDir) ? "✅ Yes" : "❌ No") . "</p>";
    echo "<p>Is writable: " . (is_writable($uploadDir) ? "✅ Yes" : "❌ No") . "</p>";
    
    // List all files in the directory
    $files = scandir($uploadDir);
    if ($files) {
        echo "<h3>Files in $uploadDir</h3>";
        echo "<ul>";
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                $filePath = $uploadDir . $file;
                $fileSize = filesize($filePath);
                $isReadable = is_readable($filePath) ? "Readable" : "Not Readable";
                $isWritable = is_writable($filePath) ? "Writable" : "Not Writable";
                $webPath = 'http://' . $_SERVER['HTTP_HOST'] . '/Project/' . $filePath;
                
                echo "<li>";
                echo "<strong>$file</strong> ($fileSize bytes) - $isReadable / $isWritable";
                echo " <a href='$webPath' target='_blank'>[View]</a>";
                echo "</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<p>Could not read directory contents.</p>";
    }
} else {
    echo "<p>❌ Directory does not exist: $uploadDir</p>";
}

// Show server information
echo "<h2>Server Information</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Web Server: " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Current Script: " . $_SERVER['PHP_SELF'] . "</p>";

// Close database connection
$conn->close();
?>
