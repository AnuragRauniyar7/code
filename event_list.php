<?php
// event_list.php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Filter events to show only today and upcoming
$today = date('Y-m-d');
$sql = "SELECT * FROM univent_events WHERE event_date >= '$today' ORDER BY event_date ASC, event_time ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UNIVENT - Events</title>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preload" href="E.jpg" as="image">
  <style>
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
      font-family: 'Outfit', sans-serif;
    }

    body {
      background: linear-gradient(135deg, #1a2a36 0%, #2c3e50 100%);
      color: var(--text);
      min-height: 100vh;
      overflow-x: hidden;
      display: flex;
      flex-direction: column;
      padding-top: 70px;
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

    .header-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin: 20px 0 40px;
      padding: 0 10px;
    }
    
    .header-container h2 {
      font-family: 'Orbitron', sans-serif;
      font-size: 2rem;
      color: #fff;
      margin: 0;
      flex-grow: 1;
      text-align: center;
      position: relative;
      padding-bottom: 15px;
    }
    
    .header-container h2::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 80px;
      height: 3px;
      background: linear-gradient(90deg, #3498db, #2ecc71);
      border-radius: 3px;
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

    .back-btn {
      background: #b2a52d;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 0.9rem;
      transition: all 0.3s ease;
      text-decoration: none;
      margin-left: auto;
      margin-right: 20px;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    
    .back-btn:hover {
      background: #9b8f26;
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(178, 165, 45, 0.4);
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
    .container {
      padding: 30px 40px;
      max-width: 1400px;
      margin: 0 auto;
      position: relative;
      z-index: 1;
      flex: 1;
    }
    .section-title {
      font-family: 'Orbitron', sans-serif;
      font-size: 2.5rem;
      text-align: center;
      color: #fff;
      margin: 30px 0 40px;
      font-weight: 700;
      position: relative;
      display: inline-block;
      left: 50%;
      transform: translateX(-50%);
    }
    
    .section-title::after {
      content: '';
      position: absolute;
      bottom: -15px;
      left: 50%;
      transform: translateX(-50%);
      width: 80px;
      height: 3px;
      background: linear-gradient(90deg, #3498db, #2ecc71);
      border-radius: 3px;
    }
    .grid-wrapper {
      display: flex;
      gap: 20px;
      overflow-x: auto;
      padding-bottom: 10px;
      scroll-behavior: smooth;
    }
    .grid-wrapper::-webkit-scrollbar {
      height: 10px;
    }
    .grid-wrapper::-webkit-scrollbar-thumb {
      background: #06d6a0;
      border-radius: 10px;
    }
    .grid-wrapper::-webkit-scrollbar-track {
      background: transparent;
    }
    .event-box {
      background: rgba(44, 62, 80, 0.85);
      min-width: 280px;
      max-width: 280px;
      flex: 0 0 auto;
      padding: 20px;
      border-radius: 15px;
      text-align: left;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: 340px;
      border: 1px solid rgba(255, 255, 255, 0.05);
      position: relative;
      overflow: hidden;
    }
    
    .event-box::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, #3498db, #2ecc71);
      transition: var(--transition);
    }
    .event-box:hover {
      transform: translateY(-5px);
      background: rgba(52, 73, 94, 0.9);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
    }
    .event-box h4 {
      font-size: 1.2rem;
      margin-bottom: 6px;
      color: #fff;
    }
    .event-box p {
      font-size: 0.95rem;
      color: #ccc;
      margin: 6px 0;
    }
    .button-group {
      margin-top: auto;
      display: flex;
      justify-content: center;
      gap: 12px;
      flex-wrap: wrap;
    }
    button, a.button-link {
      background: linear-gradient(90deg, #3498db, #2ecc71);
      color: white;
      padding: 10px 20px;
      border-radius: 30px;
      font-weight: 600;
      border: none;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-block;
      text-align: center;
      box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
    }
    
    button:hover, a.button-link:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
    }
    .dashboard-btn-container {
      margin-bottom: 20px;
      text-align: right;
    }
    
    .dashboard-btn {
      background: #3498db;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      text-decoration: none;
      font-weight: bold;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: background 0.3s;
    }
    
    .dashboard-btn:hover {
      background: #2980b9;
      text-decoration: none;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    .motivation {
      text-align: center;
      font-size: 1.4rem;
      font-style: italic;
      color: #e4ffe6;
      margin: 40px 0 20px 0;
      text-shadow: 0 0 8px #000;
    }

    /* Sponsor link style */
    .sponsor-link {
      display: block;
      max-width: 200px;
      margin: 20px auto 40px auto;
      background: #06d6a0;
      color: #1b4332;
      padding: 12px 20px;
      font-weight: 700;
      border-radius: 10px;
      text-align: center;
      text-decoration: none;
      font-size: 1.1rem;
      box-shadow: 0 0 10px #06d6a0;
      transition: background 0.3s ease, box-shadow 0.3s ease;
    }
    .sponsor-link:hover {
      background: #04b58c;
      box-shadow: 0 0 20px #04b58c;
      color: #f0fff4;
    }

    /* ----------- Modal Styles ------------ */
    #eventModal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(0,0,0,0.85);
      justify-content: center;
      align-items: center;
      z-index: 2000;

      /* fade-in animation */
      animation: fadeIn 0.3s ease forwards;
    }
    @keyframes fadeIn {
      from {opacity: 0;}
      to {opacity: 1;}
    }
    #modalContent {
      background: #121212;
      padding: 40px 35px 35px 35px;
      border-radius: 16px;
      width: 95%;
      max-width: 650px;
      max-height: 85vh;
      overflow-y: auto;
      color: #e0fbe2;
      position: relative;
      box-shadow: 0 0 30px #06d6a0;
      font-family: 'Outfit', sans-serif;
    }
    #modalContent::-webkit-scrollbar {
      width: 8px;
    }
    #modalContent::-webkit-scrollbar-thumb {
      background: #06d6a0;
      border-radius: 10px;
    }
    #modalContent::-webkit-scrollbar-track {
      background: #222;
    }
    #modalContent h2 {
      color: #06d6a0;
      font-size: 2.1rem;
      margin-bottom: 15px;
      font-weight: 700;
      text-shadow: 0 0 10px #06d6a0;
    }
    #modalContent p {
      font-size: 1.1rem;
      line-height: 1.5;
      margin: 10px 0;
      color: #c5f3d4;
    }
    #modalContent strong {
      color: #9ae6b4;
    }
    #closeModal {
      position: absolute;
      top: 12px;
      right: 20px;
      background: none;
      border: none;
      font-size: 2.2rem;
      color: #06d6a0;
      cursor: pointer;
      transition: color 0.2s ease;
      font-weight: 900;
      line-height: 1;
    }
    #closeModal:hover {
      color: #40e0a0;
    }

    /* Sponsor info styling inside modal */
    #modalSponsor {
      margin-top: 25px;
      text-align: center;
      border-top: 1px solid #444;
      padding-top: 20px;
    }
    #modalSponsor img {
      max-width: 180px;
      max-height: 100px;
      margin-bottom: 12px;
      border-radius: 12px;
      box-shadow: 0 0 20px #06d6a0;
      object-fit: contain;
    }
    #modalSponsor .sponsor-name {
      font-weight: 700;
      font-size: 1.2rem;
      color: #06d6a0;
      letter-spacing: 0.05em;
      text-shadow: 0 0 8px #06d6a0;
    }

    /* Scrollbar for grid wrapper */
    .grid-wrapper::-webkit-scrollbar {
      height: 10px;
    }
    .grid-wrapper::-webkit-scrollbar-thumb {
      background: #06d6a0;
      border-radius: 10px;
    }
  </style>
