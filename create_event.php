<?php
session_start();
require_once 'databaseconnection.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$success = false;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['submit_event'])) {
        // Basic event details
        $event_name = trim($_POST['event_name']);
        $event_date = $_POST['event_date'];
        $event_time = $_POST['event_time'];
        $venue_option = $_POST['venue_option'];
        $custom_venue = trim($_POST['custom_venue']);
        $short_description = trim($_POST['short_description']);
        $description = trim($_POST['description']);
        $sponsor_name = trim($_POST['sponsor_name'] ?? '');
        $volunteers_required = isset($_POST['volunteers_required']) ? (int)$_POST['volunteers_required'] : 0;
        
        $event_venue = ($venue_option === "other") ? $custom_venue : $venue_option;
        $organizer_id = $_SESSION['user_id'];
        $sponsor_image = '';
        $event_logo = '';

        // Handle sponsor image upload
        if (isset($_FILES['sponsor_image']) && $_FILES['sponsor_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/sponsors/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['sponsor_image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid('sponsor_') . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            // Check if file is an image
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = mime_content_type($_FILES['sponsor_image']['tmp_name']);
            
            if (in_array($file_type, $allowed_types)) {
                if (move_uploaded_file($_FILES['sponsor_image']['tmp_name'], $file_path)) {
                    $sponsor_image = $file_path;
                } else {
                    $message = "<div class='error-msg'>❌ Failed to upload sponsor image.</div>";
                }
            } else {
                $message = "<div class='error-msg'>❌ Only JPG, PNG, and GIF files are allowed for sponsor images.</div>";
            }
        }

        // Handle event logo upload
        if (isset($_FILES['event_logo']) && $_FILES['event_logo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/event_logos/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['event_logo']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid('event_logo_') . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            // Check if file is an image
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = mime_content_type($_FILES['event_logo']['tmp_name']);
            
            if (in_array($file_type, $allowed_types)) {
                if (!move_uploaded_file($_FILES['event_logo']['tmp_name'], $file_path)) {
                    $message = "<div class='error-msg'>❌ Failed to upload event logo.</div>";
                }
            } else {
                $message = "<div class='error-msg'>❌ Only JPG, PNG, and GIF files are allowed for event logos.</div>";
            }
        } else {
            // Set default event logo if none uploaded
            $file_path = 'path/to/default/event-logo.png'; // Update this path
        }

        if (!$event_name || !$event_date || !$event_time || !$event_venue) {
            $message = "<div class='error-msg'>❌ Please fill in all required fields.</div>";
        } else {
            // Check if required columns exist, if not add them
            $check_columns = $conn->query("SHOW COLUMNS FROM univent_events");
            $columns = [];
            while($row = $check_columns->fetch_assoc()) {
                $columns[] = $row['Field'];
            }
            
            if (!in_array('sponsor_name', $columns)) {
                $conn->query("ALTER TABLE univent_events 
                    ADD COLUMN sponsor_name VARCHAR(255) NULL,
                    ADD COLUMN sponsor_image TEXT NULL");
            }
            
            if (!in_array('event_logo', $columns)) {
                $conn->query("ALTER TABLE univent_events 
                    ADD COLUMN event_logo TEXT NULL,
                    ADD COLUMN short_description TEXT NULL,
                    ADD COLUMN volunteers_required INT DEFAULT 0");
            }

            // Insert event with all info
            $stmt = $conn->prepare("INSERT INTO univent_events 
                (event_name, event_date, event_time, event_venue, short_description, description, 
                organizer_id, sponsor_name, sponsor_image, event_logo, volunteers_required) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
            if ($stmt) {
                $stmt->bind_param("ssssssisssi", $event_name, $event_date, $event_time, $event_venue, 
                    $short_description, $description, $organizer_id, $sponsor_name, $sponsor_image, $file_path, $volunteers_required);
                if ($stmt->execute()) {
                    $_SESSION['event_created'] = true;
                    header("Location: event_list.php");
                    exit;
                } else {
                    $message = "<div class='error-msg'>❌ Error: " . htmlspecialchars($stmt->error) . "</div>";
                }
                $stmt->close();
            } else {
                $message = "<div class='error-msg'>❌ Database error: " . htmlspecialchars($conn->error) . "</div>";
            }
        }
    }
}

// Show success message only once
if (isset($_SESSION['event_created'])) {
    $message = "<div class='success-message'>✅ Event created successfully!</div>";
    $success = true;
    unset($_SESSION['event_created']);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event - UNIVENT</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        :root {
            --primary: #1a2a36;
            --secondary: #2c3e50;
            --accent: #b2a52d;
            --accent-light: rgba(178, 165, 45, 0.1);
            --text: #ecf0f1;
            --text-muted: rgba(236, 240, 241, 0.7);
            --bg-dark: #0f1923;
            --bg-darker: #0a1219;
            --success: #2ecc71;
            --error: #e74c3c;
            --border-radius: 8px;
            --transition: all 0.3s ease;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            line-height: 1.6;
        }

        .container {
            background: rgba(15, 25, 35, 0.95);
            border-radius: var(--border-radius);
            padding: 30px;
            width: 100%;
            max-width: 800px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(178, 165, 45, 0.1);
            position: relative;
            margin: 20px 0;
            transition: var(--transition);
        }
        #venue_option{
          background:black;
        }
        .container:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }
        
        .success-message {
            background: rgba(46, 204, 113, 0.1);
            border-left: 3px solid var(--success);
            padding: 15px 20px;
            margin: 0 0 25px 0;
            border-radius: 6px;
            color: #fff;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .success-message i {
            font-size: 1.2em;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        h2 {
            font-family: 'Orbitron', sans-serif;
            text-align: center;
            margin: 0 0 30px 0;
            color: var(--accent);
            font-size: 1.8rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            position: relative;
            padding-bottom: 12px;
            font-weight: 700;
        }
        
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: var(--accent);
            border-radius: 3px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
            transition: var(--transition);
        }
        
        .form-group:focus-within {
            transform: translateY(-2px);
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
        }
        
        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: var(--accent);
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            transition: var(--transition);
        }
        
        .form-group:focus-within label {
            color: var(--accent);
        }

        input[type="text"],
        input[type="date"],
        input[type="time"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(178, 165, 45, 0.1);
            border-radius: var(--border-radius);
            color: var(--text);
            font-family: 'Outfit', sans-serif;
            font-size: 0.95rem;
            transition: var(--transition);
            margin-bottom: 5px;
            box-shadow: var(--shadow);
        }
        
        input[type="text"]:focus,
        input[type="date"]:focus,
        input[type="time"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--accent);
            background: rgba(178, 165, 45, 0.05);
            box-shadow: 0 0 0 2px rgba(178, 165, 45, 0.3);
        }
    display: none;
    margin-top: -12px;
    margin-bottom: 24px;
  }

  label {
    color: #00ffff;
    font-weight: 600;
    display: block;
    margin-bottom: 8px;
    font-size: 1rem;
    letter-spacing: 0.3px;
  }
