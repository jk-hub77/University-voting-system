<?php
// AdminDashboard.php

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'PHPConnection.php'; // MUST create $conn as mysqli

// Accept admin if any of these session styles exist
$isAdmin = false;
if (isset($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1) $isAdmin = true;
if (!$isAdmin && isset($_SESSION['user']['is_admin']) && (int)$_SESSION['user']['is_admin'] === 1) $isAdmin = true;
if (!$isAdmin && isset($_SESSION['student']['is_admin']) && (int)$_SESSION['student']['is_admin'] === 1) $isAdmin = true;
if (!$isAdmin) { header('Location: PHPlogin.php'); exit; }
if (!$isAdmin) 

// Validate $conn
if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo "Database connection not found. Make sure PHPConnection.php creates \$conn (mysqli).";
    exit;
}

// Helper JSON response
function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// Normalize incoming POST action requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // CREATE ELECTION
    if ($action === 'create_election') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date = trim($_POST['end_date'] ?? '');
        $is_active = (isset($_POST['is_active']) && $_POST['is_active'] == '1') ? 1 : 0;

        if ($title === '' || $start_date === '' || $end_date === '') {
            json_response(['ok' => false, 'error' => 'Title, start date and end date required'], 400);
        }

        $stmt = $conn->prepare("INSERT INTO `elections` (`title`,`description`,`start_date`,`end_date`,`is_active`,`created_at`) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssi", $title, $description, $start_date, $end_date, $is_active);
        if ($stmt->execute()) json_response(['ok' => true, 'id' => $stmt->insert_id]);
        else json_response(['ok' => false, 'error' => $stmt->error], 500);
    }

    // CREATE POSITION
    if ($action === 'create_position') {
        $election_id = intval($_POST['election_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($election_id <= 0 || $title === '') json_response(['ok' => false, 'error' => 'Election and position title required'], 400);

        $stmt = $conn->prepare("INSERT INTO `positions` (`election_id`,`title`,`description`) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $election_id, $title, $description);
        if ($stmt->execute()) json_response(['ok' => true, 'id' => $stmt->insert_id]);
        else json_response(['ok' => false, 'error' => $stmt->error], 500);
    }

     // CREATE CANDIDATE
    if($action==='create_candidate'){
        $position_id=intval($_POST['position_id']??0); 
        $name=trim($_POST['name']??'');
        $department=trim($_POST['department']??''); 
        $manifesto=trim($_POST['manifesto']??''); 
        $photo_url=trim($_POST['photo_url']??'');
        if($position_id<=0||$name==='') json_response(['ok'=>false,'error'=>'Position and name required'],400);
        $stmt=$conn->prepare("INSERT INTO `candidates` (`position_id`,`name`,`department`,`manifesto`,`photo_url`) VALUES (?,?,?,?,?)");
        $stmt->bind_param("isssss",$position_id,$name,$department,$manifesto,$photo_url);
        if($stmt->execute()) json_response(['ok'=>true,'id'=>$stmt->insert_id]);
        else json_response(['ok'=>false,'error'=>$stmt->error],500);
    }

    // TOGGLE ELECTION ACTIVE
    if ($action === 'toggle_election') {
        $election_id = intval($_POST['election_id'] ?? 0);
        $new_state = intval($_POST['is_active'] ?? 0);
        if ($election_id <= 0) json_response(['ok' => false, 'error' => 'Invalid election id'], 400);

        $stmt = $conn->prepare("UPDATE `elections` SET `is_active` = ? WHERE `id` = ?");
        $stmt->bind_param("ii", $new_state, $election_id);
        if ($stmt->execute()) json_response(['ok' => true]);
        else json_response(['ok' => false, 'error' => $stmt->error], 500);
    }

    // DELETE candidate / position / election
    if ($action === 'delete_candidate') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) json_response(['ok' => false, 'error' => 'Invalid id'], 400);
        $stmt = $conn->prepare("DELETE FROM `candidates` WHERE `id` = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) json_response(['ok' => true]);
        else json_response(['ok' => false, 'error' => $stmt->error], 500);
    }

    if ($action === 'delete_position') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) json_response(['ok' => false, 'error' => 'Invalid id'], 400);
        $stmt = $conn->prepare("DELETE FROM `positions` WHERE `id` = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) json_response(['ok' => true]);
        else json_response(['ok' => false, 'error' => $stmt->error], 500);
    }

    if ($action === 'delete_election') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) json_response(['ok' => false, 'error' => 'Invalid id'], 400);
        $stmt = $conn->prepare("DELETE FROM `elections` WHERE `id` = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) json_response(['ok' => true]);
        else json_response(['ok' => false, 'error' => $stmt->error], 500);
    }

    // FETCH candidates (with vote counts), elections, positions, users
    if ($action === 'fetch_candidates') {
        $sql = "
            SELECT c.id, c.position_id, c.student_id, c.name, c.department, c.manifesto, c.photo_url,
                   COALESCE(v.vote_count, 0) AS votes,
                   p.title AS position, p.election_id
            FROM `candidates` c
            LEFT JOIN `positions` p ON c.position_id = p.id
            LEFT JOIN (
                SELECT candidate_id, COUNT(*) AS vote_count FROM `Votes` GROUP BY candidate_id
            ) v ON v.candidate_id = c.id
            ORDER BY p.title, c.name
        ";
        $q = $conn->prepare($sql);
        $q->execute();
        $res = $q->get_result();
        $arr = $res->fetch_all(MYSQLI_ASSOC);
        json_response(['ok' => true, 'candidates' => $arr]);
    }

    if ($action === 'fetch_elections') {
        $q = $conn->prepare("SELECT * FROM `elections` ORDER BY created_at DESC");
        $q->execute();
        $res = $q->get_result();
        json_response(['ok' => true, 'elections' => $res->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($action === 'fetch_positions') {
        $election_id = isset($_POST['election_id']) ? intval($_POST['election_id']) : 0;
        if ($election_id > 0) {
            $q = $conn->prepare("SELECT * FROM `positions` WHERE `election_id` = ? ORDER BY title ASC");
            $q->bind_param("i", $election_id);
        } else {
            $q = $conn->prepare("SELECT * FROM `positions` ORDER BY title ASC");
        }
        $q->execute();
        $res = $q->get_result();
        json_response(['ok' => true, 'positions' => $res->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($action === 'fetch_users') {
        $q = $conn->prepare("SELECT id, student_id, first_name, last_name, email, has_voted, is_admin, created_at FROM `student` ORDER BY created_at DESC");
        $q->execute();
        $res = $q->get_result();
        json_response(['ok' => true, 'users' => $res->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($action === 'create_admin') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if ($first_name === '' || $last_name === '' || $email === '' || $password === '') {
            json_response(['ok'=>false,'error'=>'All fields required'],400);
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO `student` (`first_name`,`last_name`,`email`,`password`,`is_admin`,`created_at`) VALUES (?,?,?,?,1,NOW())");
        $stmt->bind_param("ssss",$first_name,$last_name,$email,$hash);
        if ($stmt->execute()) json_response(['ok'=>true,'id'=>$stmt->insert_id]);
        else json_response(['ok'=>false,'error'=>$stmt->error],500);
    }

    // unknown action
    json_response(['ok' => false, 'error' => 'Unknown action: ' . htmlspecialchars($action)], 400);


}

// If not AJAX POST, render HTML UI below
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard - University Voting System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --success: #2ecc71;
            --warning: #f39c12;
            --gray: #95a5a6;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        header {
            background-color: var(--primary);
            color: white;
            padding: 1rem 0;
            box-shadow: var(--shadow);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo i {
            color: var(--secondary);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 20px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        nav a:hover {
            color: var(--secondary);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 5px 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: white;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: var(--secondary);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .admin-badge {
            background-color: var(--warning);
            color: white;
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 5px;
        }

        main {
            min-height: calc(100vh - 140px);
            padding: 2rem 0;
        }

        footer {
            background-color: var(--dark);
            color: white;
            text-align: center;
            padding: 1.5rem 0;
            margin-top: 2rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .btn {
            display: inline-block;
            background-color: var(--secondary);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: #2980b9;
        }

        .btn-success {
            background-color: var(--success);
        }

        .btn-success:hover {
            background-color: #27ae60;
        }

        .btn-warning {
            background-color: var(--warning);
        }

        .btn-warning:hover {
            background-color: #e67e22;
        }

        .btn-danger {
            background-color: var(--accent);
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        .btn-small {
            padding: 5px 10px;
            font-size: 0.9rem;
        }

        h1 {
            color: var(--primary);
            margin-bottom: 1.5rem;
        }

        h2 {
            color: var(--dark);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #eee;
        }

        .admin-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 2rem;
            border-bottom: 1px solid #ddd;
        }

        .admin-tab {
            padding: 10px 20px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-bottom: none;
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            font-weight: 500;
        }

        .admin-tab.active {
            background: white;
            border-color: #ddd;
            border-bottom: 1px solid white;
            margin-bottom: -1px;
        }

        .admin-content {
            display: none;
        }

        .admin-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--dark);
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .vote-bar {
            height: 20px;
            background-color: #ecf0f1;
            border-radius: 10px;
            margin: 10px 0;
            overflow: hidden;
        }

        .vote-fill {
            height: 100%;
            background-color: var(--secondary);
            border-radius: 10px;
            transition: width 0.5s ease;
        }

        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 1rem;
        }

        .search-box input {
            flex: 1;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }

            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }

            .form-row {
                flex-direction: column;
                gap: 0;
            }

            .admin-nav {
                flex-wrap: wrap;
            }

            .stats-cards {
                grid-template-columns: 1fr;
            }

            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
<header>
  <div class="container header-content">
    <div class="logo"><i class="fas fa-vote-yea"></i> University Voting System (Admin)</div>
    <nav>
      <ul>
        <li><a href="dashboard.php">Student Dashboard</a></li>
        <li><a href="ElectionResultspage.php">Public Results</a></li>
      </ul>
    </nav>
    <div>
      <a href="PHPlogin.php" style="color:#fff;text-decoration:none"><span style="background:#fff2;padding:6px 10px;border-radius:8px;color:#fff">Admin</span></a>
    </div>
  </div>
</header>

<main class="container" style="padding:18px 0;">
  <h1>Admin Dashboard</h1>

  <div class="stats-cards">
    <div class="stat-card card"><div id="statUsers">0</div><div>Registered Users</div></div>
    <div class="stat-card card"><div id="statCandidates">0</div><div>Candidates</div></div>
    <div class="stat-card card"><div id="statVotes">0</div><div>Total Votes</div></div>
    <div class="stat-card card"><div id="statActiveElections">0</div><div>Active Elections</div></div>
  </div>

  <div class="admin-nav">
    <div class="admin-tab active" data-tab="tab-elections">Elections</div>
    <div class="admin-tab" data-tab="tab-positions">Positions</div>
    <div class="admin-tab" data-tab="tab-candidates">Candidates</div>
    <div class="admin-tab" data-tab="tab-users">Users</div>
    <div class="admin-tab" data-tab="tab-results">Results</div>
  </div>

  <!-- ELECTIONS -->
  <section id="tab-elections" class="admin-panel card">
    <h2>Create Election</h2>
    <form id="createElectionForm">
      <div class="form-row">
        <div class="form-group"><input class="form-control" name="title" placeholder="Election title" required></div>
        <div class="form-group"><input class="form-control" type="date" name="start_date" required></div>
        <div class="form-group"><input class="form-control" type="date" name="end_date" required></div>
      </div>
      <div class="form-row" style="margin-top:8px">
        <div class="form-group"><input class="form-control" name="description" placeholder="Short description"></div>
        <div class="form-group" style="max-width:160px">
          <select class="form-control" name="is_active">
            <option value="0">Inactive</option>
            <option value="1">Active</option>
          </select>
        </div>
        <div class="form-group" style="max-width:120px"><button class="btn" type="submit">Create</button></div>
      </div>
    </form>

    <h3 style="margin-top:18px">Existing Elections</h3>
    <table class="table" id="electionsTable">
      <thead><tr><th>Title</th><th>Period</th><th>Active</th><th>Actions</th></tr></thead>
      <tbody></tbody>
    </table>
  </section>

  <!-- POSITIONS -->
  <section id="tab-positions" class="admin-panel card hidden">
    <h2>Create Position</h2>
    <form id="createPositionForm">
      <div class="form-row">
        <div class="form-group">
          <select name="election_id" id="positionElectionSelect" class="form-control" required>
            <option value="">-- Select election --</option>
          </select>
        </div>
        <div class="form-group">
          <input class="form-control" name="title" placeholder="Position title (e.g., President)" required>
        </div>
        <div class="form-group" style="max-width:120px"><button class="btn" type="submit">Create</button></div>
      </div>
      <div style="margin-top:8px"><input class="form-control" name="description" placeholder="Description (optional)"></div>
    </form>

    <h3 style="margin-top:18px">Positions</h3>
    <table class="table" id="positionsTable">
      <thead><tr><th>Title</th><th>Election ID</th><th>Actions</th></tr></thead>
      <tbody></tbody>
    </table>
  </section>

<!-- CANDIDATES -->
<section id="tab-candidates" class="admin-panel card hidden">
  <h2>Add Candidate</h2>
  <form id="createCandidateForm">
    <div class="form-row">
      <div class="form-group">
        <select id="candidateElectionSelect" class="form-control" required>
          <option value="">-- Select election --</option>
        </select>
      </div>
      <div class="form-group">
        <select id="candidatePositionSelect" name="position_id" class="form-control" required>
          <option value="">-- Select position --</option>
        </select>
      </div>
      <div class="form-group">
        <input class="form-control" name="name" placeholder="Candidate name" required>
      </div>
    </div>
    <div class="form-row" style="margin-top:8px">
      <div class="form-group">
        <input class="form-control" name="student_id" placeholder="Student ID (optional)">
      </div>
      <div class="form-group">
        <input class="form-control" name="department" placeholder="Department">
      </div>
      <div class="form-group">
        <input class="form-control" name="photo_url" placeholder="Photo URL (optional)">
      </div>
    </div>
    <div style="margin-top:8px">
      <textarea class="form-control" name="manifesto" placeholder="Manifesto / platform"></textarea>
    </div>
    <div style="margin-top:8px">
      <button class="btn" type="submit">Add Candidate</button>
    </div>
  </form>
  <h3 style="margin-top:18px">Current Candidates</h3>
  <table class="table" id="candidatesTable">
    <thead>
      <tr>
        <th>Name</th>
        <th>Position</th>
        <th>Department</th>
        <th>Votes</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
</section>


  <!-- USERS -->
  <section id="tab-users" class="admin-panel card hidden">
    <h2>Registered Students</h2>
    <table class="table" id="usersTable">
      <thead><tr><th>Name</th><th>Email</th><th>Student ID</th><th>Voted</th></tr></thead>
      <tbody></tbody>
    </table>
  </section>

  <!-- RESULTS -->
  <section id="tab-results" class="admin-panel card hidden">
    <h2>Election Results</h2>
    <div id="resultsContainer"></div>
  </section>

  <!-- ADMINS -->
<section id="tab-admins" class="admin-panel card">
<h2>Create Admin Account</h2>
<form id="createAdminForm">
  <div class="form-row">
    <div class="form-group"><input class="form-control" name="first_name" placeholder="First Name" required></div>
    <div class="form-group"><input class="form-control" name="last_name" placeholder="Last Name" required></div>
  </div>
  <div class="form-row" style="margin-top:8px">
    <div class="form-group"><input class="form-control" type="email" name="email" placeholder="Email" required></div>
    <div class="form-group"><input class="form-control" type="password" name="password" placeholder="Password" required></div>
    <div class="form-group" style="max-width:120px"><button class="btn" type="submit">Create Admin</button></div>
  </div>
</form>
</section>

</main>

<footer style="padding:16px;text-align:center;background:#fff">
  &copy; 2025 University Voting System
</footer>

<script>
// Utility to POST action to same file
async function postAction(action, data = {}) {
  const form = new FormData();
  form.append('action', action);
  for (const k in data) form.append(k, data[k]);
  const res = await fetch(window.location.href, { method: 'POST', body: form });
  return res.json();
}

// --- TAB FUNCTIONALITY ---
document.querySelectorAll('.admin-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    document.querySelectorAll('.admin-panel').forEach(p => p.classList.remove('active'));
    document.getElementById(tab.getAttribute('data-tab')).classList.add('active');
  });
});

// Create election
document.getElementById('createElectionForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const payload = {
    title: fd.get('title'),
    description: fd.get('description'),
    start_date: fd.get('start_date'),
    end_date: fd.get('end_date'),
    is_active: fd.get('is_active') || 0
  };
  const resp = await postAction('create_election', payload);
  if (resp.ok) { alert('Election created'); e.target.reset(); loadElections(); loadPositionsSelects(); loadCandidates(); loadStats(); }
  else alert('Error: ' + (resp.error||'unknown'));
});

// Create position
document.getElementById('createPositionForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const payload = {
    election_id: fd.get('election_id'),
    title: fd.get('title'),
    description: fd.get('description')
  };
  const resp = await postAction('create_position', payload);
  if (resp.ok) { alert('Position created'); e.target.reset(); loadPositions(); loadPositionsSelects(); loadCandidates(); loadStats(); }
  else alert('Error: ' + (resp.error||'unknown'));
});

// Create candidate
document.getElementById('createCandidateForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const payload = {
    position_id: fd.get('position_id'),
    student_id: fd.get('student_id'),
    name: fd.get('name'),
    department: fd.get('department'),
    manifesto: fd.get('manifesto'),
    photo_url: fd.get('photo_url')
  };
  const resp = await postAction('create_candidate', payload);
  if (resp.ok) { alert('Candidate added'); e.target.reset(); loadCandidates(); loadStats(); }
  else alert('Error: ' + (resp.error||'unknown'));
});

