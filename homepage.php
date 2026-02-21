<?php
// homepage.php
require_once 'config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
$user_id = $is_logged_in ? $_SESSION['user_id'] : 0;

// Get statistics from database
$total_users_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$total_users = mysqli_fetch_assoc($total_users_query)['total'];

// Get online users (active in last 5 minutes - you can adjust this)
$online_users_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
$online_users = mysqli_fetch_assoc($online_users_query)['total'];

// Get recent study groups count (you can create a groups table later)
$study_groups = 8; // Static for now, can be dynamic when you add groups table

// If user is logged in, redirect to dashboard or show personalized content
if ($is_logged_in) {
    // You can add any logged-in specific logic here
    $user_data_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
    $user_data = mysqli_fetch_assoc($user_data_query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudentHub · Home <?php echo $is_logged_in ? '- Welcome ' . htmlspecialchars($user_name) : ''; ?></title>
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
      --primary-light: #6c9fd1;
      --primary: #3a7ca5;
      --primary-dark: #1e4f6e;
      --accent: #f9c35c;
      --accent-soft: #fde3a7;
      --card-bg: rgba(255, 255, 255, 0.8);
      --card-glass: rgba(255, 255, 255, 0.7);
      --text-dark: #1e2f4e;
      --text-soft: #2c3f5c;
      --shadow: 0 12px 28px rgba(0, 30, 50, 0.1), 0 4px 12px rgba(0, 20, 40, 0.06);
      --border-radius-card: 28px;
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
      flex-wrap: wrap;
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
      padding: 0.5rem 1.5rem;
      border-radius: 40px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }

    .user-greeting i {
      color: var(--primary);
    }

    .logout-btn {
      background: #ff6b6b;
      color: white !important;
      padding: 0.5rem 1.5rem !important;
    }

    .logout-btn:hover {
      background: #ff5252 !important;
    }

    .welcome-banner {
      background: linear-gradient(135deg, var(--accent-soft), #fff);
      border-radius: 40px;
      padding: 1.5rem 2rem;
      margin-bottom: 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1rem;
      box-shadow: var(--shadow);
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

    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
    }

    .card {
      background: var(--card-glass);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border-radius: var(--border-radius-card);
      padding: 1.8rem 1.5rem;
      box-shadow: var(--shadow);
      border: 1px solid rgba(255, 255, 255, 0.7);
      transition: 0.25s ease;
    }

    .card:hover {
      transform: scale(1.02);
      background: rgba(255, 255, 255, 0.9);
    }

    .card h3 {
      font-size: 1.7rem;
      margin-bottom: 1.2rem;
      color: var(--primary-dark);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .form-group {
      margin-bottom: 1.4rem;
    }

    .form-group label {
      display: block;
      font-weight: 600;
      margin-bottom: 6px;
      color: var(--text-soft);
    }

    .form-control {
      width: 100%;
      padding: 0.9rem 1.2rem;
      border: 2px solid rgba(58, 124, 165, 0.2);
      border-radius: 40px;
      font-size: 1rem;
      background: rgba(255,255,255,0.7);
      transition: 0.2s;
    }

    .form-control:focus {
      border-color: var(--primary);
      outline: none;
      background: white;
      box-shadow: 0 0 0 4px rgba(58,124,165,0.15);
    }

    .btn {
      background: var(--primary);
      border: none;
      color: white;
      font-weight: 600;
      padding: 0.9rem 2rem;
      border-radius: 40px;
      font-size: 1.1rem;
      cursor: pointer;
      transition: 0.15s;
      box-shadow: 0 8px 16px rgba(58,124,165,0.3);
      width: 100%;
      border: 1px solid rgba(255,255,255,0.3);
    }

    .btn i {
      margin-right: 8px;
    }

    .btn:hover {
      background: var(--primary-dark);
      transform: translateY(-3px);
      box-shadow: 0 15px 25px rgba(30,79,110,0.3);
    }

    .btn-accent {
      background: var(--accent);
      color: #1e2f4e;
    }

    .btn-accent:hover {
      background: #f5b43c;
    }

    .topic-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 0.8rem;
      margin: 1.5rem 0 0.5rem;
    }

    .tag {
      background: rgba(58,124,165,0.1);
      padding: 0.6rem 1.4rem;
      border-radius: 40px;
      font-weight: 600;
      font-size: 0.95rem;
      color: var(--primary-dark);
      border: 1px solid rgba(58,124,165,0.3);
      transition: 0.1s;
      cursor: default;
    }

    .tag i {
      margin-right: 6px;
      color: var(--primary);
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 1rem;
      margin-top: 1rem;
    }

    .stat-item {
      text-align: center;
      padding: 0.5rem;
    }

    .stat-number {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--primary-dark);
    }

    .stat-label {
      font-size: 0.9rem;
      color: var(--text-soft);
    }

    .footer-note {
      margin-top: 3rem;
      text-align: center;
      color: #5e7a99;
      font-size: 0.95rem;
      border-top: 2px dashed rgba(58,124,165,0.2);
      padding-top: 1.8rem;
    }

    @media (max-width: 700px) {
      .navbar {
        flex-direction: column;
        gap: 1rem;
      }
      .nav-links {
        justify-content: center;
      }
      .welcome-banner {
        flex-direction: column;
        text-align: center;
      }
    }
  </style>
</head>
<body>
<div class="wrapper">
  <nav class="navbar">
    <div class="logo"><i class="fas fa-comment-dots"></i> StudentHub</div>
    <div class="nav-links">
      <a href="homepage.php" class="active"><i class="fas fa-home"></i>Home</a>
      <a href="servicepage.php"><i class="fas fa-users"></i>Services</a>
      <a href="aboutuspage.php"><i class="fas fa-graduation-cap"></i>About</a>
      <a href="profilepage.php"><i class="fas fa-user-circle"></i>Profile</a>
      
      <?php if($is_logged_in): ?>
        <span class="user-greeting">
          <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
        </span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Logout</a>
      <?php endif; ?>
    </div>
  </nav>

  <?php if($is_logged_in): ?>
    <!-- Welcome banner for logged-in users -->
    <div class="welcome-banner">
      <div>
        <i class="fas fa-hand-wave" style="font-size: 2rem; color: var(--primary);"></i>
        <h3 style="margin-top: 0.5rem;">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h3>
        <p>Your study streak continues 🔥</p>
      </div>
      <div style="display: flex; gap: 1rem;">
        <div style="text-align: center;">
          <div style="font-size: 1.5rem; font-weight: bold;"><?php echo $user_data['posts_count'] ?? 0; ?></div>
          <div>Posts</div>
        </div>
        <div style="text-align: center;">
          <div style="font-size: 1.5rem; font-weight: bold;">3</div>
          <div>Notifications</div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <h2 class="page-title"><i class="fas fa-door-open" style="color:var(--accent);"></i> <?php echo $is_logged_in ? 'dashboard' : 'join the community'; ?></h2>
  
  <div class="card-grid">
    <?php if(!$is_logged_in): ?>
      <!-- registration card - only show when not logged in -->
      <div class="card">
        <h3><i class="fas fa-user-plus" style="color:var(--primary);"></i> register</h3>
        <form action="register.php" method="GET">
          <div class="form-group">
            <label><i class="far fa-user"></i> full name</label>
            <input type="text" name="fullname" class="form-control" placeholder="e.g., Alex Rivera" required>
          </div>
          <div class="form-group">
            <label><i class="far fa-envelope"></i> email</label>
            <input type="email" name="email" class="form-control" placeholder="student@college.edu" required>
          </div>
          <div class="form-group">
            <label><i class="fas fa-lock"></i> password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          </div>
          <button type="submit" class="btn"><i class="fas fa-check-circle"></i> sign up</button>
        </form>
        <p style="margin-top:1rem; font-size:0.9rem; color:#4d6279;"><i class="fas fa-shield-alt"></i> already have an account? login below</p>
      </div>
      
      <!-- login card - only show when not logged in -->
      <div class="card">
        <h3><i class="fas fa-key" style="color:var(--accent);"></i> login</h3>
        <form action="login.php" method="POST">
          <div class="form-group">
            <label><i class="far fa-envelope"></i> email</label>
            <input type="email" name="email" class="form-control" placeholder="student@college.edu" required>
          </div>
          <div class="form-group">
            <label><i class="fas fa-lock"></i> password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          </div>
          <button type="submit" class="btn btn-accent"><i class="fas fa-sign-in-alt"></i> log in</button>
        </form>
        <div style="margin-top:1.5rem; background:#eaf2f9; border-radius:30px; padding:0.8rem; text-align:center;">
          <i class="fas fa-comment"></i> demo: use registered account
        </div>
      </div>
    <?php else: ?>
      <!-- Dashboard cards for logged-in users -->
      <div class="card">
        <h3><i class="fas fa-bell"></i> notifications</h3>
        <p>🔔 3 new replies to your posts</p>
        <p>📅 Study group meeting today at 5pm</p>
        <p>💬 New message from Sarah</p>
      </div>
      
      <div class="card">
        <h3><i class="fas fa-clock"></i> recent activity</h3>
        <p>• Commented on "Algorithms discussion"</p>
        <p>• Joined "Web Dev Study Group"</p>
        <p>• Posted project idea: EcoTrack</p>
      </div>
      
      <div class="card">
        <h3><i class="fas fa-tasks"></i> upcoming deadlines</h3>
        <p>📚 CS50 Assignment - Due Friday</p>
        <p>📝 Group Project Proposal - Dec 10</p>
        <p>🎯 Career Fair Registration - Dec 15</p>
      </div>
    <?php endif; ?>

    <!-- today's buzz card - shown to everyone -->
    <div class="card" style="background: rgba(249,195,92,0.15);">
      <h3><i class="fas fa-bullhorn"></i> today's buzz</h3>
      <p><i class="fas fa-regular fa-newspaper"></i> <?php echo $study_groups; ?> new study groups formed this week.</p>
      <p><i class="fas fa-rocket"></i> project fair: submit your idea in service page.</p>
      <div class="stats-grid">
        <div class="stat-item">
          <div class="stat-number"><?php echo number_format($total_users); ?></div>
          <div class="stat-label">total members</div>
        </div>
        <div class="stat-item">
          <div class="stat-number"><?php echo $online_users ?: '25'; ?>+</div>
          <div class="stat-label">online now</div>
        </div>
        <div class="stat-item">
          <div class="stat-number">12</div>
          <div class="stat-label">active groups</div>
        </div>
      </div>
    </div>
  </div>

  <?php if(!$is_logged_in): ?>
    <!-- Quick links for non-logged in users -->
    <div style="margin-top: 2rem; text-align: center;">
      <p style="font-size: 1.2rem;">🌟 Already part of our community? <a href="login.php" style="color: var(--primary); font-weight: 600;">Login here</a></p>
    </div>
  <?php endif; ?>

  <div class="footer-note">
    <i class="fas fa-smile-wink"></i> student community – learn, share, grow together
    <br>
    <span style="font-size: 0.8rem;"><?php echo date('Y'); ?> • v1.0</span>
  </div>
</div>
</body>
</html>