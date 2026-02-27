<?php
session_start();
require_once 'databaseconnection.php';

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if logged in as organizer/manager
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['organizer','manager'])) {
    header("Location: auth.php");
    exit();
}

// Check if organizer is logged in
if (!isset($_SESSION['user_id'])) {
    die("Error: Organizer ID not found in session");
}

// Handle accept/reject action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $feedback = trim($_POST['feedback'] ?? '');
    
    if ($_POST['action'] === 'accept') {
        // For acceptance: update the record
        $sql = "UPDATE volunteer_registrations 
                SET present = 1, 
                    reason = ?,
                    registered_at = IF(registered_at IS NULL, NOW(), registered_at)
                WHERE id = ?";
                
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            die("Error preparing statement: " . $conn->error);
        }
        $stmt->bind_param("si", $feedback, $id);
    } else {
        // For rejection: delete the record
        $sql = "DELETE FROM volunteer_registrations WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            die("Error preparing statement: " . $conn->error);
        }
        $stmt->bind_param("i", $id);
    }
    
    if (!$stmt->execute()) {
        die("Error executing statement: " . $stmt->error);
    }
    $stmt->close();
    
    // Redirect to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Fetch all volunteers for this organizer's events
$sql = "SELECT 
            vr.*, 
            e.event_name, 
            e.event_date, 
            e.organizer_id,
            CASE 
                WHEN vr.present = 1 THEN 'accepted'
                WHEN vr.present = 0 AND (vr.reason IS NOT NULL AND vr.reason != '') THEN 'rejected'
                ELSE 'pending'
            END as status
        FROM volunteer_registrations vr 
        JOIN univent_events e ON vr.event_id = e.id 
        WHERE e.organizer_id = ? 
        ORDER BY vr.registered_at DESC";
        
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}

$stmt->bind_param("i", $_SESSION['user_id']);
if (!$stmt->execute()) {
    die("Error executing statement: " . $stmt->error);
}

$result = $stmt->get_result();
$volunteers = [];
if ($result) {
    $volunteers = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Volunteers - UNIVENT</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body {
    font-family: 'Segoe UI', sans-serif;
        background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
    padding: 20px;
}
.container {
    max-width: 900px;
    margin: auto;
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}
h1 {
    text-align: center;
    margin-bottom: 25px;
    color: #007BFF;
}
.volunteer-card {
    border: 1px solid #ddd;
    padding: 15px 20px;
    margin-bottom: 15px;
    border-left: 5px solid #007BFF;
    border-radius: 6px;
    background: #fff;
}
.volunteer-card.accepted { border-left-color: #28a745; }
.volunteer-card.rejected { border-left-color: #dc3545; }
.volunteer-card.pending { border-left-color: #ffc107; }
.volunteer-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.volunteer-name { font-weight: bold; font-size: 1.1em; }
.volunteer-details { font-size: 0.9em; color: #555; margin-bottom: 10px; }
form { margin-top: 10px; }
textarea { width: 100%; padding: 8px; margin-bottom: 5px; border-radius: 5px; border: 1px solid #ccc; resize: vertical; }
button { padding: 7px 15px; border: none; border-radius: 5px; cursor: pointer; margin-right: 5px; }
button.accept { 
    background: #28a745; 
    color: #fff;
    transition: background-color 0.2s;
}
button.accept:hover {
    background: #218838;
}
button.reject { 
    background: #dc3545; 
    color: #fff;
    transition: background-color 0.2s;
}
button.reject:hover {
    background: #c82333;
}
.button-group {
    display: flex;
    gap: 10px;
    margin-top: 10px;
}
.button-group button {
    flex: 1;
}
textarea {
    min-height: 80px;
}
</style>
</head>
<body>
<div class="container">
<div class="nav-buttons" style="margin-bottom: 20px; text-align: right;">
    <a href="organizer_dashboard.php" class="dashboard-btn" style="display: inline-block; padding: 10px 20px; background-color: #007BFF; color: white; text-decoration: none; border-radius: 5px; font-weight: 500; transition: background-color 0.2s;">
        <i class="fas fa-tachometer-alt" style="margin-right: 5px;"></i> Organizer Dashboard
    </a>
</div>
<h1>Manage Volunteers</h1>

<?php if(count($volunteers) === 0): ?>
<p>No volunteers registered for your events yet.</p>
<?php else: ?>
<?php 
foreach($volunteers as $v): 
    // Set default status if not set
    $status = !empty($v['status']) ? strtolower(trim($v['status'])) : 'pending';
    $statusClass = in_array($status, ['accepted', 'rejected', 'pending']) ? $status : 'pending';
    $statusDisplay = ucfirst($status);
?>
<div class="volunteer-card <?= htmlspecialchars($statusClass) ?>">
    <div class="volunteer-header">
        <span class="volunteer-name">
            <?= htmlspecialchars($v['name'] ?? 'N/A') ?> 
            <?php if (!empty($v['email'])): ?>(<?= htmlspecialchars($v['email']) ?>)<?php endif; ?>
        </span>
        <span>Status: <strong><?= $statusDisplay ?></strong></span>
    </div>
    <div class="volunteer-details">
        <?php if (!empty($v['event_name'])): ?>
            Event: <?= htmlspecialchars($v['event_name']) ?> <br>
        <?php endif; ?>
        <?php if (!empty($v['event_date'])): ?>
            Date: <?= htmlspecialchars($v['event_date']) ?> <br>
        <?php endif; ?>
        Registered at: <?= !empty($v['registered_at']) ? $v['registered_at'] : 'N/A' ?>
        <?php if(!empty($v['processed_at'])): ?>
            <br>Processed at: <?= $v['processed_at'] ?>
        <?php endif; ?>
        <?php if(!empty($v['feedback'])): ?>
            <br>Feedback: <?= htmlspecialchars($v['feedback']) ?>
        <?php endif; ?>
    </div>
    <?php if($status === 'pending'): ?>
    <form method="post">
        <input type="hidden" name="id" value="<?= $v['id'] ?? '' ?>">
        <textarea name="feedback" placeholder="Optional feedback" maxlength="500"></textarea>
        <div class="button-group">
            <button type="submit" name="action" value="accept" class="accept">Accept</button>
            <button type="submit" name="action" value="reject" class="reject">Reject</button>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>
</body>
</html>
