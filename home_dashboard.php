<?php
include 'databaseconnection.php';

// Get today's date
$today = date('Y-m-d');

// Fetch the next 2 upcoming events from univent_events table with their logos and descriptions
$sql = "SELECT id, event_name, event_date, event_logo, short_description, description 
        FROM univent_events 
        WHERE event_date >= ? 
        ORDER BY event_date ASC 
        LIMIT 2";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();

// Fetch all upcoming events
$upcoming_events = [];
while ($row = $result->fetch_assoc()) {
    $upcoming_events[] = $row;
}

// Log the fetched events for debugging
error_log('Fetched ' . count($upcoming_events) . ' upcoming events');
foreach ($upcoming_events as $index => $event) {
    error_log(sprintf(
        'Event %d: %s, Logo: %s, Description: %s', 
        $index + 1,
        $event['event_name'],
        $event['event_logo'],
        $event['short_description'] ?? $event['event_description'] ?? 'No description'
    ));
}

// Get first two events for the main cards
$event1 = $upcoming_events[0] ?? null;
$event2 = $upcoming_events[1] ?? null;

// Debug: Add visible debug info
$debug_info = '';
if (!empty($upcoming_events[0])) {
    $debug_info .= '<div style="background: #ffeb3b; color: #000; padding: 10px; margin: 10px 0; border-radius: 5px;">';
    $debug_info .= '<h4>Debug Info:</h4>';
    $debug_info .= '<pre>Event Data: ' . htmlspecialchars(print_r($upcoming_events[0], true)) . '</pre>';
    
    // Check event_logo field
    $debug_info .= '<h5>Event Logo:</h5>';
    if (!empty($upcoming_events[0]['event_logo'])) {
        $logoPath = 'uploads/event_logos/' . $upcoming_events[0]['event_logo'];
        $debug_info .= '<p>Logo Path: ' . htmlspecialchars($logoPath) . '</p>';
        $debug_info .= '<p>File exists: ' . (file_exists($logoPath) ? 'Yes' : 'No') . '</p>';
    } else {
        $debug_info .= '<p>No event_logo set in database</p>';
    }
    
    // Check event_image field
    $debug_info .= '<h5>Event Image:</h5>';
    if (!empty($upcoming_events[0]['event_image'])) {
        $imagePath = $upcoming_events[0]['event_image'];
        $debug_info .= '<p>Image Path: ' . htmlspecialchars($imagePath) . '</p>';
        $debug_info .= '<p>File exists: ' . (file_exists($imagePath) ? 'Yes' : 'No') . '</p>';
    } else {
        $debug_info .= '<p>No event_image set in database</p>';
    }
    
    // Check directories
    $debug_info .= '<h5>Directories:</h5>';
    $debug_info .= '<p>Uploads directory exists: ' . (is_dir('uploads') ? 'Yes' : 'No') . '</p>';
    $debug_info .= '<p>Uploads/event_logos directory exists: ' . (is_dir('uploads/event_logos') ? 'Yes' : 'No') . '</p>';
    
    if (is_dir('uploads/event_logos')) {
        $debug_info .= '<p>Uploads/event_logos directory contents: ' . 
                      htmlspecialchars(print_r(scandir('uploads/event_logos'), true)) . '</p>';
    }
    
    $debug_info .= '</div>';
}

// Get first two events for the main cards
$event1 = $upcoming_events[0] ?? null;
$event2 = $upcoming_events[1] ?? null;

// Debug: Log event data
error_log('Event 1: ' . ($event1 ? json_encode($event1) : 'null'));
error_log('Event 2: ' . ($event2 ? json_encode($event2) : 'null'));