// Load functions
async function loadElections() {
  const r = await postAction('fetch_elections');
  if (!r.ok) return;
  const tbody = document.querySelector('#electionsTable tbody'); tbody.innerHTML = '';
  const selectPos = document.getElementById('positionElectionSelect');
  const selectCandElection = document.getElementById('candidateElectionSelect');
  selectPos.innerHTML = '<option value="">-- Select election --</option>';
  selectCandElection.innerHTML = '<option value="">-- Select election --</option>';
  let activeCount = 0;
  r.elections.forEach(e => {
    if (parseInt(e.is_active)) activeCount++;
    const tr = document.createElement('tr');
    const period = (e.start_date||'-') + ' — ' + (e.end_date||'-');
    tr.innerHTML = `<td>${escapeHtml(e.title)}</td><td>${escapeHtml(period)}</td><td>${e.is_active==1?'Yes':'No'}</td>
      <td>
        <button class="btn small" onclick="toggleElection(${e.id},${e.is_active==1?0:1})">${e.is_active==1?'Deactivate':'Activate'}</button>
        <button class="btn danger small" onclick="deleteElection(${e.id})">Delete</button>
      </td>`;
    tbody.appendChild(tr);
    const opt = document.createElement('option'); opt.value = e.id; opt.textContent = e.title; selectPos.appendChild(opt);
    selectCandElection.appendChild(opt.cloneNode(true));
  });
  document.getElementById('statActiveElections').textContent = activeCount;
}

