<?php
session_start();
include 'databaseconnection.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name']) && isset($_POST['email']) && !empty($_POST['event_id'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $event_ids = is_array($_POST['event_id']) ? $_POST['event_id'] : [$_POST['event_id']];
    
    $success = true;
    $organizers = [];
    
    // Process each selected event
    foreach ($event_ids as $event_id) {
        $event_id = (int)$event_id;
        
        // Get event details including organizer
        $event_query = "SELECT e.*, u.email as organizer_email, u.name as organizer_name 
                       FROM univent_events e 
                       JOIN users u ON e.organizer_id = u.id 
                       WHERE e.id = $event_id";
        $event_result = $conn->query($event_query);
        
        if ($event_result && $event_result->num_rows > 0) {
            $event = $event_result->fetch_assoc();
            $organizers[$event['organizer_email']] = $event['organizer_name'];
            
            // Insert registration
            $insert = "INSERT INTO volunteer_registrations (event_id, name, email, registered_at) 
                      VALUES ($event_id, '$name', '$email', NOW())";
            if (!$conn->query($insert)) {
                $success = false;
                break;
            }
        }
    }
    
    if ($success) {
        // Show thank you message
        $thank_you_message = "<div class='success-message'>
            <h3>Thank You for Registering!</h3>
            <p>Dear $name,</p>
            <p>Your registration has been received successfully. You'll receive a confirmation email shortly.</p>";
            
        if (count($organizers) > 0) {
            $thank_you_message .= "<p>You've registered for events organized by: " . implode(", ", $organizers) . "</p>";
        }
        
        $thank_you_message .= "<p><a href='home_dashboard.php'>Return to Home</a></p></div>";
    } else {
        $error_message = "<div class='error-message'>There was an error processing your registration. Please try again.</div>";
    }
}

// Fetch upcoming events with available slots
$query = "
    SELECT e.id, e.event_name, e.event_date, e.max_volunteers, 
           (e.max_volunteers - IFNULL(COUNT(v.id),0)) AS available_slots
    FROM univent_events e
    LEFT JOIN volunteer_registrations v ON e.id = v.event_id
    WHERE e.event_date >= CURDATE()
    GROUP BY e.id
    HAVING available_slots > 0
    ORDER BY e.event_date ASC
";

$result = $conn->query($query);
$events = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
} else {
    die("Error fetching events: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Volunteer Registration - UNIVENT</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
    padding: 20px;
    line-height: 1.6;
}

.success-message {
    background: #d4edda;
    color: #155724;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
    text-align: center;
}

.success-message a {
    display: inline-block;
    margin-top: 15px;
    padding: 10px 20px;
    background: #28a745;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    transition: background 0.3s;
}

.success-message a:hover {
    background: #218838;
}

.error-message {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 8px;
    margin: 20px 0;
    text-align: center;
}
.container {
    max-width: 700px;
    background: #fff;
    margin: auto;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}
h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
}
label {
    display: block;
    margin: 15px 0 6px;
    font-weight: bold;
    color: #555;
}
input[type=text], input[type=email] {
    width: 100%;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    box-sizing: border-box;
    margin-bottom: 15px;
}
.multiselect {
    width: 100%;
    position: relative;
    user-select: none;
}
.selectBox {
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    background: white;
    cursor: pointer;
    position: relative;
}
.selectBox:after {
    content: "\25BC";
    float: right;
    margin-right: 5px;
}
.checkboxes {
    display: none;
    border: 1px solid #ccc;
    border-radius: 6px;
    background: #fff;
    position: absolute;
    width: 100%;
    max-height: 200px;
    overflow-y: auto;
    z-index: 100;
    box-shadow: 0 5px 10px rgba(0,0,0,0.1);
}
.checkboxes label {
    display: block;
    padding: 8px 12px;
    cursor: pointer;
}
.checkboxes label:hover {
    background: #f1f1f1;
}
.checkboxes input {
    margin-right: 8px;
}
.slot-info {
    font-style: italic;
    font-size: 0.9em;
    color: #555;
    margin-left: 10px;
}
.full-slot {
    color: red;
    font-weight: bold;
}
button {
    background: #4a90e2;
    color: white;
    border: none;
    cursor: pointer;
    margin-top: 20px;
    font-weight: bold;
    font-size: 1.1em;
    width: 100%;
    padding: 12px;
    border-radius: 6px;
    transition: 0.3s;
}
button:hover {
    background: #357abd;
}
</style>
<script>
let events = <?php echo json_encode($events); ?>;

