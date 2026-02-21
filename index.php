<?php
// index.php - Main SPA with PHP backend integration
require_once 'config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
$user_id = $is_logged_in ? $_SESSION['user_id'] : 0;

// Get real statistics from database
$total_users_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$total_users = mysqli_fetch_assoc($total_users_query)['total'] ?: 2300;

$online_users_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
$online_users = mysqli_fetch_assoc($online_users_query)['total'] ?: 230;

// Get daily discussions count (you can create a discussions table later)
$daily_discussions = 500; // Static for now

// Get universities count
$universities_query = mysqli_query($conn, "SELECT COUNT(DISTINCT university) as total FROM users WHERE university IS NOT NULL AND university != ''");
$universities_count = mysqli_fetch_assoc($universities_query)['total'] ?: 35;

// Get user data if logged in
$user_data = null;
if ($is_logged_in) {
    $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
    $user_data = mysqli_fetch_assoc($user_query);
}

// Handle registration form submission
$register_error = '';
$register_success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_submit'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($fullname) || empty($email) || empty($password)) {
        $register_error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $register_error = "Invalid email format";
    } elseif (strlen($password) < 6) {
        $register_error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $register_error = "Passwords do not match";
    } else {
        $check_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check_email) > 0) {
            $register_error = "Email already registered";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (fullname, email, password, joined_date) VALUES ('$fullname', '$email', '$hashed_password', NOW())";
            
            if (mysqli_query($conn, $sql)) {
                $new_user_id = mysqli_insert_id($conn);
                mysqli_query($conn, "INSERT INTO user_profiles (user_id) VALUES ($new_user_id)");
                $register_success = "Registration successful! You can now login.";
            } else {
                $register_error = "Registration failed: " . mysqli_error($conn);
            }
        }
    }
}

