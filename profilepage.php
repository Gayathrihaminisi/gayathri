<?php
// profilepage.php
require_once 'config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

// If not logged in, redirect to login page
if (!$is_logged_in) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Get complete user data from database
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user_data = mysqli_fetch_assoc($user_query);

// Get user profile data
$profile_query = mysqli_query($conn, "SELECT * FROM user_profiles WHERE user_id = $user_id");
$profile_data = mysqli_fetch_assoc($profile_query);

// If no profile exists, create one
if (!$profile_data) {
    mysqli_query($conn, "INSERT INTO user_profiles (user_id) VALUES ($user_id)");
    $profile_data = ['avatar_color' => '#f9c35c', 'settings' => null];
}

// Handle profile update
$update_success = '';
$update_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $university = mysqli_real_escape_string($conn, $_POST['university']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $bio = mysqli_real_escape_string($conn, $_POST['bio']);
    
    $update_query = "UPDATE users SET fullname = '$fullname', university = '$university', course = '$course', year_of_study = '$year', profile_bio = '$bio' WHERE id = $user_id";
    
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['user_name'] = $fullname;
        $update_success = "Profile updated successfully!";
        // Refresh user data
        $user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
        $user_data = mysqli_fetch_assoc($user_query);
    } else {
        $update_error = "Failed to update profile: " . mysqli_error($conn);
    }
}

// Get user's post count (you can modify this based on your posts table)
$posts_count = $user_data['posts_count'] ?? 124;

// Format join date
$joined_date = date('M Y', strtotime($user_data['joined_date'] ?? '2024-09-01'));