// Toggle dropdown visibility
function toggleCheckboxes(){
    const box = document.getElementById('checkboxes');
    box.style.display = (box.style.display==='block')?'none':'block';
}

// Close dropdown if clicking outside
document.addEventListener('click', function(e){
    const multiselect = document.querySelector('.multiselect');
    if(!multiselect.contains(e.target)){
        document.getElementById('checkboxes').style.display='none';
    }
});

// Update slot info inside dropdown
function updateSlotText(){
    document.querySelectorAll('.checkboxes label').forEach(label=>{
        const input = label.querySelector('input');
        const ev = events.find(e=>e.id==input.value);
        if(ev){
            let slotText = ` (${ev.available_slots>0?ev.available_slots+" slots":"Full"})`;
            let span = label.querySelector('.slot-info');
            if(!span){
                span = document.createElement('span');
                span.className='slot-info';
                label.appendChild(span);
            }
            span.innerText = slotText;
        }
    });
}

// Update main button text with selected events
function updateButtonText(){
    const checked = document.querySelectorAll('.checkboxes input[type=checkbox]:checked');
    const btn = document.querySelector('.selectBox');
    if(checked.length===0){
        btn.innerText = "Select Event(s)";
    } else {
        btn.innerText = Array.from(checked).map(c=>c.dataset.name).join(', ');
    }
}

// Highlight full events and disable
function updateDropdownColors(){
    document.querySelectorAll('.checkboxes label').forEach(label=>{
        const input = label.querySelector('input');
        const ev = events.find(e=>e.id==input.value);
        if(ev.available_slots<=0){
            input.disabled = true;
            label.style.color = 'red';
            label.style.fontWeight = 'bold';
        } else {
            input.disabled = false;
            label.style.color = 'black';
            label.style.fontWeight = 'normal';
        }
    });
}

// Fetch latest slots from server
function fetchSlotsAndUpdate(){
    fetch('get_slots.php')
    .then(res=>res.json())
    .then(data=>{
        events.forEach(ev=>{
            if(data[ev.id]!==undefined) ev.available_slots = data[ev.id];
        });
        updateSlotText();
        updateDropdownColors();
    })
    .catch(err=>console.error(err));
}

// Validate form before submission
function validateForm(e){
    const checked = document.querySelectorAll('.checkboxes input[type=checkbox]:checked');
    if(checked.length==0){
        alert("Please select at least one event.");
        e.preventDefault();
        return false;
    }
    for(let box of checked){
        const ev = events.find(e=>e.id==box.value);
        if(ev.available_slots<=0){
            alert("Selected event is full. Please choose another.");
            e.preventDefault();
            return false;
        }
    }
    return true;
}

window.onload=function(){
    updateDropdownColors();
    updateSlotText();
    updateButtonText();
    document.getElementById('volunteerForm').addEventListener('submit',validateForm);
    setInterval(fetchSlotsAndUpdate,5000);
    document.querySelectorAll('.checkboxes input[type=checkbox]').forEach(cb=>{
        cb.addEventListener('change', updateButtonText);
    });
}
</script>
</head>
<body>
<div class="container">
<h2>Volunteer Registration</h2>

<?php if (isset($thank_you_message)): ?>
    <?php echo $thank_you_message; ?>
<?php else: ?>
    <?php if (isset($error_message)) echo $error_message; ?>
    
    <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="volunteerForm">
    <label>Select Event(s)</label>
    <div class="multiselect">
        <div class="selectBox" onclick="toggleCheckboxes()">Select Event(s)</div>
        <div class="checkboxes" id="checkboxes">
            <?php foreach($events as $ev): ?>
            <label>
                <input type="checkbox" name="event_id[]" value="<?= $ev['id'] ?>" data-name="<?= htmlspecialchars($ev['event_name']) ?>">
                <?= htmlspecialchars($ev['event_name']) ?> (<?= date('Y-m-d', strtotime($ev['event_date'])) ?>)
                <span class="slot-info"><?= $ev['available_slots']>0 ? $ev['available_slots']." slots" : "Full" ?></span>
            </label>
            <?php endforeach; ?>
        </div>
    </div>

    <label for="volunteerName">Your Name</label>
    <input type="text" id="volunteerName" name="name" required placeholder="Enter your full name">

    <label for="volunteerEmail">Your Email</label>
    <input type="email" id="volunteerEmail" name="email" required placeholder="Enter your email address">

        <button type="submit">Register as Volunteer</button>
    </form>
<?php endif; ?>
</div>
</body>
</html>
