<?php
// aboutuspage.php
require_once 'config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';

// Get total members count from database
$members_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$members_count = mysqli_fetch_assoc($members_query)['total'];

// Get active discussions count (you can modify this based on your discussion table)
// For now using static value
$discussions_count = "500+";
$universities_count = "35+";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudentHub · About Us</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
    }

    body {
      background: linear-gradient(145deg, #f9fbfd 0%, #f0f5fa 100%);
      color: #1e2f4e;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    :root {
      --primary: #3a7ca5;
      --primary-dark: #1e4f6e;
      --accent: #f9c35c;
      --accent-soft: #fde3a7;
      --text-soft: #2c3f5c;
      --shadow: 0 12px 28px rgba(0, 30, 50, 0.1), 0 4px 12px rgba(0, 20, 40, 0.06);
    }

    .wrapper {
      max-width: 1300px;
      margin: 0 auto;
      padding: 1.5rem 2rem;
      flex: 1;
    }

    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: rgba(255, 255, 255, 0.7);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      padding: 0.9rem 2.5rem;
      border-radius: 60px;
      box-shadow: var(--shadow);
      margin-bottom: 2.5rem;
      border: 1px solid rgba(255, 255, 255, 0.6);
    }

    .logo {
      font-size: 1.8rem;
      font-weight: 700;
      background: linear-gradient(135deg, var(--primary-dark), #2b6c9e);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      letter-spacing: -0.5px;
    }

    .logo i {
      background: none;
      -webkit-text-fill-color: var(--primary);
      margin-right: 6px;
    }

    .nav-links {
      display: flex;
      gap: 2rem;
      align-items: center;
    }

    .nav-links a {
      text-decoration: none;
      font-weight: 550;
      color: var(--text-soft);
      padding: 0.5rem 1rem;
      border-radius: 40px;
      transition: all 0.2s ease;
      font-size: 1.05rem;
    }

    .nav-links a i {
      margin-right: 8px;
      color: var(--primary);
    }

    .nav-links a:hover {
      background: var(--accent-soft);
      color: var(--primary-dark);
      transform: translateY(-2px);
    }

    .nav-links a.active {
      background: var(--primary);
      color: white;
    }

    .nav-links a.active i {
      color: white;
    }

    .user-greeting {
      background: var(--accent-soft);
      padding: 0.3rem 1rem;
      border-radius: 30px;
      font-size: 0.95rem;
      font-weight: 600;
    }

    .user-greeting i {
      color: var(--primary);
      margin-right: 5px;
    }

    .page-title {
      font-size: 2.2rem;
      font-weight: 600;
      margin-bottom: 1.8rem;
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--primary-dark);
      border-left: 8px solid var(--accent);
      padding-left: 1.5rem;
    }

    .about-glass {
      background: rgba(255, 255, 255, 0.6);
      border-radius: 50px;
      padding: 2.5rem;
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
      box-shadow: var(--shadow);
      border: 1px solid rgba(255, 255, 255, 0.7);
    }

    .stats-container {
      display: flex;
      gap: 1.5rem;
      margin: 2.5rem 0;
      flex-wrap: wrap;
    }

    .stat-item {
      background: white;
      padding: 1rem 2rem;
      border-radius: 40px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }

    .stat-item i {
      font-size: 2rem;
      color: var(--primary);
      margin-right: 10px;
    }

    .footer-note {
      margin-top: 3rem;
      text-align: center;
      color: #5e7a99;
      font-size: 0.95rem;
      border-top: 2px dashed rgba(58,124,165,0.2);
      padding-top: 1.8rem;
    }

    .logout-btn {
      background: #ff6b6b;
      color: white !important;
      padding: 0.5rem 1.5rem !important;
    }

    .logout-btn:hover {
      background: #ff5252;
    }

    @media (max-width: 700px) {
      .navbar {
        flex-direction: column;
        gap: 1rem;
      }
      .stats-container {
        justify-content: center;
      }
    }
  </style>
</head>
<body>
<div class="wrapper">
  <nav class="navbar">
    <div class="logo"><i class="fas fa-comment-dots"></i> StudentHub</div>
    <div class="nav-links">
      <a href="homepage.php"><i class="fas fa-home"></i>Home</a>
      <a href="servicepage.php"><i class="fas fa-users"></i>Services</a>
      <a href="aboutuspage.php" class="active"><i class="fas fa-graduation-cap"></i>About</a>
      <a href="profilepage.php"><i class="fas fa-user-circle"></i>Profile</a>
      
      <?php if($is_logged_in): ?>
        <span class="user-greeting"><i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?></span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Logout</a>
      <?php else: ?>
        <a href="login.php"><i class="fas fa-sign-in-alt"></i>Login</a>
      <?php endif; ?>
    </div>
  </nav>

  <h2 class="page-title"><i class="fas fa-graduation-cap"></i> about StudentHub</h2>
  <div class="about-glass">
    <p style="font-size:1.4rem; margin-bottom:1rem;">🌟 <strong>for students, by students</strong></p>
    <p style="font-size:1.1rem; max-width:800px;">StudentHub is a cozy online forum where learners connect, discuss academic topics, share project ideas, and support each other through exams and career decisions. We believe in friendly, respectful exchange — just like a campus coffee shop.</p>
    
    <div class="stats-container">
      <div class="stat-item">
        <i class="fas fa-user-friends"></i> 
        <strong><?php echo number_format($members_count ?: 2300); ?>+</strong> members
      </div>
      <div class="stat-item">
        <i class="fas fa-comments"></i> 
        <strong><?php echo $discussions_count; ?></strong> daily discussions
      </div>
      <div class="stat-item">
        <i class="fas fa-map-pin"></i> 
        <strong><?php echo $universities_count; ?></strong> universities
      </div>
    </div>

    <?php if(!$is_logged_in): ?>
      <div style="text-align: center; margin-top: 2rem;">
        <a href="register.php" style="background: var(--primary); color: white; padding: 1rem 2.5rem; border-radius: 40px; text-decoration: none; font-weight: 600; display: inline-block;">
          <i class="fas fa-user-plus"></i> Join Our Community Today
        </a>
      </div>
    <?php else: ?>
      <div style="text-align: center; margin-top: 2rem; background: var(--accent-soft); padding: 1rem; border-radius: 40px;">
        <i class="fas fa-check-circle" style="color: var(--primary);"></i> 
        Thank you for being part of our community since <?php echo date('F Y', strtotime($_SESSION['joined_date'] ?? '2024-09-01')); ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="footer-note">
    <i class="fas fa-smile-wink"></i> student community – learn, share, grow together
  </div>
</div>
</body>
</html>