// Function to get the correct image path with improved error handling
function getEventImagePath($event) {
    if (empty($event)) {
        error_log('No event data provided to getEventImagePath');
        return 'images/event-placeholder.jpg';
    }
    
    $eventName = $event['event_name'] ?? 'Unknown';
    $eventId = $event['id'] ?? 'N/A';
    
    // Debug: Log the event data
    error_log("\n--- Processing Event: $eventName (ID: $eventId) ---");
    
    // Check event_logo first (this is the primary field we want to use)
    if (!empty($event['event_logo'])) {
        // Get the base URL of the website
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $projectRoot = dirname($_SERVER['SCRIPT_NAME']);
        
        // Normalize the path
        $logoPath = $event['event_logo'];
        
        // Remove any leading slashes or backslashes
        $logoPath = ltrim($logoPath, '/\\');
        
        // Check if the path is already a full URL
        if (filter_var($logoPath, FILTER_VALIDATE_URL)) {
            error_log("Found full URL for event_logo: $logoPath");
            return $logoPath;
        }
        
        // Check common path patterns
        $possiblePaths = [
            $logoPath,  // Try as-is first
            'uploads/event_logos/' . $logoPath,
            'Project/uploads/event_logos/' . $logoPath,
            'images/' . basename($logoPath),
            'Project/images/' . basename($logoPath),
            $baseUrl . '/' . $logoPath,
            $baseUrl . '/Project/' . $logoPath
        ];
        
        // Add the current directory if we're not already checking it
        $currentDir = __DIR__ . DIRECTORY_SEPARATOR;
        if (strpos($logoPath, $currentDir) !== 0) {
            $possiblePaths[] = $currentDir . $logoPath;
            $possiblePaths[] = $currentDir . 'Project' . DIRECTORY_SEPARATOR . $logoPath;
        }
        
        // Check each possible path
        foreach ($possiblePaths as $path) {
            // For web paths, check if it's accessible via URL
            if (strpos($path, 'http') === 0) {
                error_log("Checking URL: $path");
                $headers = @get_headers($path);
                if ($headers && strpos($headers[0], '200') !== false) {
                    error_log("Found valid URL: $path");
                    return $path;
                }
            } 
            // For local paths, check if file exists
            else {
                $fullPath = realpath($path);
                if ($fullPath !== false && file_exists($fullPath)) {
                    // Convert to web-relative path if needed
                    $webPath = str_replace('\\', '/', $path); // Convert backslashes to forward slashes for web
                    error_log("Found local file: $webPath");
                    return $webPath;
                }
            }
        }
        
        error_log('Could not find event_logo in any of the checked locations');
    } else {
        error_log('No event_logo set for this event');
    }
    
    // Fallback to event_image if event_logo is not available
    if (!empty($event['event_image'])) {
        error_log('Falling back to event_image');
        $imagePath = $event['event_image'];
        
        // Try to make it a full path if it's not already
        if (!file_exists($imagePath)) {
            $possiblePaths = [
                $imagePath,
                ltrim($imagePath, '/\\'),
                'Project/' . ltrim($imagePath, '/\\'),
                'images/' . basename($imagePath),
                'Project/images/' . basename($imagePath),
                __DIR__ . '/' . ltrim($imagePath, '/\\'),
                dirname(__DIR__) . '/' . ltrim($imagePath, '/\\')
            ];
            
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    error_log("Found event_image at: $path");
                    return $path;
                }
            }
        } else {
            error_log("Found event_image at original path: $imagePath");
            return $imagePath;
        }
    }
    
    // Default fallback
    error_log('Using default placeholder image');
    return 'images/event-placeholder.jpg';
}

// Get the first three upcoming events for the cards
$upcoming_events_sql = "SELECT * FROM univent_events 
                       WHERE event_date >= CURDATE() 
                       ORDER BY event_date ASC 
                       LIMIT 3";

$upcoming_events_result = $conn->query($upcoming_events_sql);
$upcoming_events = [];

if ($upcoming_events_result && $upcoming_events_result->num_rows > 0) {
    while ($row = $upcoming_events_result->fetch_assoc()) {
        $upcoming_events[] = $row;
    }
}

// Ensure we have exactly 3 events (use placeholders if needed)
while (count($upcoming_events) < 3) {
    $upcoming_events[] = [
        'event_name' => 'Upcoming Event ' . (count($upcoming_events) + 1),
        'short_description' => 'More details coming soon!',
        'event_date' => date('Y-m-d', strtotime('+' . (count($upcoming_events) + 1) . ' months')),
        'event_logo' => 'images/event-placeholder' . (count($upcoming_events) + 1) . '.jpg'
    ];
}

// Fetch latest 3 feedback within last 1 month
$feedback_sql = "
  SELECT name, message, rating, created_at
  FROM feedback
  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
  ORDER BY created_at DESC
  
  LIMIT 3
