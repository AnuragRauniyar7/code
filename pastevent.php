<?php
// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Pagination settings
$eventsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $eventsPerPage;

// First, get total count of past events
$countSql = "SELECT COUNT(*) as total FROM univent_events WHERE event_date < CURDATE()";
$countResult = $conn->query($countSql);
$totalEvents = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalEvents / $eventsPerPage);

// Try to fetch past events from database with pagination
$sql = "SELECT * FROM univent_events 
        WHERE event_date < CURDATE() 
        ORDER BY event_date DESC 
        LIMIT ? OFFSET ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $eventsPerPage, $offset);
$stmt->execute();
$result = $stmt->get_result();

$pastEvents = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Get event gallery images
        $gallery = [];
        $galleryQuery = "SELECT image_path FROM event_gallery WHERE event_id = ?";
        $galleryStmt = $conn->prepare($galleryQuery);
        $galleryStmt->bind_param("i", $row['id']);
        $galleryStmt->execute();
        $galleryResult = $galleryStmt->get_result();
        
        while ($galleryRow = $galleryResult->fetch_assoc()) {
            $gallery[] = $galleryRow['image_path'];
        }
        $galleryStmt->close();
        
        // If no gallery images, use default
        if (empty($gallery)) {
            $gallery = ['default-event.jpg'];
        }
        
        // Format the event data to match our expected structure
        $pastEvents[] = [
            'title' => $row['event_name'],
            'date' => $row['event_date'],
            'description' => $row['event_description'] ?? 'No description available.',
            'image' => !empty($gallery) ? $gallery[0] : 'default-event.jpg',
            'location' => $row['event_venue'] ?? 'Location not specified',
            'participants' => $row['max_participants'] ?? 'N/A',
            'highlights' => isset($row['highlights']) ? json_decode($row['highlights'], true) : [
                'Event completed successfully',
                'Check back for photos and highlights',
                'Thank you to all participants!'
            ],
            'gallery' => $gallery
        ];
    }
} else {
        // Fallback static data - Only 3 featured past events
    $pastEvents = [
        [
            'title' => 'Hackathon 2025',
            'date' => 'April 15, 2024',
            'description' => 'The Hackathon was a dynamic event where participants collaborated intensively to create innovative solutions within a set time.',
            'image' => 'hackatohon.jpeg',
            'location' => 'Multipurpose,KU',
            'participants' => '24',
            'highlights' => [
                'Team work and collaboration',
                'Coding challenges and problem-solving',
              
            ],
            'gallery' => ['w1.jpg', 'w2.jpg', 'w3.jpg']
        ],
        [
            'title' => 'Convocation 2025',
            'date' => 'jan 20, 2025',
            'description' => 'Graduation ceremony celebrating the achievements of our students.',
            'image' => 'convo.jpg',
            'location' => 'KU Ground Dhulikhel',
            'participants' => '1500',
            'highlights' => [
                'Collection of over 2 tons of waste',
                'Awareness programs for trekkers',
                'Recycling initiatives',
                'Community engagement activities'
            ],
            'gallery' => ['w3.jpg', 'everest5.jpg', 'everest6.jpg']
        ],
        
    ];
}

$conn->close();