</style>
</head>
<body>
  <div class="container">
    <div class="header-container">
      <h2>Create New Event</h2>
      <div style="text-align: right; margin: 20px 0;">
        <a href="organizer_dashboard.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px; background: #b2a52d; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; transition: all 0.3s ease;">
          <i class="fas fa-tachometer-alt"></i> Back to Dashboard
        </a>
      </div>
    </div>
    <div class="message" id="message-container"><?= $message ?></div>

    <form method="POST" action="" enctype="multipart/form-data">
      <input type="text" name="event_name" placeholder="Event Title *" required autocomplete="off" />

      <div class="form-group">
        <label for="event_logo">Event Logo</label>
        <div class="file-upload">
          <input type="file" name="event_logo" id="event_logo" accept="image/*" required />
          <label for="event_logo" class="file-upload-label">
            <i class="fas fa-image"></i> Upload Event Logo (Required)
            <span class="file-name" id="event-logo-name">No file chosen</span>
          </label>
          <div class="file-hint">Recommended size: 500x500px, Max: 2MB</div>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="event_date">Event Date *</label>
          <input type="date" name="event_date" id="event_date" required />
        </div>
        <div class="form-group">
          <label for="event_time">Event Time *</label>
          <input type="time" name="event_time" id="event_time" required />
        </div>
      </div>

      <label for="short_description">Short Description *</label>
      <input type="text" name="short_description" id="short_description" 
             placeholder="A brief one-line description of your event (max 100 characters)" 
             maxlength="100" required />

      <label for="venue_option">Select Venue *</label>
      <select name="venue_option" id="venue_option" onchange="toggleCustomVenue()" required>
        <option value="">-- Select Venue --</option>
        <option value="KU Ground">KU Ground</option>
        <option value="Multipurpose">Multipurpose</option>
        <option value="CV Raman">CV Raman</option>
        <option value="Fountain">Fountain</option>
        <option value="other">Other (Enter manually)</option>
      </select>

      <input type="text" name="custom_venue" id="custom_venue" placeholder="Enter custom venue name" autocomplete="off" />

      <div class="form-row">
        <div class="form-group">
          <label for="sponsor_name">Sponsor Name (Optional)</label>
          <input type="text" id="sponsor_name" name="sponsor_name" placeholder="Enter sponsor name">
        </div>

        <div class="form-group">
          <label for="volunteers_required">Volunteers Required</label>
          <input type="number" id="volunteers_required" name="volunteers_required" 
                 min="0" max="1000" value="0" class="form-control">
          <small>Enter the number of volunteers needed for this event (0 if not applicable)</small>
        </div>
        <div class="form-group">
          <label for="sponsor_image">Sponsor Logo</label>
          <div class="file-upload">
            <input type="file" name="sponsor_image" id="sponsor_image" accept="image/*" />
            <label for="sponsor_image" class="file-upload-label">
              <i class="fas fa-upload"></i> Choose File
              <span class="file-name">No file chosen</span>
            </label>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="description">Event Description *</label>
        <textarea name="description" id="description" placeholder="Enter full event details..." rows="6" required></textarea>
        <div class="form-hint">This detailed description will be shown when users view the event details.</div>
      </div>

      <button type="submit" name="submit_event" class="btn btn-block">
        <i class="fas fa-plus-circle"></i> Create Event
      </button>
    </form>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize the custom venue field
      toggleCustomVenue();
      
      // Handle sponsor image file input
      const sponsorFileInput = document.getElementById('sponsor_image');
      const sponsorFileName = document.querySelector('.file-upload:has(#sponsor_image) .file-name');
      
      if (sponsorFileInput && sponsorFileName) {
        sponsorFileInput.addEventListener('change', function() {
          updateFileNameDisplay(this, sponsorFileName);
        });
      }
      
      // Handle event logo file input
      const eventLogoInput = document.getElementById('event_logo');
      const eventLogoName = document.getElementById('event-logo-name');
      
      if (eventLogoInput && eventLogoName) {
        eventLogoInput.addEventListener('change', function() {
          updateFileNameDisplay(this, eventLogoName);
          
          // Preview image
          if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
              // Create or update preview
              let preview = document.getElementById('event-logo-preview');
              if (!preview) {
                preview = document.createElement('div');
                preview.id = 'event-logo-preview';
                preview.style.marginTop = '10px';
                preview.style.textAlign = 'center';
                eventLogoInput.closest('.form-group').appendChild(preview);
              }
              preview.innerHTML = `
                <div style="margin: 10px 0;">
                  <img src="${e.target.result}" alt="Event Logo Preview" 
                       style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid var(--accent);" />
                </div>
              `;
            };
            reader.readAsDataURL(this.files[0]);
          }
        });
      }
      
      // Helper function to update file name display
      function updateFileNameDisplay(input, displayElement) {
        if (input.files && input.files.length > 0) {
          displayElement.textContent = input.files[0].name;
          displayElement.style.color = 'var(--text)';
        } else {
          displayElement.textContent = 'No file chosen';
          displayElement.style.color = 'rgba(255, 255, 255, 0.7)';
        }
      }
      
      // Auto fade out success message
      const successMsg = document.querySelector('.success-message');
      if (successMsg) {
        setTimeout(() => {
          successMsg.style.transition = 'opacity 0.5s ease';
          successMsg.style.opacity = '0';
          setTimeout(() => { 
            successMsg.style.display = 'none'; 
          }, 500);
        }, 5000);
      }
      
      // Set minimum date to today
      const today = new Date().toISOString().split('T')[0];
      document.getElementById('event_date').min = today;
    });
    
    function toggleCustomVenue() {
      const select = document.getElementById('venue_option');
      const customInput = document.getElementById('custom_venue');
      if (!select || !customInput) return;
      
      if (select.value === 'other') {
        customInput.style.display = 'block';
        customInput.required = true;
        customInput.focus();
      } else {
        customInput.style.display = 'none';
        customInput.required = false;
        customInput.value = '';
      }
    }
    
    // Form validation
    function validateForm(event) {
      const form = event.target;
      const requiredFields = form.querySelectorAll('[required]');
      let isValid = true;
      
      requiredFields.forEach(field => {
        if (!field.value.trim()) {
          field.style.borderColor = '#ff6b6b';
          isValid = false;
          
          // Add error message if not already present
          if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('error-msg')) {
            const errorMsg = document.createElement('div');
            errorMsg.className = 'error-msg';
            errorMsg.textContent = 'This field is required';
            errorMsg.style.margin = '-15px 0 15px';
            field.parentNode.insertBefore(errorMsg, field.nextSibling);
          }
        } else {
          field.style.borderColor = '';
          // Remove error message if exists
          if (field.nextElementSibling && field.nextElementSibling.classList.contains('error-msg')) {
            field.nextElementSibling.remove();
          }
        }
      });
      
      if (!isValid) {
        event.preventDefault();
        // Scroll to first error
        const firstError = form.querySelector('.error-msg');
        if (firstError) {
          firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
    }
    
    // Add form validation on submit
    const form = document.querySelector('form');
    if (form) {
      form.addEventListener('submit', validateForm);
    }
  </script>
</body>
</html>