";
$feedback_result = $conn->query($feedback_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>UNIVENT - Home</title>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
  /* Event Card Styles */
  .event-logo-container {
    height: 220px;
    overflow: hidden;
    position: relative;
  }
  
  .event-logo-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom, transparent 60%, rgba(0,0,0,0.7));
    z-index: 1;
  }
  
  .event-logo {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    padding: 15px;
  }
  
  .event-short-desc {
    min-height: 60px;
    margin: 12px 0;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #ddd;
    line-height: 1.5;
  }
  
  .event-meta {
    display: none; /* Hide venue and time meta info */
  }
  
  .event-date {
    display: flex;
    align-items: center;
    margin-top: 10px;
    color: #b2a52d;
    font-size: 0.9rem;
    gap: 5px;
  }
  
  .event-date i {
    margin-right: 5px;
  }
  
  .event-datetime {
    display: flex;
    flex-direction: column;
    color: #b2a52d;
    font-size: 0.9em;
    margin-top: 10px;
    font-weight: 500;
    gap: 3px;
  }
  
  .event-datetime .date,
  .event-datetime .time {
    display: flex;
    align-items: center;
  }
  
  .event-datetime i {
    width: 20px;
    text-align: center;
    margin-right: 8px;
    font-size: 1em;
  }
  
  .slide {
    position: relative;
  }
  
  .slide-caption {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: rgba(0, 0, 0, 0.7);
    color: white;
    padding: 8px 12px;
    font-size: 0.9em;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  :root {
    --primary: #1a2a36;
    --secondary: #2c3e50;
    --accent: #3498db;
    --text: #ecf0f1;
  }

  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    font-family: 'Outfit', sans-serif;
    background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
    color: var(--text);
    overflow-x: hidden;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
  }
  .main-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 150px 40px 0;
  }

  .hero {
    flex: 1;
    max-width: 600px;
  }

  .hero h1 {
    font-size: 2.8rem;
    line-height: 1.3;
  }

  .hero h1 span {
    color: #a6f1cf;
  }

  /* Navigation Styles */
  nav {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 40px;
    background: rgba(26, 42, 54, 0.9);
    backdrop-filter: blur(10px);
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
  }

  .brand {
    font-family: 'Orbitron', sans-serif;
    font-size: 1.8rem;
    font-weight: 700;
    color: #b2a52d;
    text-transform: uppercase;
    letter-spacing: 1px;
  }

  .nav-right {
    display: flex;
    gap: 25px;
    align-items: center;
  }

  .nav-right a {
    color: #ecf0f1;
    text-decoration: none;
    font-weight: 500;
    padding: 8px 0;
    position: relative;
    transition: color 0.3s ease;
  }

  .nav-right a:hover {
    color: #b2a52d;
  }

  .nav-right a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 2px;
    background-color: #b2a52d;
    transition: width 0.3s ease;
  }

  .nav-right a:hover::after,
  .nav-right a.active::after {
    width: 100%;
  }

  .nav-right a.active {
    color: #b2a52d;
    font-weight: 600;
  }

  .profile-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    background-color: #b2a52d;
    color: #1a2a36;
    border-radius: 50%;
    font-weight: 600;
    transition: all 0.3s ease;
  }

  .profile-icon:hover {
    transform: scale(1.1);
    background-color: #c9ba4b;
  }

  .register-btn {
    margin-top: 20px;
    padding: 10px 25px;
    background: #b2a52d;
    border: none;
    border-radius: 30px;
    font-weight: bold;
    cursor: pointer;
  }
    .cards-row {
      flex: 0 0 58%;
      display: flex;
      gap: 15px;
      flex-wrap: nowrap;
      justify-content: center;
      margin: 0 auto;
      max-width: 1200px;
      padding: 0 20px;
    }
    
    .upcoming-events-section {
      text-align: center;
      margin: 40px 0 30px;
      padding: 0 20px;
    }
    
    .upcoming-events-section h2 {
      text-align: center;
      font-size: 2.5em;
      margin-bottom: 10px;
      color: #b2a52d;
      font-family: 'Orbitron', sans-serif;
      text-transform: uppercase;
      letter-spacing: 2px;
    }
    
    .view-all-link {
      display: inline-block;
      margin-left: 15px;
      color: #a6f1cf;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      padding: 5px 15px;
      border-radius: 20px;
      background: rgba(166, 241, 207, 0.1);
      border: 1px solid rgba(166, 241, 207, 0.3);
    }
    
    .view-all-link:hover {
      background: rgba(166, 241, 207, 0.2);
      transform: translateX(5px);
    }
    
    .view-all-link i {
      margin-left: 5px;
      transition: transform 0.3s ease;
    }
    
    .view-all-link:hover i {
      transform: translateX(3px);
    }
    
    .section-subtitle {
      color: #b8c7d6;
      font-size: 1.1rem;
      margin-bottom: 30px;
      font-weight: 300;
    }
    
    .card {
      background: linear-gradient(145deg, #1e2b37, #1a242e);
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
      width: 100%;
      max-width: 350px;
      min-width: 280px;
      display: flex;
      flex-direction: column;
      border: 1px solid rgba(178, 165, 45, 0.2);
      position: relative;
      z-index: 1;
    }
    
    .card:hover {
      transform: translateY(-10px) scale(1.02);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
      border-color: rgba(178, 165, 45, 0.4);
    }
    
    .card img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      transition: transform 0.5s ease;
      border-bottom: 1px solid rgba(178, 165, 45, 0.1);
    }
    
    .card:hover img {
      transform: scale(1.05);
    }
    
    .card-content {
      padding: 25px;
      text-align: center;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
      position: relative;
      background: rgba(26, 35, 46, 0.8);
      z-index: 2;
    }
    
    .card h3 {
      color: #fff;
      margin: 0 0 10px 0;
      font-size: 1.2rem;
      font-weight: 600;
    }
    
    .card p {
      color: #b8c7d6;
      margin: 0 0 15px 0;
      font-size: 0.95rem;
      line-height: 1.5;
      flex-grow: 1;
    }
    
    .card h3 {
      color: #f5efefff;
      font-size: 1.4rem;
      margin: 0 0 12px 0;
      font-weight: 600;
      position: relative;
      padding-bottom: 12px;
    }
    
    .card h3::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 50px;
      height: 2px;
      background: #b2a52d;
    }
    
    .event-short-desc {
      color: #b8c7d6;
      line-height: 1.6;
      margin: 0 0 20px 0;
      flex-grow: 1;
      font-size: 0.95rem;
    }
    
    .event-date {
      color: #b2a52d;
      font-size: 0.95rem;
      font-weight: 500;
      margin-top: auto;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding-top: 15px;
      border-top: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .slider {
      overflow: hidden;
      width: 100%;
      height: 200px;
      position: relative;
    }
    
    .slides {
      display: flex;
      width: 300%;
      height: 100%;
      transition: transform 0.5s ease-in-out;
    }
    
    .slide {
      min-width: 100%;
      height: 100%;
    }
    
    .slide img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.3s ease;
    }
    
    .slide-image-container {
      position: relative;
      width: 100%;
      height: 100%;
      overflow: hidden;
    }
    
    .slide-overlay {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
      padding: 15px;
      color: white;
      transform: translateY(100%);
      transition: transform 0.3s ease;
    }
    
    .slide:hover .slide-overlay {
      transform: translateY(0);
    }
    
    .slide:hover img {
      transform: scale(1.05);
    }
    
    .slide-overlay h4 {
      margin: 0 0 5px 0;
      font-size: 1rem;
      font-weight: 600;
    }
    
    .slide-overlay .event-date {
      color: #b2a52d;
      font-size: 0.85rem;
      margin: 0;
    }

  
    /* Month selector */
    #month-selector {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
    }
    #month-selector button {
      background-color: #b2a52d;
      border: none;
      color: black;
      font-weight: 700;
      padding: 5px 12px;
      border-radius: 10px;
      cursor: pointer;
      user-select: none;
      transition: background-color 0.3s ease;
    }
    #month-selector button:hover {
      background-color: #9c8e21;
    }


    /* Venue & Event List panel */
    #venue-event-list {
      flex: 1 1 320px;
      max-width: 360px;
      min-width: 300px;
      background: rgba(166, 241, 207, 0.15);
      border-radius: 15px;
      padding: 20px 25px;
      color: #a6f1cf;
      font-size: 1rem;
      box-shadow: 0 0 15px #a6f1cf55;
      user-select: none;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    #venue-event-list h3 {
      margin-bottom: 15px;
      border-bottom: 2px solid #a6f1cf;
      padding-bottom: 8px;
    }
    #venue-event-list ul {
      list-style: none;
      max-height: 280px;
      overflow-y: auto;
      padding-right: 10px;
      margin-bottom: 15px;
    }
    #venue-event-list ul::-webkit-scrollbar {
      width: 6px;
    }
    #venue-event-list ul::-webkit-scrollbar-thumb {
      background-color: #a6f1cf;
      border-radius: 3px;
    }
    #venue-event-list li {
      padding: 8px 0;
      border-bottom: 1px solid #b2a52d33;
      cursor: default;
      transition: background-color 0.3s ease;
    }
    #venue-event-list li:hover {
      background-color: #b2a52d33;
    }
    #venue-event-list li strong {
      color: #b2a52d;
    }
    #venue-event-list .more-events {
      text-align: center;
      font-weight: 600;
      color: #b2a52d;
      cursor: pointer;
      user-select: none;
      transition: color 0.3s ease;
    }
    #venue-event-list .more-events:hover {
      color: #e6e237;
      text-decoration: underline;
    }
    #venue-event-list .more-events a {
      color: inherit;
      text-decoration: none;
    }

   #how-to-use {
  margin-top: 40px;
  background: rgba(166, 241, 207, 0.1);
  padding: 40px 30px;
  border-radius: 15px;
  color: #333; /* use readable text color */
  font-size: 1.1rem;
  line-height: 1.5;
  max-width: 800px;
  margin-left: auto;
  margin-right: auto;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

