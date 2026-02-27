<?php
include 'databaseconnection.php';

$today = date('Y-m-d');

$sql = "SELECT event_name, event_date, event_venue 
        FROM univent_events 
        WHERE event_date >= ? 
        ORDER BY event_date ASC 
        LIMIT 5";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();

$result = $stmt->get_result();
$events = [];

while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}

echo json_encode($events);
?>