async function loadPositions() {
  const r = await postAction('fetch_positions');
  if (!r.ok) return;
  const tbody = document.querySelector('#positionsTable tbody'); tbody.innerHTML = '';
  r.positions.forEach(p => {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${escapeHtml(p.title)}</td><td>${escapeHtml(p.election_id)}</td><td><button class="btn danger small" onclick="deletePosition(${p.id})">Delete</button></td>`;
    tbody.appendChild(tr);
  });
}

async function loadPositionsSelects(electionId=null) {
  const select = document.getElementById('candidatePositionSelect');
  select.innerHTML = '<option value="">-- Select position --</option>';
  const r = await postAction('fetch_positions', electionId ? { election_id: electionId } : {});
  if (!r.ok) return;
  r.positions.forEach(p => {
    const opt = document.createElement('option'); opt.value = p.id; opt.textContent = p.title; select.appendChild(opt);
  });
}

document.getElementById('candidateElectionSelect').addEventListener('change', function(){
  const eid = this.value;
  loadPositionsSelects(eid);
});

async function loadCandidates() {
  const r = await postAction('fetch_candidates');
  if (!r.ok) return;
  const tbody = document.querySelector('#candidatesTable tbody'); tbody.innerHTML = '';
  let totalVotes = 0;
  r.candidates.forEach(c => {
    totalVotes += parseInt(c.votes||0);
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${escapeHtml(c.name)}</td><td>${escapeHtml(c.position)}</td><td>${escapeHtml(c.department)}</td><td>${escapeHtml(c.votes||0)}</td>
      <td><button class="btn danger small" onclick="deleteCandidate(${c.id})">Delete</button></td>`;
    tbody.appendChild(tr);
  });
  document.getElementById('statCandidates').textContent = r.candidates.length;
  document.getElementById('statVotes').textContent = totalVotes;
}