</head>
<body>

<nav>
  <div class="brand">UNIVENT</div>
  <div class="nav-right">
    <a href="home_dashboard.php">Home</a>
    <a href="event_list.php" class="active">Event</a>
    <a href="contact.php">Contact</a>
    <a href="blog.php">Blog</a>
    <a href="profile.php">
      <div class="profile-icon" title="Profile">P</div>
    </a>
  </div>
</nav>

<div class="container">
  <div class="header-container">
    <h2>Explore & Participate in Our Events</h2>
    <?php 
    // Check if user is logged in and has a role
    if(isset($_SESSION['role']) && in_array($_SESSION['role'], ['organizer', 'manager'])): 
      $dashboardUrl = ($_SESSION['role'] === 'volunteer') ? 'home_dashboard.php' : 'organizer_dashboard.php';
    ?>
      <a href="<?php echo $dashboardUrl; ?>" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px; background: #b2a52d; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; transition: all 0.3s ease; white-space: nowrap; margin-left: 20px;">
        <i class="fas fa-tachometer-alt"></i> Back to Dashboard
      </a>
    <?php endif; ?>
  </div>
  <div class="grid-wrapper">

    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="event-box">
          <div class="icon"><i class="fas fa-calendar-check"></i></div>
          <h4><?= htmlspecialchars($row['event_name']) ?></h4>
          <p><i class="fas fa-clock"></i> <?= htmlspecialchars($row['event_date']) ?></p>
          <p><i class="fas fa-location-dot"></i> <?= htmlspecialchars($row['event_venue']) ?></p>
          <div class="button-group">
            <button class="view-btn" onclick='openModal(<?= json_encode([
              "name" => $row['event_name'],
              "date" => $row['event_date'],
              "venue" => $row['event_venue'],
              "time" => $row['event_time'],
              "description" => $row['description'],
              "sponsor_name" => $row['sponsor_name'] ?? "",
              "sponsor_image" => $row['sponsor_image'] ?? ""
            ]) ?>)'>View Details</button>
            <a class="button-link" href="regivol.php?event=<?= urlencode($row['event_name']) ?>">Register</a>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p style="color: white; text-align:center; width:100%;">No events found.</p>
    <?php endif; ?>

  </div>

  <div class="motivation">
    "Your presence matters — fuel change, connect hearts, and build community."
  </div>