// Function to generate pagination links
function getPaginationLinks($currentPage, $totalPages) {
    $links = '';
    $maxLinks = 5; // Number of page links to show
    $start = max(1, min($currentPage - floor($maxLinks/2), $totalPages - $maxLinks + 1));
    $end = min($start + $maxLinks - 1, $totalPages);
    
    // Previous button
    if ($currentPage > 1) {
        $links .= sprintf(
            '<a href="?page=%d" class="page-link"><i class="fas fa-chevron-left"></i> Previous</a>',
            $currentPage - 1
        );
    } else {
        $links .= '<span class="page-link disabled"><i class="fas fa-chevron-left"></i> Previous</span>';
    }
    
    // Page numbers
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $links .= sprintf('<span class="page-link active">%d</span>', $i);
        } else {
            $links .= sprintf('<a href="?page=%d" class="page-link">%d</a>', $i, $i);
        }
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $links .= sprintf(
            '<a href="?page=%d" class="page-link">Next <i class="fas fa-chevron-right"></i></a>',
            $currentPage + 1
        );
    } else {
        $links .= '<span class="page-link disabled">Next <i class="fas fa-chevron-right"></i></span>';
    }
    
    return $links;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Past Events | UNIVENT</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #0a1510;        /* Darker teal for better contrast */
            --primary-light: #1a241f;  /* Lighter teal */
            --accent: #d4c44a;         /* Brighter gold for better visibility */
            --accent-hover: #e8d75b;   /* Lighter gold for hover states */
            --accent-dark: #a0951e;    /* Darker gold */
            --text-light: #ffffff;     /* White text */
            --text-muted: #e0e0e0;     /* Brighter gray for better readability */
            --bg-color: #0a1510;       /* Dark teal background */
            --card-bg: rgba(26, 36, 31, 0.85);  /* More opaque for better readability */
            --card-hover: rgba(212, 196, 74, 0.15); /* More visible gold highlight */
            --border-color: rgba(212, 196, 74, 0.4); /* Brighter gold border */
            --shadow: 0 6px 25px rgba(0, 0, 0, 0.5);
            --transition: all 0.3s ease;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
            color: var(--text-light);
            line-height: 1.7;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        /* Back button styles */
        .back-button {
            display: inline-flex;
            align-items: center;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            transition: var(--transition);
            margin-bottom: 1rem;
            border-radius: 6px;
        }

        .back-button:hover {
            background-color: rgba(123, 104, 238, 0.1);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .page-header {
            width: 100%;
            text-align: center;
            margin: 3rem 0 4rem;
            padding: 0 1.5rem;
        }

        .page-title {
            display: inline-block;
            text-align: center;
            padding: 2rem 3rem;
            background: rgba(26, 36, 31, 0.8);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(8px);
            position: relative;
            overflow: hidden;
            max-width: 90%;
        }

        .page-title::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, transparent, var(--accent), transparent);
        }

        .page-title h1 {
            font-size: 3rem;
            margin: 0 0 1rem 0;
            font-family: 'Orbitron', sans-serif;
            text-transform: uppercase;
            letter-spacing: 4px;
            font-weight: 700;
            background: linear-gradient(45deg, var(--accent), #f5e76e, var(--accent));
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: shine 3s linear infinite;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        @keyframes shine {
            to {
                background-position: 200% center;
            }
        }

        .page-title p {
            font-size: 1.25rem;
            color: var(--text-light);
            max-width: 700px;
            margin: 0.5rem auto 0;
            font-weight: 300;
            letter-spacing: 0.8px;
            line-height: 1.6;
            opacity: 0.9;
        }

        .page-subtitle {
            color: #c0c0c0;
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .event {
            background: var(--card-bg);
            backdrop-filter: blur(8px);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid var(--border-color);
            position: relative;
            z-index: 1;
        }

        .event:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.7);
            border-color: var(--accent);
            background: rgba(30, 40, 35, 0.95);
            z-index: 2;
        }

        .event-image {
            position: relative;
            width: 100%;
            height: 180px;
            overflow: hidden;
        }

        .event-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .event:hover .event-image img {
            transform: scale(1.05);
        }

        .event-date {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--accent);
            color: var(--primary);
            padding: 0.6rem 1.1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.4);
            z-index: 2;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .event-content {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            color: var(--text-light);
        }

        .event-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 0.75rem;
            line-height: 1.4;
            font-family: 'Orbitron', sans-serif;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .event-description {
            color: var(--text-muted);
            font-size: 1rem;
            margin-bottom: 1.25rem;
            flex: 1;
            line-height: 1.7;
            font-weight: 400;
        }

        .event-meta {
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            color: var(--accent);
            margin-top: auto;
            font-weight: 600;
            padding: 0.75rem 0 0;
            border-top: 1px solid rgba(212, 196, 74, 0.2);
        }

        .event-meta i {
            margin-right: 0.5rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            overflow-y: auto;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.active {
            display: block;
            opacity: 1;
        }

        .modal-content {
            background: rgba(15, 31, 21, 0.98);
            margin: 5% auto;
            max-width: 800px;
            width: 90%;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.7);
            transform: translateY(20px);
            transition: transform 0.3s ease;
            border: 1px solid var(--border-color);
            backdrop-filter: blur(10px);
        }

        .modal.active .modal-content {
            transform: translateY(0);
        }

        .modal-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: var(--primary);
            position: relative;
            display: flex;
            justify-content: flex-end;
        }

        .modal-close {
            background: rgba(0, 0, 0, 0.3);
            border: none;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            top: 0;
            right: 0;
        }

        .modal-close:hover {
            background: rgba(0, 0, 0, 0.5);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 2rem;
            color: #e0e0e0;
        }

        .event-gallery {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            padding: 10px 0;
        }

        .gallery-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            margin: 5px;
        }
        
        .gallery-image:hover {
            transform: scale(1.1);
            border-color: var(--accent);
            box-shadow: 0 4px 15px rgba(178, 165, 45, 0.3);
            z-index: 10;
        }

        .event-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin: 1.5rem 0;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            padding: 0.75rem;
            background: rgba(178, 165, 45, 0.05);
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .detail-item i {
            color: var(--accent);
            font-size: 1.2rem;
            background: rgba(178, 165, 45, 0.15);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .highlights {
            margin: 1.5rem 0;
        }

        .highlights h4 {
            color: var(--accent);
            margin-bottom: 1rem;
            font-family: 'Orbitron', sans-serif;
            font-size: 1.2rem;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.5rem;
            display: inline-block;
        }

        .highlights ul {
            list-style: none;
            padding: 0;
        }

        .highlights li {
            position: relative;
            padding: 0.5rem 0 0.5rem 1.8rem;
            margin-bottom: 0.5rem;
            color: var(--text-light);
            border-bottom: 1px solid rgba(178, 165, 45, 0.1);
        }

        .highlights li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--accent);
            font-weight: bold;
            font-size: 1.1rem;
        }

        .no-events {
            text-align: center;
            grid-column: 1 / -1;
            padding: 3rem 1rem;
            color: var(--text-light);
        }
        
        /* Pagination Styles */
        .pagination {
            display: flex;
            justify-content: center;
            margin: 2rem 0;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.6rem 1.1rem;
            margin: 0 0.3rem;
            background: rgba(26, 36, 31, 0.8);
            color: var(--accent);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s ease;
            min-width: 42px;
            height: 42px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        
        .page-link:hover:not(.disabled):not(.active) {
            background: var(--accent);
            border-color: var(--accent);
            color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        
        .page-link.active {
            background: var(--accent);
            color: var(--primary);
            font-weight: 700;
            border-color: var(--accent);
            cursor: default;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 196, 74, 0.3);
        }
        
        .page-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .page-link i {
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .page-subtitle {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>

<div style="padding: 1rem 1.5rem 0;">
    <a href="home_dashboard.php" style="display: inline-flex; align-items: center; color: var(--primary); text-decoration: none; font-weight: 500; margin-bottom: 1rem;">
        <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>
        Back
    </a>
</div>

<main class="container" style="padding-top: 0;">
    <div class="page-header">
        <h1 class="page-title">Past Events</h1>
        <p class="page-subtitle">Relive the memories of our most memorable events and gatherings</p>
    </div>

    <div class="grid">
        <?php if (!empty($pastEvents)): ?>
            <?php foreach ($pastEvents as $index => $event): 
                $eventDate = !empty($event['date']) ? (is_numeric($event['date']) ? date("M d, Y", $event['date']) : date("M d, Y", strtotime($event['date']))) : 'Date TBD';
                $imagePath = !empty($event['image']) ? htmlspecialchars($event['image']) : 'default-event.jpg';
                $location = !empty($event['location']) ? htmlspecialchars($event['location']) : 'Venue TBD';
                $duration = !empty($event['duration']) ? htmlspecialchars($event['duration']) : 'N/A';
                $participants = !empty($event['participants']) ? htmlspecialchars($event['participants']) : 'N/A';
                $highlights = !empty($event['highlights']) ? $event['highlights'] : [];
                $gallery = !empty($event['gallery']) ? $event['gallery'] : [];
            ?>
                <article class="event" onclick="openModal('event-modal-<?php echo $index; ?>')" style="cursor: pointer;">
                    <div class="event-image">
                        <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" loading="lazy">
                        <div class="event-date">
                            <i class="far fa-calendar-alt"></i>
                            <?php echo $eventDate; ?>
                        </div>
                    </div>
                    <div class="event-content">
                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                        <p class="event-description"><?php echo htmlspecialchars($event['description']); ?></p>
                        <div class="event-meta">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo $location; ?></span>
                        </div>
                    </div>
                </article>

                <!-- Event Modal -->
                <div id="event-modal-<?php echo $index; ?>" class="modal">
                    <div class="modal-content">
                        <div class="modal-header" style="justify-content: flex-end;">
                            <button class="modal-close" onclick="closeModal('event-modal-<?php echo $index; ?>')">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div style="width: 100%; height: 300px; border-radius: 8px; overflow: hidden; margin-bottom: 1.5rem;">
                                <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            
                            <p style="color: var(--text-light); margin-bottom: 1.5rem;"><?php echo htmlspecialchars($event['description']); ?></p>
                            
                            <div class="event-details">
                                <div class="detail-item">
                                    <i class="fas fa-calendar"></i>
                                    <div>
                                        <div style="font-weight: 500; color: var(--secondary);">Date</div>
                                        <div><?php echo $eventDate; ?></div>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <div style="font-weight: 500; color: var(--secondary);">Location</div>
                                        <div><?php echo $location; ?></div>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-users"></i>
                                    <div>
                                        <div style="font-weight: 500; color: var(--secondary);">Participants</div>
                                        <div><?php echo $participants; ?></div>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($highlights)): ?>
                            <div class="highlights">
                                <h4>Event Highlights</h4>
                                <ul>
                                    <?php foreach ($highlights as $highlight): ?>
                                        <li><?php echo htmlspecialchars($highlight); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($gallery) && (count($gallery) > 1 || $gallery[0] !== 'default-event.jpg')): ?>
                            <div class="highlights">
                                <h4>Event Gallery</h4>
                                <div class="event-gallery">
                                    <?php foreach ($gallery as $image): ?>
                                        <?php if ($image !== 'default-event.jpg'): ?>
                                        <img src="uploads/events/<?php echo htmlspecialchars($image); ?>" alt="Event Photo" class="gallery-image" onclick="viewImage(this.src)">
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Image Modal -->
                            <div id="imageModal" class="modal" style="background-color: rgba(0,0,0,0.9);">
                                <span class="modal-close" onclick="closeModal('imageModal')" style="position: fixed; top: 20px; right: 35px; font-size: 2rem; color: white; z-index: 1000;">
                                    &times;
                                </span>
                                <img class="modal-content" id="expandedImg" style="max-width: 90%; max-height: 90%; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-events">
                <i class="far fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem; color: var(--primary);"></i>
                <h3>No Past Events Found</h3>
                <p>Check back later for updates on upcoming events.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            document.body.style.overflow = 'auto';
            event.stopPropagation();
        }

        // Close modal when clicking outside the content
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }

        // Close with escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (modal.classList.contains('active')) {
                        modal.classList.remove('active');
                        document.body.style.overflow = 'auto';
                    }
                });
            }
        });
        
        // Function to view expanded image
        function viewImage(src) {
            const modal = document.getElementById('imageModal');
            const img = document.getElementById('expandedImg');
            img.src = src;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    </script>
</main>

<footer style="background-color: var(--card-bg); padding: 2rem 0; margin-top: 4rem; border-top: 1px solid var(--border-color);">
    <div style="max-width: 1200px; margin: 0 auto; text-align: center; padding: 0 1.5rem;">
        <p style="color: var(--text-light); font-size: 0.9rem;">
            &copy; <?php echo date('Y'); ?> UNIVENT. All rights reserved.
        </p>
    </div>
</footer>

</body>
</html>
