<?php
// Database connection (reuse everywhere)
$servername = "localhost";
$username = "root";
$password = "";
$database = "univent";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch resources
$sql = "SELECT id, filename, description, uploaded_at FROM resources ORDER BY uploaded_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>UNIVENT - Resources & Downloads</title>
<style>
    body {
        margin: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #2f6b3f;
        color: #d4f1c5;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        overflow-x: hidden;
    }
    header {
        padding: 20px 30px;
        font-size: 1.8rem;
        font-weight: bold;
        color: #b6d7a8;
        user-select: none;
        text-align: left;
        background: rgba(0,0,0,0.15);
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    main {
        max-width: 900px;
        margin: 30px auto 50px;
        padding: 0 20px;
        flex-grow: 1;
    }
    h1 {
        text-align: center;
        margin-bottom: 40px;
        font-weight: 700;
        color: #e0f2b8;
        animation: fadeInDown 1s ease forwards;
        opacity: 0;
    }
    .resource-item {
        background: rgba(255, 255, 255, 0.1);
        padding: 15px 25px;
        border-radius: 8px;
        margin-bottom: 18px;
        cursor: pointer;
        box-shadow: 0 0 10px #b6d7a8aa;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.6s forwards;
    }
    .resource-item:nth-child(1) { animation-delay: 0.1s; }
    .resource-item:nth-child(2) { animation-delay: 0.25s; }
    .resource-item:nth-child(3) { animation-delay: 0.4s; }
    .resource-item:nth-child(4) { animation-delay: 0.55s; }
    .resource-item:nth-child(5) { animation-delay: 0.7s; }
    .resource-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 0 15px #d4f1c5ff;
    }
    .resource-title {
        font-weight: 600;
        font-size: 1.2rem;
        color: #e6f0b0;
        margin-bottom: 6px;
    }
    .resource-desc {
        font-size: 1rem;
        line-height: 1.4;
        color: #c8dfa0;
        margin-bottom: 6px;
    }
    .resource-date {
        font-size: 0.9rem;
        color: #a4b786;
        margin-bottom: 8px;
    }
    a.download-link {
        color: #d4f1c5;
        text-decoration: underline;
        font-weight: 600;
    }
    a.download-link:hover {
        color: #f0fff0;
    }
    @keyframes fadeInDown {
        0% { opacity: 0; transform: translateY(-20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    @media (max-width: 600px) {
        header { font-size: 1.4rem; padding: 15px 20px; }
        main { margin: 20px 15px 40px; padding: 0 10px; }
        .resource-title { font-size: 1.1rem; }
    }
</style>
</head>
<body>

<header>UNIVENT</header>

<main>
    <h1>Resources & Downloads</h1>

    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="resource-item" tabindex="0">
                <div class="resource-title"><?= htmlspecialchars($row['filename']) ?></div>
                <div class="resource-desc"><?= nl2br(htmlspecialchars($row['description'])) ?></div>
                <div class="resource-date">
                    Uploaded on: <?= date("F j, Y, g:i a", strtotime($row['uploaded_at'])) ?>
                </div>
                <div>
                    <a href="download.php?id=<?= $row['id'] ?>" class="download-link">Download</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center; font-style: italic; margin-top: 40px;">No resources available yet.</p>
    <?php endif; ?>

</main>

</body>
</html>