#how-to-use h2 {
  text-align: center;
  font-size: 28px;
  margin-bottom: 25px;
  color: #2b2b2b; /* darker for readability */
}

#how-to-use ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

#how-to-use li {
  background: #fff;
  color: #333;
  padding: 12px 18px;
  border-radius: 10px;
  margin-bottom: 12px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
  font-size: 16px;
  display: flex;
  align-items: center;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

#how-to-use li:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(0,0,0,0.12);
}

#convocation-link {
  max-width: 800px;
  padding: 30px;
  background: #678b9eff;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

#convocation-link h3 {
  margin-bottom: 10px;
  font-size: 24px;
}

#convocation-link p {
  margin-bottom: 20px;
  color: #ebeff1ff;
}

.convocation-button {
  background: #007b5e; /* KU's green tone */
  color: #ffffffff;
  padding: 12px 24px;
  border-radius: 8px;
  text-decoration: none;
  font-weight: bold;
  transition: background 0.3s ease;
}

.convocation-button:hover {
  background: #005a43;
}


 
    }
    @media (max-width: 991px) {
      #extras {
        flex-direction: column;
        margin: 40px 20px;
      }
  
      .main-section {
        flex-direction: column;
        align-items: flex-start;
      }
      .hero, .cards-row {
        flex: 1 1 100%;
      }
      .cards-row {
        justify-content: center;
        flex-wrap: wrap;
        margin-top: 20px;
      }
      .card {
        width: 100%;
        max-width: 300px;
        margin: 10px auto;
      }
      .hero h1 {
        font-size: 2rem;
        text-align: center;
      }
      .register-btn {
        display: block;
        margin: 20px auto;
      }
      #how-to-use {
        font-size: 1rem;
        padding: 15px 20px;
      }