// Handle login form submission
$login_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login_submit'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $login_error = "Email and password are required";
    } else {
        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['logged_in'] = true;
                
                mysqli_query($conn, "UPDATE users SET last_login = NOW() WHERE id = " . $user['id']);
                
                // Refresh the page to reflect login state
                echo "<script>window.location.href='index.php';</script>";
                exit();
            } else {
                $login_error = "Invalid email or password";
            }
        } else {
            $login_error = "Invalid email or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudentHub · community forum <?php echo $is_logged_in ? '- Welcome ' . htmlspecialchars($user_name) : ''; ?></title>
  <!-- Font Awesome 6 (free) for icons -->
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

    /* student‑friendly palette */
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

    /* layout */
    .wrapper {
      max-width: 1300px;
      margin: 0 auto;
      padding: 1.5rem 2rem;
      flex: 1;
    }

    /* header + navigation */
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
      cursor: pointer;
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

    .logout-btn {
      background: #ff6b6b;
      color: white !important;
      padding: 0.5rem 1.5rem !important;
    }

    .logout-btn:hover {
      background: #ff5252 !important;
    }

    /* page title */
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

    /* cards, glassmorphism */
    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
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

    /* forms */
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

    /* tag group (academic categories) */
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

    .announcement-badge {
      background: var(--accent-soft);
      border-left: 5px solid var(--accent);
      padding: 1rem 1.5rem;
      border-radius: 40px;
      margin: 1.8rem 0 0;
      font-weight: 500;
    }

    /* profile page specifics */
    .profile-header {
      display: flex;
      gap: 2.5rem;
      align-items: center;
      background: var(--card-glass);
      backdrop-filter: blur(8px);
      border-radius: 50px;
      padding: 2rem 2.5rem;
      border: 1px solid white;
    }

    .avatar {
      background: var(--accent);
      width: 120px;
      height: 120px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 4rem;
      color: white;
      box-shadow: 0 15px 20px rgba(249,195,92,0.3);
    }

    .stat-badge {
      background: white;
      border-radius: 30px;
      padding: 0.4rem 1.2rem;
      font-weight: 600;
      color: var(--primary-dark);
      border: 1px solid var(--primary-light);
    }

    .error-message {
      background: #f8d7da;
      color: #721c24;
      padding: 0.8rem;
      border-radius: 30px;
      margin-bottom: 1rem;
      text-align: center;
    }

    .success-message {
      background: #d4edda;
      color: #155724;
      padding: 0.8rem;
      border-radius: 30px;
      margin-bottom: 1rem;
      text-align: center;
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
    }

    /* footer */
    .footer-note {
      margin-top: 3rem;
      text-align: center;
      color: #5e7a99;
      font-size: 0.95rem;
      border-top: 2px dashed rgba(58,124,165,0.2);
      padding-top: 1.8rem;
    }

    /* responsive */
    @media (max-width: 700px) {
      .navbar {
        flex-direction: column;
        gap: 1rem;
      }
      .profile-header {
        flex-direction: column;
        text-align: center;
      }
    }
  </style>
</head>
<body>
<div class="wrapper">
  <!-- ========== SAME NAVIGATION ALL PAGES ========== -->
  <nav class="navbar">
    <div class="logo"><i class="fas fa-comment-dots"></i> StudentHub</div>
    <div class="nav-links">
      <a onclick="switchPage('home')" id="nav-home" class="active"><i class="fas fa-home"></i>Home</a>
      <a onclick="switchPage('services')" id="nav-services"><i class="fas fa-users"></i>Services</a>
      <a onclick="switchPage('about')" id="nav-about"><i class="fas fa-graduation-cap"></i>About</a>
      <a onclick="switchPage('profile')" id="nav-profile"><i class="fas fa-user-circle"></i>Profile</a>
      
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

  <!-- ========== PAGE CONTAINER (DYNAMIC VIEWS) ========== -->
  <div id="page-content">
    <!-- initial page will be loaded via JavaScript -->
  </div>

  <div class="footer-note">
    <i class="fas fa-smile-wink"></i> student community – learn, share, grow together
    <br>
    <span style="font-size: 0.8rem;"><?php echo date('Y'); ?> • v1.0 • <?php echo number_format($total_users); ?> members</span>
  </div>
</div>

<script>
  // Pass PHP variables to JavaScript
  const phpVars = {
    isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
    userName: '<?php echo htmlspecialchars($user_name); ?>',
    totalUsers: <?php echo $total_users; ?>,
    onlineUsers: <?php echo $online_users; ?>,
    dailyDiscussions: <?php echo $daily_discussions; ?>,
    universitiesCount: <?php echo $universities_count; ?>,
    userData: <?php echo json_encode($user_data); ?>
  };

  const contentDiv = document.getElementById('page-content');

  function switchPage(pageId) {
    // Update active class on nav
    document.querySelectorAll('.nav-links a').forEach(link => {
      link.classList.remove('active');
    });
    document.getElementById('nav-' + pageId).classList.add('active');

    // Render corresponding page
    if (pageId === 'home') renderHome();
    else if (pageId === 'services') renderServices();
    else if (pageId === 'about') renderAbout();
    else if (pageId === 'profile') renderProfile();
  }

  // ---------- HOME (registration + login) ----------
  function renderHome() {
    let html = `
      <h2 class="page-title"><i class="fas fa-door-open" style="color:var(--accent);"></i> ${phpVars.isLoggedIn ? 'dashboard' : 'join the community'}</h2>
      <div class="card-grid">
    `;

    if (!phpVars.isLoggedIn) {
      // Registration card
      html += `
        <div class="card">
          <h3><i class="fas fa-user-plus" style="color:var(--primary);"></i> register</h3>
          <form method="POST" action="">
            <input type="hidden" name="register_submit" value="1">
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
            <div class="form-group">
              <label><i class="fas fa-lock"></i> confirm password</label>
              <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn"><i class="fas fa-check-circle"></i> sign up</button>
          </form>
          <p style="margin-top:1rem; font-size:0.9rem; color:#4d6279;"><i class="fas fa-shield-alt"></i> already have an account? login below</p>
        </div>
        
        <!-- login card -->
        <div class="card">
          <h3><i class="fas fa-key" style="color:var(--accent);"></i> login</h3>
          <form method="POST" action="">
            <input type="hidden" name="login_submit" value="1">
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
      `;
    } else {
      // Dashboard cards for logged-in users
      html += `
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
      `;
    }

    // today's buzz card - shown to everyone
    html += `
        <div class="card" style="background: rgba(249,195,92,0.15);">
          <h3><i class="fas fa-bullhorn"></i> today's buzz</h3>
          <p><i class="fas fa-regular fa-newspaper"></i> 8 new study groups formed this week.</p>
          <p><i class="fas fa-rocket"></i> project fair: submit your idea in service page.</p>
          <div class="topic-tags" style="justify-content:center;">
            <span class="tag"><i class="fas-regular fa-message"></i> ${phpVars.onlineUsers}+ online</span>
          </div>
        </div>
      </div>
    `;

    contentDiv.innerHTML = html;
  }

  // ---------- SERVICES (academic discussions) ----------
  function renderServices() {
    contentDiv.innerHTML = `
      <h2 class="page-title"><i class="fas fa-chalkboard-teacher"></i> academic hub</h2>
      <div class="card-grid">
        <!-- academic discussion -->
        <div class="card">
          <h3><i class="fas fa-book-open"></i> academic discussion</h3>
          <div class="topic-tags">
            <span class="tag"><i class="fas fa-square-root-alt"></i> calculus</span>
            <span class="tag"><i class="fas fa-flask"></i> physics</span>
            <span class="tag"><i class="fas fa-code"></i> programming</span>
            <span class="tag"><i class="fas fa-landmark"></i> history</span>
          </div>
          <p style="margin-top:1rem;"><i class="fas fa-comments" style="color:var(--primary);"></i> latest: "looking for group to prepare discrete math midterm"</p>
        </div>
        <!-- project ideas -->
        <div class="card">
          <h3><i class="fas fa-lightbulb"></i> project ideas</h3>
          <ul style="margin-left:1.5rem; line-height:1.8;">
            <li>🌱 campus sustainability app</li>
            <li>🧠 AI study buddy – nlp chatbot</li>
            <li>📱 peer tutoring matching platform</li>
          </ul>
          <p class="tag" style="margin-top:0.8rem;"><i class="fas-regular fa-plus"></i> ${phpVars.isLoggedIn ? 'submit your idea' : '<a href="login.php" style="color:var(--primary);">login to submit</a>'}</p>
        </div>
        <!-- exam preparation -->
        <div class="card">
          <h3><i class="fas fa-pencil-alt"></i> exam preparation</h3>
          <div class="topic-tags">
            <span class="tag">midterm megathread</span>
            <span class="tag">flashcards</span>
            <span class="tag">past papers</span>
          </div>
          <p><i class="fas fa-star" style="color:var(--accent);"></i> upcoming: CS50 review session (fri 4pm)</p>
        </div>
        <!-- career guidance -->
        <div class="card">
          <h3><i class="fas fa-briefcase"></i> career guidance</h3>
          <p>🔹 resume review workshop (dec 10)</p>
          <p>🔹 internship stories from seniors</p>
          <p><i class="fas fa-user-tie"></i> "how to prepare for tech interviews" — thread</p>
        </div>
      </div>
      <!-- announcements section -->
      <div class="announcement-badge">
        <i class="fas fa-bullhorn" style="font-size:1.5rem; margin-right:10px; color:var(--primary-dark);"></i> 
        <strong>📢 announcements:</strong> winter hackathon registrations open • library hours extended • new mentorship program
      </div>
    `;
  }

  // ---------- ABOUT PAGE (friendly) ----------
  function renderAbout() {
    contentDiv.innerHTML = `
      <h2 class="page-title"><i class="fas fa-graduation-cap"></i> about StudentHub</h2>
      <div style="background: rgba(255,255,255,0.6); border-radius:50px; padding:2.5rem; backdrop-filter:blur(6px);">
        <p style="font-size:1.4rem; margin-bottom:1rem;">🌟 <strong>for students, by students</strong></p>
        <p style="font-size:1.1rem; max-width:800px;">StudentHub is a cozy online forum where learners connect, discuss academic topics, share project ideas, and support each other through exams and career decisions. We believe in friendly, respectful exchange — just like a campus coffee shop. </p>
        <div style="display:flex; gap:1.5rem; margin:2.5rem 0; flex-wrap:wrap;">
          <div><i class="fas fa-user-friends fa-2x" style="color:var(--primary);"></i><br> ${phpVars.totalUsers}+ members</div>
          <div><i class="fas fa-comments fa-2x" style="color:var(--primary);"></i><br> ${phpVars.dailyDiscussions}+ daily discussions</div>
          <div><i class="fas fa-map-pin fa-2x" style="color:var(--primary);"></i><br> ${phpVars.universitiesCount}+ universities</div>
        </div>
        <p><i class="fas fa-heart" style="color:#f15b5b;"></i>  Come as you are, ask anything, and grow together.</p>
      </div>
    `;
  }

  // ---------- PROFILE PAGE ----------
  function renderProfile() {
    if (!phpVars.isLoggedIn) {
      contentDiv.innerHTML = `
        <h2 class="page-title"><i class="fas fa-id-card"></i> your profile</h2>
        <div style="text-align: center; padding: 3rem; background: white; border-radius: 50px;">
          <i class="fas fa-lock" style="font-size: 4rem; color: var(--primary);"></i>
          <h3 style="margin: 1rem 0;">Please login to view your profile</h3>
          <a href="login.php" class="btn" style="width: auto; padding: 0.8rem 2.5rem; display: inline-block;">Login</a>
          <a href="register.php" class="btn btn-accent" style="width: auto; padding: 0.8rem 2.5rem; display: inline-block; margin-left: 1rem;">Register</a>
        </div>
      `;
      return;
    }

    const user = phpVars.userData || {};
    const avatarLetter = (phpVars.userName.charAt(0) || 'U').toUpperCase();
    const joinedDate = user.joined_date ? new Date(user.joined_date).toLocaleString('default', { month: 'short', year: 'numeric' }) : 'Sep 2024';

    contentDiv.innerHTML = `
      <h2 class="page-title"><i class="fas fa-id-card"></i> your profile</h2>
      <div class="profile-header">
        <div class="avatar">
          ${avatarLetter}
        </div>
        <div style="flex:1;">
          <h2 style="font-size:2.3rem;">${phpVars.userName}</h2>
          <p style="display:flex; gap:20px; flex-wrap:wrap; margin:0.8rem 0;">
            <span class="stat-badge"><i class="fas fa-envelope"></i> ${user.email || 'student@studenthub'}</span>
            <span class="stat-badge"><i class="fas fa-map-marker-alt"></i> ${user.course || 'computer science'} ${user.year_of_study ? "'" + user.year_of_study.slice(0,2) : "'26"}</span>
          </p>
          <p><i class="fas fa-medal" style="color:var(--accent);"></i>  <strong>${user.posts_count || 124} posts</strong>  ·  joined ${joinedDate}</p>
        </div>
      </div>

      <div style="margin-top:2.5rem; display:grid; grid-template-columns:1fr 1fr; gap:2rem;">
        <div class="card">
          <h3><i class="fas fa-star"></i> recent activity</h3>
          <ul style="list-style-type: none;">
            <li><i class="fas fa-reply"></i> commented on "algorithms study plan"</li>
            <li><i class="fas fa-plus-circle"></i> added project idea: eco‑track</li>
            <li><i class="fas fa-question"></i> asked about internship apps</li>
          </ul>
        </div>
        <div class="card">
          <h3><i class="fas fa-cog"></i> settings</h3>
          <p><i class="fas fa-bell"></i> notifications · privacy · display</p>
          <p style="margin-top:1rem;"><i class="fas fa-palette"></i> student theme active</p>
        </div>
      </div>
      <div style="margin-top:1.5rem; background:white; border-radius:40px; padding:1rem 2rem; text-align:center;">
        <i class="fas fa-pen"></i>  <a href="profilepage.php" style="color:var(--primary);">edit full profile</a> — click to update your information
      </div>
    `;
  }

  // Initial load
  window.onload = () => {
    <?php
    // Set initial page based on URL parameter or default to home
    $initial_page = isset($_GET['page']) ? $_GET['page'] : 'home';
    ?>
    switchPage('<?php echo $initial_page; ?>');
  };
</script>

<?php if($register_error): ?>
  <script>
    alert('Registration Error: <?php echo addslashes($register_error); ?>');
  </script>
<?php endif; ?>

<?php if($register_success): ?>
  <script>
    alert('<?php echo addslashes($register_success); ?>');
  </script>
<?php endif; ?>

<?php if($login_error): ?>
  <script>
    alert('Login Error: <?php echo addslashes($login_error); ?>');
  </script>
<?php endif; ?>

<!-- extra inline for demo consistency -->
<noscript>enable JavaScript for multi-page navigation</noscript>
</body>
</html>