async function loadUsers() {
  const r = await postAction('fetch_users');
  if (!r.ok) return;
  const tbody = document.querySelector('#usersTable tbody'); tbody.innerHTML = '';
  r.users.forEach(u => {
    const name = `${escapeHtml(u.first_name||'')} ${escapeHtml(u.last_name||'')}`.trim() || 'N/A';
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${name}</td><td>${escapeHtml(u.email||'')}</td><td>${escapeHtml(u.student_id||'')}</td><td>${u.has_voted==1?'Yes':'No'}</td>`;
    tbody.appendChild(tr);
  });
  document.getElementById('statUsers').textContent = r.users.length;
}

async function loadResults() {
  const r = await postAction('fetch_candidates');
  if (!r.ok) return;
  const container = document.getElementById('resultsContainer'); container.innerHTML = '';
  const map = {};
  r.candidates.forEach(c => {
    if (!map[c.position]) map[c.position] = [];
    map[c.position].push(c);
  });
  Object.keys(map).forEach(pos => {
    const total = map[pos].reduce((s,x) => s + parseInt(x.votes||0), 0);
    const card = document.createElement('div'); card.className='card';
    let html = `<h3>${escapeHtml(pos)}</h3>`;
    map[pos].forEach(c => {
      const pct = total ? ((c.votes||0)/total*100).toFixed(1) : '0.0';
      html += `<div><strong>${escapeHtml(c.name)}</strong> (${escapeHtml(c.department)}) - ${c.votes||0} votes (${pct}%)</div>
        <div style="background:#eef;padding:6px;border-radius:6px;margin-bottom:8px;overflow:hidden"><div style="height:14px;background:#3498db;width:${pct}%"></div></div>`;
    });
    card.innerHTML = html; container.appendChild(card);
  });
}

// toggles & deletes
async function toggleElection(id, state) {
  const r = await postAction('toggle_election', { election_id: id, is_active: state });
  if (r.ok) { loadElections(); loadStats(); } else alert('Error toggling: ' + (r.error||''));
}
async function deleteCandidate(id) {
  if (!confirm('Delete candidate?')) return;
  const r = await postAction('delete_candidate', { id });
  if (r.ok) loadCandidates(); else alert('Error: ' + (r.error||''));
}
async function deletePosition(id) {
  if (!confirm('Delete position?')) return;
  const r = await postAction('delete_position', { id });
  if (r.ok) loadPositions(); else alert('Error: ' + (r.error||''));
}
async function deleteElection(id) {
  if (!confirm('Delete election?')) return;
  const r = await postAction('delete_election', { id });
  if (r.ok) { loadElections(); loadPositions(); loadCandidates(); loadStats(); } else alert('Error: ' + (r.error||''));
}

// stats loader
async function loadStats() {
  await Promise.all([loadUsers(), loadCandidates(), loadElections(), loadResults()]);
}

// init
document.addEventListener('DOMContentLoaded', async () => {
  await loadStats();
  await loadPositionsSelects();
});

// escape helper
function escapeHtml(s){ if(s==null) return ''; return String(s).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; }); }
</script>
</body>
</html>