#testimonials {
  margin: 60px 40px;
  background: linear-gradient(135deg, rgba(255,255,255,0.08), rgba(178,165,45,0.1));
  padding: 55px 35px;
  border-radius: 25px;
  box-shadow: 0 8px 30px rgba(0,0,0,0.4);
  text-align: center;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

#testimonials h2 {
  font-size: 2.4rem;
  margin-bottom: 45px;
  color: #b2a52d;
  font-weight: 700;
  position: relative;
}

.testimonial-container {
  display: flex;
  flex-direction: row;
  justify-content: center;
  flex-wrap: wrap;
  gap: 30px;
}

.testimonial {
  background: rgba(0, 0, 0, 0.5);
  padding: 25px 20px;
  border-radius: 20px;
  width: 280px;
  text-align: center;
  box-shadow: 0 6px 25px rgba(0, 0, 0, 0.65);
  transition: transform 0.3s ease;
}

.testimonial:hover {
  transform: scale(1.05);
}

.testimonial img {
  width: 100px;
  height: 100px;
  object-fit: cover;
  border-radius: 50%;
  border: 3px solid #b2a52d;
  box-shadow: 0 0 10px #b2a52d;
  margin-bottom: 15px;
}

.testimonial h4 {
  font-size: 1.2rem;
  color: #fff;
  margin-bottom: 5px;
  font-weight: bold;
}

.testimonial .post {
  font-size: 0.95rem;
  color: #b2a52d;
  background: rgba(178, 165, 45, 0.1);
  padding: 4px 10px;
  border-radius: 12px;
  margin-bottom: 15px;
  display: inline-block;
}

.testimonial p {
  font-size: 1rem;
  line-height: 1.5;
  color: #e0e0e0;
  font-style: italic;
}

/* Responsive for mobile */
@media (max-width: 768px) {
  .testimonial-container {
    flex-direction: column;
    align-items: center;
  }

  .testimonial {
    width: 90%;
  }
  
/* === Subscribe Section === */
#subscribe-section {
  text-align: center;
  padding: 40px 20px;
}

#subscribe-section h2 {
  font-size: 2em;
  margin-bottom: 10px;
}

#subscribe-section p {
  font-size: 1em;
  color: #ddd;
  margin-bottom: 20px;
}

.subscription-section .subscribe-form {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.subscription-section .subscribe-form input[type="email"] {
  padding: 10px;
  width: 250px;
  margin-bottom: 10px;
  border: none;
  border-radius: 4px;
}

.subscription-section .subscribe-form button {
  padding: 10px 20px;
  background: #00b894;
  color: #fff;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

.subscription-section .subscribe-form button:hover {
  background: #019170;
}

/* === Social Icons Section === */
#social-icons-section {
  text-align: center;
  padding: 40px 20px;
}

#social-icons-section h2 {
  margin-bottom: 20px;
}

#social-icons a {
  margin: 0 10px;
  font-size: 1.8em;
  color: #00b894;
  text-decoration: none;
}

#social-icons a:hover {
  color: #019170;
}

