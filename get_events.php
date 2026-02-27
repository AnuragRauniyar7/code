<?php
header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "univent";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get current date and time
    $currentDateTime = date('Y-m-d H:i:s');
    
    // Query to get all upcoming events with volunteer info
    $sql = "
        SELECT 
            e.id,
            e.title AS name,
            e.description,
            e.event_date,
            e.event_logo,
            e.volunteers_required,
            COALESCE(COUNT(vr.id), 0) AS registered_volunteers,
            GREATEST(0, e.volunteers_required - COUNT(vr.id)) AS remaining_slots
        FROM 
            univent_events e
        LEFT JOIN 
            volunteer_registrations vr ON e.id = vr.event_id
        WHERE 
            e.event_date >= :current_date
        GROUP BY 
            e.id, e.title, e.description, e.event_date, e.event_logo, e.volunteers_required
        ORDER BY 
            e.event_date ASC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':current_date', $currentDateTime);
    $stmt->execute();
    
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process the results to handle unlimited slots (when volunteers_required is 0 or NULL)
    foreach ($events as &$event) {
        if (empty($event['volunteers_required'])) {
            $event['volunteers_required'] = 0;
            $event['remaining_slots'] = -1; // -1 means unlimited slots
        }
        
        // Ensure the event_logo has a full URL if it exists
        if (!empty($event['event_logo']) && strpos($event['event_logo'], 'http') !== 0) {
            $event['event_logo'] = 'uploads/event_logos/' . $event['event_logo'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'events' => $events
    ]);
    
} catch(PDOException $e) {
    // Log the error for debugging
    error_log("Database error: " . $e->getMessage());
    
    // Return a user-friendly error message
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load events. Please try again later.'
    ]);
}
?>
