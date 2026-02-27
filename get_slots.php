<?php
include 'databaseconnection.php';

$query = "
    SELECT e.id, e.max_volunteers - IFNULL(COUNT(v.id),0) AS available_slots
    FROM univent_events e
    LEFT JOIN volunteer_registrations v ON e.id = v.event_id
    WHERE e.event_date >= CURDATE()
    GROUP BY e.id
";

$result = $conn->query($query);
$slots = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $slots[$row['id']] = (int)$row['available_slots'];
    }
}

header('Content-Type: application/json');
echo json_encode($slots);
?>