/* === Footer === */
footer {
  text-align: center;
  padding: 20px;
  background: #000; /* adjust as needed */
  color: #00b894;
  font-size: 0.9em;
}

}

}
  /* NEW POLL SECTION STYLES */
   #poll-section {
     background: rgba(178, 165, 45, 0.15);
     color: #b2a52d;
     border-radius: 20px;
     padding: 45px 30px;
     margin: 60px 40px;
     text-align: center;
     box-shadow: 0 8px 30px rgba(178, 165, 45, 0.4);
     font-family: 'Outfit', sans-serif;
   }
   #poll-section h2 {
     font-size: 2.6rem;
     margin-bottom: 15px;
     font-weight: 700;
     display: flex;
     justify-content: center;
     align-items: center;
     gap: 12px;
     color: #b2a52d;
   }
   #poll-section h2 i {
     font-size: 2.8rem;
     color: #a6f1cf;
   }
   #poll-section p {
     font-size: 1.3rem;
     margin-bottom: 25px;
     max-width: 600px;
     margin-left: auto;
     margin-right: auto;
     color: #e0e0e0;
   }
   #poll-section a.poll-button {
     display: inline-block;
     background: #a6f1cf;
     color: #000;
     font-weight: 700;
     padding: 15px 35px;
     border-radius: 40px;
     font-size: 1.2rem;
     text-decoration: none;
     box-shadow: 0 6px 20px rgba(166, 241, 207, 0.6);
     transition: background-color 0.3s ease, transform 0.2s ease;
     user-select: none;
   }
   #poll-section a.poll-button:hover {
     background: #8bc6b9;
     transform: scale(1.05);
   }

   /* Responsive for Poll Section */
   @media (max-width: 768px) {
     #poll-section h2 {
       font-size: 2rem;
     }
     #poll-section p {
       font-size: 1.1rem;
     }
     #poll-section a.poll-button {
       font-size: 1rem;
       padding: 12px 28px;
     }
   }

   /* Past Events Section */
