<?php
// servicepage.php
require_once 'config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
$user_id = $is_logged_in ? $_SESSION['user_id'] : 0;

// Get discussion categories from database (you can create a categories table later)
// For now, using static data that could be replaced with database queries

// Handle idea submission (if you want to add this feature)
$idea_submitted = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_idea']) && $is_logged_in) {
    $idea_title = mysqli_real_escape_string($conn, $_POST['idea_title']);
    $idea_description = mysqli_real_escape_string($conn, $_POST['idea_description']);
    $idea_category = mysqli_real_escape_string($conn, $_POST['idea_category']);
    
    // You can insert into a projects_ideas table here
    // For now, just set a flag
    $idea_submitted = true;
}

// Get online users count
$online_users_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
$online_users = mysqli_fetch_assoc($online_users_query)['total'] ?: 23;

// Get total discussions count (you can create a discussions table later)
$total_discussions = 156; // Static for now
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudentHub · Services & Discussions</title>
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
      --card-glass: rgba(255, 255, 255, 0.7);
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

    .logout-btn {
      background: #ff6b6b;
      color: white !important;
      padding: 0.5rem 1.5rem !important;
    }

    .logout-btn:hover {
      background: #ff5252 !important;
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

    .stats-bar {
      display: flex;
      gap: 2rem;
      margin-bottom: 2rem;
      flex-wrap: wrap;
    }

    .stat-pill {
      background: white;
      padding: 0.8rem 1.8rem;
      border-radius: 40px;
      box-shadow: var(--shadow);
      font-weight: 600;
    }

    .stat-pill i {
      color: var(--primary);
      margin-right: 8px;
    }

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
      height: 100%;
      display: flex;
      flex-direction: column;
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

    .topic-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 0.8rem;
      margin: 1rem 0;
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
      cursor: pointer;
    }

    .tag:hover {
      background: rgba(58,124,165,0.2);
    }

    .tag i {
      margin-right: 6px;
      color: var(--primary);
    }

    .discussion-preview {
      margin-top: auto;
      padding-top: 1rem;
    }

    .btn-small {
      background: var(--primary);
      color: white;
      border: none;
      padding: 0.5rem 1.2rem;
      border-radius: 30px;
      font-size: 0.9rem;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
      text-decoration: none;
      display: inline-block;
    }

    .btn-small:hover {
      background: var(--primary-dark);
      transform: translateY(-2px);
    }

    .announcement-badge {
      background: var(--accent-soft);
      border-left: 5px solid var(--accent);
      padding: 1.2rem 1.8rem;
      border-radius: 40px;
      margin: 2rem 0 1rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .idea-form-container {
      background: white;
      border-radius: 40px;
      padding: 1.5rem;
      margin-top: 2rem;
      display: <?php echo $is_logged_in ? 'block' : 'none'; ?>;
    }

    .idea-form input, .idea-form select, .idea-form textarea {
      width: 100%;
      padding: 0.8rem 1.2rem;
      margin-bottom: 1rem;
      border: 2px solid rgba(58,124,165,0.2);
      border-radius: 30px;
    }

    .success-message {
      background: #d4edda;
      color: #155724;
      padding: 1rem;
      border-radius: 30px;
      margin-bottom: 1rem;
    }

    .login-prompt {
      background: #e3f2fd;
      padding: 1rem;
      border-radius: 30px;
      margin-top: 1rem;
      text-align: center;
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
    }
  </style>
</head>
<body>
<div class="wrapper">
  <nav class="navbar">
    <div class="logo"><i class="fas fa-comment-dots"></i> StudentHub</div>
    <div class="nav-links">
      <a href="homepage.php"><i class="fas fa-home"></i>Home</a>
      <a href="servicepage.php" class="active"><i class="fas fa-users"></i>Services</a>
      <a href="aboutuspage.php"><i class="fas fa-graduation-cap"></i>About</a>
      <a href="profilepage.php"><i class="fas fa-user-circle"></i>Profile</a>
      
      <?php if($is_logged_in): ?>
        <span class="user-greeting">
          <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
        </span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Logout</a>
      <?php else: ?>
        <a href="login.php" style="background: var(--accent); color: #1e2f4e;"><i class="fas fa-sign-in-alt"></i>Login</a>
      <?php endif; ?>
    </div>
  </nav>

  <h2 class="page-title"><i class="fas fa-chalkboard-teacher"></i> academic hub</h2>
  
  <!-- Stats bar -->
  <div class="stats-bar">
    <span class="stat-pill"><i class="fas fa-users"></i> <?php echo $online_users; ?> online now</span>
    <span class="stat-pill"><i class="fas fa-comments"></i> <?php echo $total_discussions; ?> active discussions</span>
    <span class="stat-pill"><i class="fas fa-tags"></i> 12 categories</span>
  </div>

  <?php if($idea_submitted): ?>
    <div class="success-message">
      <i class="fas fa-check-circle"></i> Your idea has been submitted! Moderators will review it soon.
    </div>
  <?php endif; ?>

  <div class="card-grid">
    <!-- academic discussion -->
    <div class="card">
      <h3><i class="fas fa-book-open"></i> academic discussion</h3>
      <div class="topic-tags">
        <span class="tag"><i class="fas fa-square-root-alt"></i> calculus</span>
        <span class="tag"><i class="fas fa-flask"></i> physics</span>
        <span class="tag"><i class="fas fa-code"></i> programming</span>
        <span class="tag"><i class="fas fa-landmark"></i> history</span>
        <span class="tag"><i class="fas fa-atom"></i> chemistry</span>
        <span class="tag"><i class="fas fa-book"></i> literature</span>
      </div>
      <div class="discussion-preview">
        <p><i class="fas fa-comments" style="color:var(--primary);"></i> latest: "looking for group to prepare discrete math midterm"</p>
        <p><small>📌 23 replies · last active 5 min ago</small></p>
        <a href="#" class="btn-small" style="margin-top:0.5rem;">join discussion</a>
      </div>
    </div>
    
    <!-- project ideas -->
    <div class="card">
      <h3><i class="fas fa-lightbulb"></i> project ideas</h3>
      <ul style="margin-left:1.5rem; line-height:1.8;">
        <li>🌱 campus sustainability app</li>
        <li>🧠 AI study buddy – nlp chatbot</li>
        <li>📱 peer tutoring matching platform</li>
        <li>🎮 educational game for kids</li>
        <li>📊 study analytics dashboard</li>
      </ul>
      <?php if($is_logged_in): ?>
        <button class="btn-small" style="margin-top:1rem;" onclick="toggleIdeaForm()"><i class="fas fa-plus"></i> submit your idea</button>
      <?php else: ?>
        <p class="tag" style="margin-top:1rem; text-align:center;"><a href="login.php" style="color:var(--primary);">login</a> to submit ideas</p>
      <?php endif; ?>
    </div>
    
    <!-- exam preparation -->
    <div class="card">
      <h3><i class="fas fa-pencil-alt"></i> exam preparation</h3>
      <div class="topic-tags">
        <span class="tag">midterm megathread</span>
        <span class="tag">flashcards</span>
        <span class="tag">past papers</span>
        <span class="tag">study guides</span>
        <span class="tag">practice tests</span>
      </div>
      <p><i class="fas fa-star" style="color:var(--accent);"></i> upcoming: CS50 review session (fri 4pm)</p>
      <p><i class="fas fa-calendar"></i> finals study group forming now</p>
      <a href="#" class="btn-small" style="margin-top:0.5rem;">view resources</a>
    </div>
    
    <!-- career guidance -->
    <div class="card">
      <h3><i class="fas fa-briefcase"></i> career guidance</h3>
      <p>🔹 resume review workshop (dec 10)</p>
      <p>🔹 internship stories from seniors</p>
      <p>🔹 tech interview prep session</p>
      <p>🔹 networking tips for freshmen</p>
      <p><i class="fas fa-user-tie"></i> “how to prepare for tech interviews” — thread</p>
      <a href="#" class="btn-small" style="margin-top:0.5rem;">join career group</a>
    </div>
  </div>

  <!-- Idea submission form (hidden by default) -->
  <div id="ideaForm" class="idea-form-container" style="display:none;">
    <h3 style="margin-bottom:1rem; color:var(--primary-dark);">submit your project idea</h3>
    <form method="POST" action="" class="idea-form">
      <input type="text" name="idea_title" placeholder="Idea title" required>
      <select name="idea_category" required>
        <option value="">Select category</option>
        <option value="tech">Technology</option>
        <option value="sustainability">Sustainability</option>
        <option value="education">Education</option>
        <option value="social">Social Impact</option>
        <option value="research">Research</option>
      </select>
      <textarea name="idea_description" rows="3" placeholder="Describe your idea..." required></textarea>
      <button type="submit" name="submit_idea" class="btn-small" style="background:var(--accent); color:#1e2f4e;">submit idea</button>
      <button type="button" class="btn-small" style="background:#95a5a6;" onclick="toggleIdeaForm()">cancel</button>
    </form>
  </div>

  <!-- announcements section -->
  <div class="announcement-badge">
    <i class="fas fa-bullhorn" style="font-size:1.5rem; color:var(--primary-dark);"></i> 
    <div>
      <strong>📢 announcements:</strong> winter hackathon registrations open • library hours extended • new mentorship program • career fair Dec 15
    </div>
  </div>

  <?php if(!$is_logged_in): ?>
    <div class="login-prompt">
      <i class="fas fa-info-circle"></i> 
      <a href="login.php" style="color:var(--primary); font-weight:600;">Login</a> or 
      <a href="register.php" style="color:var(--primary); font-weight:600;">register</a> to join discussions and post your ideas!
    </div>
  <?php endif; ?>

  <!-- Quick links section -->
  <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap; justify-content: center;">
    <span class="tag" style="cursor:pointer;"><i class="fas fa-clock"></i> study groups</span>
    <span class="tag" style="cursor:pointer;"><i class="fas fa-video"></i> tutoring sessions</span>
    <span class="tag" style="cursor:pointer;"><i class="fas fa-file-pdf"></i> resource library</span>
    <span class="tag" style="cursor:pointer;"><i class="fas fa-calendar-alt"></i> events calendar</span>
  </div>

  <div class="footer-note">
    <i class="fas fa-smile-wink"></i> student community – learn, share, grow together
    <br>
    <span style="font-size: 0.8rem;"><?php echo date('Y'); ?> • v1.0 • <?php echo $total_discussions; ?> discussions</span>
  </div>
</div>

<script>
function toggleIdeaForm() {
    var form = document.getElementById('ideaForm');
    if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
    } else {
        form.style.display = 'none';
    }
}

// Auto-show form if there was an error (you can add this later)
</script>
</body>
</html>