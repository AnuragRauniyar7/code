<?php
// nav.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<style>
  nav {
    width: 100%;
    background-color: #f4a261; /* terracotta orange */
    padding: 15px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: fixed;
    top: 0;
    z-index: 1000;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    font-family: 'Outfit', sans-serif;
  }
  .brand {
    font-family: 'Orbitron', sans-serif;
    font-size: 1.8rem;
    font-weight: bold;
    color: #2a2a2a;
  }
  .nav-right {
    display: flex;
    gap: 25px;
    align-items: center;
  }
  .nav-right a {
    color: #2a2a2a;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.05rem;
    padding-bottom: 4px;
    border-bottom: 3px solid transparent;
    transition: all 0.3s ease;
  }
  .nav-right a:hover {
    color: #e76f51; /* darker terracotta */
  }
  .nav-right a.active {
    border-bottom: 3px solid #e76f51;
    color: #e76f51;
  }
  .profile-icon {
    width: 32px;
    height: 32px;
    background: #e76f51;
    border-radius: 50%;
    text-align: center;
    line-height: 32px;
    font-size: 16px;
    color: #fff;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }
  .profile-icon:hover {
    background: #c75b3a;
  }
</style>

<nav>
  <div class="brand">UNIVENT</div>
  <div class="nav-right">
    <a href="home_dashboard.php" class="<?= $currentPage == 'home_dashboard.php' ? 'active' : '' ?>">Home</a>
    <a href="event_list.php" class="<?= $currentPage == 'event_list.php' ? 'active' : '' ?>">Event</a>
    <a href="contact.php" class="<?= $currentPage == 'contact.php' ? 'active' : '' ?>">Contact</a>
    <a href="blog.php" class="<?= $currentPage == 'blog.php' ? 'active' : '' ?>">Blog</a>
    <a href="profile.php" class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
      <div class="profile-icon" title="Profile">P</div>
    </a>
  </div>
</nav>