// Get first letter of name for avatar
$avatar_letter = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StudentHub · <?php echo htmlspecialchars($user_name); ?>'s Profile</title>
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

    .profile-header {
      display: flex;
      gap: 2.5rem;
      align-items: center;
      background: var(--card-glass);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border-radius: 50px;
      padding: 2rem 2.5rem;
      border: 1px solid white;
      box-shadow: var(--shadow);
      margin-bottom: 2rem;
    }

    .avatar {
      background: <?php echo $profile_data['avatar_color'] ?? '#f9c35c'; ?>;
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
      border: 1px solid #6c9fd1;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }

    .card {
      background: var(--card-glass);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border-radius: var(--border-radius-card);
      padding: 1.8rem 1.5rem;
      box-shadow: var(--shadow);
      border: 1px solid rgba(255,255,255,0.7);
      height: 100%;
    }

    .card h3 {
      font-size: 1.7rem;
      margin-bottom: 1.2rem;
      color: var(--primary-dark);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .edit-form {
      background: white;
      border-radius: 40px;
      padding: 2rem;
      margin-top: 2rem;
    }

    .form-group {
      margin-bottom: 1.2rem;
    }

    .form-group label {
      display: block;
      font-weight: 600;
      margin-bottom: 0.5rem;
      color: var(--text-soft);
    }

    .form-control {
      width: 100%;
      padding: 0.8rem 1.2rem;
      border: 2px solid rgba(58,124,165,0.2);
      border-radius: 30px;
      font-size: 1rem;
      transition: 0.3s;
    }

    .form-control:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(58,124,165,0.1);
    }

    .btn {
      background: var(--primary);
      color: white;
      border: none;
      padding: 0.8rem 2rem;
      border-radius: 30px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
    }

    .btn:hover {
      background: var(--primary-dark);
      transform: translateY(-2px);
    }

    .btn-accent {
      background: var(--accent);
      color: #1e2f4e;
    }

    .btn-accent:hover {
      background: #f5b43c;
    }

    .success-message {
      background: #d4edda;
      color: #155724;
      padding: 1rem;
      border-radius: 30px;
      margin-bottom: 1rem;
    }

    .error-message {
      background: #f8d7da;
      color: #721c24;
      padding: 1rem;
      border-radius: 30px;
      margin-bottom: 1rem;
    }

    .activity-list {
      list-style: none;
    }

    .activity-list li {
      padding: 0.5rem 0;
      border-bottom: 1px solid rgba(0,0,0,0.05);
    }

    .activity-list li i {
      width: 25px;
      color: var(--primary);
    }

    .footer-note {
      margin-top: 3rem;
      text-align: center;
      color: #5e7a99;
      font-size: 0.95rem;
      border-top: 2px dashed rgba(58,124,165,0.2);
      padding-top: 1.8rem;
    }

    .edit-toggle {
      cursor: pointer;
      background: var(--accent-soft);
      padding: 0.5rem 1.5rem;
      border-radius: 30px;
      display: inline-block;
      margin-top: 1rem;
    }

    .edit-section {
      display: none;
    }

    .edit-section.show {
      display: block;
    }

    @media (max-width: 700px) {
      .navbar {
        flex-direction: column;
        gap: 1rem;
      }
      .profile-header {
        flex-direction: column;
        text-align: center;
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
      <a href="servicepage.php"><i class="fas fa-users"></i>Services</a>
      <a href="aboutuspage.php"><i class="fas fa-graduation-cap"></i>About</a>
      <a href="profilepage.php" class="active"><i class="fas fa-user-circle"></i>Profile</a>
      
      <?php if($is_logged_in): ?>
        <span class="user-greeting">
          <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?>
        </span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Logout</a>
      <?php endif; ?>
    </div>
  </nav>

  <h2 class="page-title"><i class="fas fa-id-card"></i> your profile</h2>
  
  <?php if($update_success): ?>
    <div class="success-message"><?php echo $update_success; ?></div>
  <?php endif; ?>
  
  <?php if($update_error): ?>
    <div class="error-message"><?php echo $update_error; ?></div>
  <?php endif; ?>

  <div class="profile-header">
    <div class="avatar">
      <?php echo $avatar_letter; ?>
    </div>
    <div style="flex:1;">
      <h2 style="font-size:2.3rem;"><?php echo htmlspecialchars($user_data['fullname'] ?? $user_name); ?></h2>
      <p style="display:flex; gap:20px; flex-wrap:wrap; margin:0.8rem 0;">
        <span class="stat-badge"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user_data['email'] ?? $user_email); ?></span>
        <span class="stat-badge"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user_data['course'] ?? 'computer science') . " '" . substr($user_data['year_of_study'] ?? '26', 0, 2); ?></span>
      </p>
      <p>
        <i class="fas fa-medal" style="color:var(--accent);"></i>  
        <strong><?php echo $posts_count; ?> posts</strong>  ·  
        joined <?php echo $joined_date; ?>
      </p>
      <?php if(!empty($user_data['university'])): ?>
        <p><i class="fas fa-university"></i> <?php echo htmlspecialchars($user_data['university']); ?></p>
      <?php endif; ?>
      <?php if(!empty($user_data['profile_bio'])): ?>
        <p style="margin-top:0.5rem; font-style:italic;">"<?php echo htmlspecialchars($user_data['profile_bio']); ?>"</p>
      <?php endif; ?>
    </div>
  </div>

  <div style="margin-top:2.5rem; display:grid; grid-template-columns:1fr 1fr; gap:2rem;">
    <div class="card">
      <h3><i class="fas fa-star"></i> recent activity</h3>
      <ul class="activity-list">
        <li><i class="fas fa-reply"></i> commented on "algorithms study plan"</li>
        <li><i class="fas fa-plus-circle"></i> added project idea: eco‑track</li>
        <li><i class="fas fa-question"></i> asked about internship apps</li>
        <li><i class="fas fa-thumbs-up"></i> liked 5 posts in web dev forum</li>
      </ul>
    </div>
    <div class="card">
      <h3><i class="fas fa-cog"></i> quick settings</h3>
      <p><i class="fas fa-bell"></i> notifications · privacy · display</p>
      <p style="margin-top:1rem;"><i class="fas fa-palette"></i> student theme active</p>
      <p style="margin-top:1rem;"><i class="fas fa-globe"></i> email preferences</p>
    </div>
  </div>

  <!-- Edit profile toggle -->
  <div style="text-align: center; margin-top: 1.5rem;">
    <span class="edit-toggle" onclick="toggleEditForm()">
      <i class="fas fa-pen"></i> edit profile
    </span>
  </div>

  <!-- Edit profile form (hidden by default) -->
  <div id="editForm" class="edit-section edit-form">
    <h3 style="margin-bottom:1.5rem; color:var(--primary-dark);">edit your profile</h3>
    <form method="POST" action="">
      <div class="form-group">
        <label><i class="fas fa-user"></i> full name</label>
        <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user_data['fullname'] ?? $user_name); ?>" required>
      </div>
      
      <div class="form-group">
        <label><i class="fas fa-university"></i> university</label>
        <input type="text" name="university" class="form-control" value="<?php echo htmlspecialchars($user_data['university'] ?? ''); ?>" placeholder="e.g., University of Technology">
      </div>
      
      <div class="form-group">
        <label><i class="fas fa-book"></i> course / major</label>
        <input type="text" name="course" class="form-control" value="<?php echo htmlspecialchars($user_data['course'] ?? 'Computer Science'); ?>" placeholder="e.g., Computer Science">
      </div>
      
      <div class="form-group">
        <label><i class="fas fa-calendar"></i> year of study</label>
        <select name="year" class="form-control">
          <option value="1st Year" <?php echo ($user_data['year_of_study'] == '1st Year') ? 'selected' : ''; ?>>1st Year</option>
          <option value="2nd Year" <?php echo ($user_data['year_of_study'] == '2nd Year') ? 'selected' : ''; ?>>2nd Year</option>
          <option value="3rd Year" <?php echo ($user_data['year_of_study'] == '3rd Year') ? 'selected' : ''; ?>>3rd Year</option>
          <option value="4th Year" <?php echo ($user_data['year_of_study'] == '4th Year') ? 'selected' : ''; ?>>4th Year</option>
          <option value="Graduate" <?php echo ($user_data['year_of_study'] == 'Graduate') ? 'selected' : ''; ?>>Graduate</option>
        </select>
      </div>
      
      <div class="form-group">
        <label><i class="fas fa-quote-right"></i> bio</label>
        <textarea name="bio" class="form-control" rows="3" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user_data['profile_bio'] ?? ''); ?></textarea>
      </div>
      
      <div style="display: flex; gap: 1rem; justify-content: flex-end;">
        <button type="button" class="btn" onclick="toggleEditForm()" style="background:#95a5a6;">cancel</button>
        <button type="submit" name="update_profile" class="btn btn-accent"><i class="fas fa-save"></i> save changes</button>
      </div>
    </form>
  </div>

  <div class="footer-note">
    <i class="fas fa-smile-wink"></i> student community – learn, share, grow together
    <br>
    <span style="font-size: 0.8rem;"><?php echo date('Y'); ?> • v1.0</span>
  </div>
</div>

<script>
function toggleEditForm() {
    var form = document.getElementById('editForm');
    form.classList.toggle('show');
}

// Auto-show form if there were validation errors
<?php if($update_error): ?>
    document.getElementById('editForm').classList.add('show');
<?php endif; ?>
</script>
</body>
</html>