.past-events-section {
  text-align: center;
  padding: 60px 20px;
  background: #f9f9f9; /* light background to separate the section */
  border-radius: 12px;
  margin: 50px auto;
  max-width: 800px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.past-events-section h2 {
  font-size: 32px;
  margin-bottom: 20px;
  color: #222;
}

.past-events-button {
  display: inline-block;
  padding: 14px 40px;
  background: #1e1e1e; /* your main theme color */
  color: #fff;
  text-decoration: none;
  border-radius: 50px;
  font-size: 18px;
  font-weight: 600;
  transition: background 0.3s, transform 0.2s;
}

.past-events-button:hover {
  background: #333;
  transform: translateY(-3px);
}

    
  </style>
</head>
<body>
<nav>
  <div class="brand">UNIVENT</div>
  <div class="nav-right">
    <a href="home_dashboard.php" class="active">Home</a>
    <a href="event_list.php">Event</a>
    <a href="contact.php">Contact</a>
    <a href="blog.php">Blog</a>
    <a href="profile.php" class="profile-icon" title="Profile">P</a>
  </div>
</nav>

<section class="main-section">
    <div class="hero">
      <h1><span>UNIVENT</span><br>Stay Connected With Every College Event</h1>
      <a href="regivol.php"><button class="register-btn">REGISTER NOW</button></a>
    </div>

  <!-- Upcoming Events Section -->
  <section class="upcoming-events-section">
    <h2>UPCOMING EVENTS</h2>
    <p class="section-subtitle">Discover our upcoming events <a href="event_list.php" class="view-all-link">View All Events <i class="fas fa-arrow-right"></i></a></p>
  </section>
  <div class="cards-row">
    <?php 
    // Get first 3 upcoming events or use placeholders
    $events = [];
    for ($i = 0; $i < 3; $i++) {
        $events[] = $upcoming_events[$i] ?? [
            'event_name' => 'Upcoming Event ' . ($i + 1),
            'short_description' => 'Stay tuned for more details!',
            'event_date' => date('Y-m-d', strtotime('+' . ($i + 1) . ' months')),
            'event_logo' => 'images/event-placeholder' . (($i % 3) + 1) . '.jpg'
        ];
    }
    
    // Display each event card
    foreach ($events as $index => $event): 
        $imgSrc = getEventImagePath($event);
        $description = !empty($event['short_description']) 
            ? htmlspecialchars($event['short_description'])
            : 'Join us for this exciting event!';
            
        $eventDate = !empty($event['event_date']) 
            ? (new DateTime($event['event_date']))->format('d M Y')
            : 'Date TBD';
    ?>
    <div class="card">
        <div class="event-logo-container">
            <img src="<?= $imgSrc ?>" 
                 alt="<?= htmlspecialchars($event['event_name']) ?>" 
                 class="event-logo" 
                 onerror="this.onerror=null; this.src='images/event-placeholder<?= ($index % 3) + 1 ?>.jpg';" />
        </div>
        <div class="card-content">
            <h3><?= htmlspecialchars($event['event_name']) ?></h3>
            <p class="event-short-desc"><?= $description ?></p>
            <div class="event-date">
                <i class="far fa-calendar-alt"></i>
                <?= $eventDate ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>





<section id="how-to-use" style="padding: 40px; background: #f9f9f9; border-radius: 12px; max-width: 800px; margin: 50px auto;">
  <h2>How to Use UNIVENT</h2>
  <ul style="line-height: 1.8; margin-top: 15px;">
    <li>✔️ Browse upcoming events and register easily.</li>
    <li>Never miss out on the fun happening on your campus!</li>
  </ul>
</section>

<section id="convocation-link" style="text-align: center; margin: 40px auto;">
  <h3>🎓 Upcoming Convocation</h3>
  <p>Check important details and register for the next convocation ceremony.</p>
  <a href="convocation.php" class="convocation-button">Visit Convocation Page</a>
</section>



 <!-- Past Events Section -->
<section class="past-events-section">
  <h2>Past Events</h2>
  <a href="pastevent.php" class="past-events-button">View Past Events</a>
</section>


<!-- ✅ === NEW USER FEEDBACK SECTION === -->
<section id="latest-feedback"style="position: relative;margin: 60px 40px; background: rgba(255,255,255,0.08); padding: 45px 30px; border-radius: 20px; box-shadow: 0 8px 30px rgba(0,0,0,0.4); text-align: center;">
  <h2 style="font-size: 2.4rem; margin-bottom: 35px; color: #b2a52d; font-weight: 700;">Latest Feedback</h2>
  <?php if ($feedback_result && $feedback_result->num_rows > 0): ?>
    <div class="testimonial-container" style="display: flex; flex-direction: row; justify-content: center; flex-wrap: wrap; gap: 30px;">
      <?php while ($row = $feedback_result->fetch_assoc()): ?>
        <div class="testimonial" style="background: rgba(0, 0, 0, 0.5); padding: 25px 20px; border-radius: 20px; width: 280px; text-align: center; box-shadow: 0 6px 25px rgba(0, 0, 0, 0.65);">
          <h4 style="font-size: 1.2rem; color: #fff; margin-bottom: 5px; font-weight: bold;"><?= htmlspecialchars($row['name']) ?></h4>
          <p style="font-size: 1rem; line-height: 1.5; color: #e0e0e0; font-style: italic;"><?= htmlspecialchars($row['message']) ?></p>
          <small style="display:block; margin-top: 10px; color: #b2a52d;">Rating: <?= intval($row['rating']) ?>/5</small>
          <small style="display:block; color:#ccc; font-size: 0.8rem;"><?= date("F j, Y", strtotime($row['created_at'])) ?></small>
        </div>
      <?php endwhile; ?>
    </div>
    <!-- ✅ Feedback Floating Button -->
<a href="feedback.php" class="feedback-float-btn" title="Write Feedback">
  ✏️
</a>

  <?php else: ?>
    <p style="font-size: 1.2rem; color: #ddd;">✨ No recent feedback in the last month — be the first to share yours! ✨</p>
  <?php endif; ?>
</section>

<!-- NEW POLL SECTION -->
<section id="poll-section" aria-label="Poll invitation section">
  <h2><i class="fas fa-poll"></i> Take Our Poll!</h2>
  <p>Help us make UNIVENT even better by sharing your thoughts in our quick poll. Your feedback shapes the future of college events.</p>
  <a href="poll.php" class="poll-button" role="button" aria-label="Go to poll page">Participate Now</a>
</section>

<!-- === SOCIAL LINKS SECTION === -->
<section id="social-icons-section" style="padding: 50px 0; background: #121212; text-align: center;">
  <h2 style="color: #b2a52d; font-size: 2rem; margin-bottom: 25px;">Follow UNIVENT</h2>
  <div id="social-icons" aria-label="Social Media Links" style="display: flex; justify-content: center; gap: 30px; font-size: 2rem;">
    <a href="https://facebook.com/univent" target="_blank" aria-label="Facebook" style="color: #b2a52d; transition: color 0.3s;">
      <i class="fab fa-facebook-f"></i>
    </a>
    <a href="https://twitter.com/univent" target="_blank" aria-label="Twitter" style="color: #b2a52d; transition: color 0.3s;">
      <i class="fab fa-twitter"></i>
    </a>
    <a href="https://instagram.com/univent" target="_blank" aria-label="Instagram" style="color: #b2a52d; transition: color 0.3s;">
      <i class="fab fa-instagram"></i>
    </a>
    <a href="https://wa.me/your-number" target="_blank" aria-label="WhatsApp" style="color: #b2a52d; transition: color 0.3s;">
      <i class="fab fa-whatsapp"></i>
    </a>
  </div>
</section>


<!-- === FOOTER === -->
<footer style="background: #000; color: #b2a52d; text-align: center; padding: 20px 15px; font-size: 0.9rem;">
  &copy; 2025 UNIVENT. All rights reserved.
</footer>
<script>
  document.addEventListener("DOMContentLoaded", () => {
  fetch("get_upcoming_events.php")
    .then(res => res.json())
    .then(events => {
      const eventList = document.getElementById("event-list-ul");
      eventList.innerHTML = ""; // Clear previous list

      if (events.length === 0) {
        eventList.innerHTML = "<li>No upcoming events found.</li>";
        return;
      }

      events.forEach(event => {
        const li = document.createElement("li");
        li.innerHTML = `<strong>${event.event_name}</strong> - ${event.event_date} at ${event.event_venue}`;
        eventList.appendChild(li);
      });
    })
    .catch(error => {
      console.error("Error loading upcoming events:", error);
    });
});

  // Slider auto slide - only if slides element exists
  const slides = document.getElementById("slides");
  if (slides && slides.children.length > 0) {
    let currentIndex = 0;
    setInterval(() => {
      currentIndex = (currentIndex + 1) % slides.children.length;
      slides.style.transform = `translateX(-${currentIndex * 100}%)`;
    }, 3000);
  }

   // Countdown for first event
  const timer = document.getElementById("timer");
  <?php if ($event1): ?>
    const eventDate = new Date("<?= $event1['event_date'] ?>T00:00:00").getTime();
  <?php else: ?>
    const eventDate = new Date().getTime();
  <?php endif; ?>
  setInterval(() => {
    const now = new Date().getTime();
    const distance = eventDate - now;
    if (distance > 0) {
      const days = Math.floor(distance / (1000 * 60 * 60 * 24));
      const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
      const seconds = Math.floor((distance % (1000 * 60)) / 1000);
      timer.innerText = `${days}d ${hours}h ${minutes}m ${seconds}s left until <?= htmlspecialchars($event1['event_name'] ?? 'the event') ?>`;
    } else {
      timer.innerText = "The event is live now!";
    }
  }, 1000);

  // Replace static array with dynamic PHP-generated events from DB
  const events = <?php
    $events_array = [];
    $query = "SELECT event_name, event_venue, event_date FROM univent_events ORDER BY event_date ASC, event_time ASC LIMIT 5";
    $res = $conn->query($query);
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $events_array[] = [
                'name' => $row['event_name'],
                'venue' => $row['event_venue'],
                'date' => $row['event_date'],
            ];
        }
    }
    echo json_encode($events_array);
  ?>;

  // Month names for date formatting
  const monthNames = ["January", "February", "March", "April", "May", "June",
    "July", "August", "September", "October", "November", "December"
  ];

  // Fill event list dynamically
  const eventListUl = document.getElementById('event-list-ul');
  function renderEventList() {
    if (!eventListUl) return; // Exit if element not found
    
    eventListUl.innerHTML = '';
    events.forEach(ev => {
      const li = document.createElement('li');
      const eventDate = new Date(ev.date);
      li.innerHTML = `<strong>${ev.name}</strong> <br>Venue: ${ev.venue} <br>Date: ${monthNames[eventDate.getMonth()]} ${eventDate.getDate()}, ${eventDate.getFullYear()}`;
      eventListUl.appendChild(li);
    });
  }
  
  // Only run renderEventList if the element exists
  if (eventListUl) {
    renderEventList();
  }

  // Notification form functions
  function fillNotifyForm(date) {
    const parts = date.split("-");
    document.getElementById("notify-date").value = parseInt(parts[2]);
    document.getElementById("notify-month").value = parseInt(parts[1]);
    document.getElementById("notify-year").value = parseInt(parts[0]);
  }
  window.fillNotifyForm = fillNotifyForm; // expose globally for inline onclick

  function submitNotifyForm() {
    const date = document.getElementById("notify-date").value;
    const month = document.getElementById("notify-month").value;
    const year = document.getElementById("notify-year").value;
    const message = document.getElementById("notify-message");
    if (date && month && year) {
      // Basic validation for realistic date
      const dt = new Date(year, month - 1, date);
      if (dt && dt.getDate() == date && dt.getMonth() == month - 1 && dt.getFullYear() == year) {
        message.innerText = `We will notify you on ${date}/${month}/${year}.`;
      } else {
        message.innerText = "Please enter a valid date.";
      }
    } else {
      message.innerText = "Please enter a valid date.";
    }
  }
  window.submitNotifyForm = submitNotifyForm; // expose globally for onclick
</script>

</body>
</html>