</div>

<div id="eventModal" aria-modal="true" role="dialog" aria-labelledby="modalTitle" aria-describedby="modalDescription">
  <div id="modalContent">
    <button id="closeModal" aria-label="Close modal" onclick="closeModal()">&times;</button>
    <h2 id="modalTitle">Event Title</h2>
    <p><strong>Date:</strong> <span id="modalDate"></span></p>
    <p><strong>Venue:</strong> <span id="modalVenue"></span></p>
    <p><strong>Time:</strong> <span id="modalTime"></span></p>
    <p><strong>Description:</strong></p>
    <p id="modalDescription">No description provided.</p>
    <div id="modalSponsor" style="display:none;">
      <img id="modalSponsorImage" src="" alt="Sponsor Logo" />
      <div class="sponsor-name" id="modalSponsorName"></div>
    </div>
  </div>
</div>

<script>
  const modal = document.getElementById('eventModal');
  const modalTitle = document.getElementById('modalTitle');
  const modalDate = document.getElementById('modalDate');
  const modalVenue = document.getElementById('modalVenue');
  const modalTime = document.getElementById('modalTime');
  const modalDescription = document.getElementById('modalDescription');

  const modalSponsor = document.getElementById('modalSponsor');
  const modalSponsorImage = document.getElementById('modalSponsorImage');
  const modalSponsorName = document.getElementById('modalSponsorName');

  function openModal(eventData) {
    modalTitle.textContent = eventData.name;
    modalDate.textContent = eventData.date;
    modalVenue.textContent = eventData.venue;
    modalTime.textContent = eventData.time || "Not specified";
    modalDescription.textContent = eventData.description || "No description available.";

    if (eventData.sponsor_name && eventData.sponsor_image) {
      modalSponsor.style.display = "block";
      modalSponsorName.textContent = eventData.sponsor_name;
      modalSponsorImage.src = eventData.sponsor_image;
      modalSponsorImage.alt = eventData.sponsor_name + " Logo";
    } else {
      modalSponsor.style.display = "none";
      modalSponsorName.textContent = "";
      modalSponsorImage.src = "";
    }

    modal.style.display = 'flex';

    // Optional: prevent background scroll
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
  }

  // Close modal if clicking outside modal content
  window.addEventListener("click", function(e) {
    if (e.target === modal) closeModal();
  });

  // Close modal on Escape key press
  window.addEventListener("keydown", function(e) {
    if (e.key === "Escape" && modal.style.display === 'flex') {
      closeModal();
    }
  });
</script>

</body>
</html>

<?php $conn->close(); ?>
