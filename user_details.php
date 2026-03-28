<?php
require 'db.php';

$message = '';
$message_type = 'success';

// Search users
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $stmt = $conn->prepare("SELECT user_id, full_name, phone, email, address FROM users WHERE full_name LIKE ? OR phone LIKE ? LIMIT 10");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    $search_results = [];
    while ($row = $result->fetch_assoc()) {
        $search_results[] = $row;
    }
    $stmt->close();
    echo json_encode($search_results);
    exit;
}

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']) ?: null;
    $address = trim($_POST['address']) ?: null;

    // Check if phone already exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE phone = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $message = "❌ Phone number already exists.";
        $message_type = 'error';
    } else {
        $stmt->close();
        $stmt = $conn->prepare("INSERT INTO users (full_name, phone, email, address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $full_name, $phone, $email, $address);
        if ($stmt->execute()) {
            $message = "✅ User added successfully!";
        } else {
            $message = "❌ Error adding user.";
            $message_type = 'error';
        }
    }
    $stmt->close();
}

// Update user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $user_id = intval($_POST['user_id']);
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']) ?: null;
    $address = trim($_POST['address']) ?: null;

    $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, email = ?, address = ? WHERE user_id = ?");
    $stmt->bind_param("ssssi", $full_name, $phone, $email, $address, $user_id);
    if ($stmt->execute()) {
        $message = "✅ User updated successfully!";
    } else {
        $message = "❌ Error updating user.";
        $message_type = 'error';
    }
    $stmt->close();
}

// Delete user
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $message = "✅ User deleted.";
    } else {
        $message = "❌ Error deleting user.";
        $message_type = 'error';
    }
    $stmt->close();
}

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Details - FIR Management</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }

  .page-header {
    background: linear-gradient(135deg, #00d4ff 0%, #090979 50%, #ff0080 100%);
    padding: 40px;
    margin: -40px -40px 36px -40px;
    border-radius: 0 0 32px 32px;
    box-shadow: 0 16px 50px rgba(0,212,255,0.35);
    position: relative;
    overflow: hidden;
  }
  .page-header::before {
    content: '';
    position: absolute;
    top: -40%; right: -5%;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%);
    border-radius: 50%;
  }
  .page-header h1 {
    font-size: 2.4rem;
    color: white;
    font-weight: 900;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 14px;
    position: relative;
    z-index: 1;
    filter: drop-shadow(0 0 16px rgba(0,212,255,0.6));
  }
  .page-header p {
    color: rgba(255,255,255,0.9);
    font-size: 1.05rem;
    margin-top: 10px;
    font-weight: 500;
    position: relative;
    z-index: 1;
  }

  .container { max-width: 1400px; margin: 0 auto; padding: 40px; }

  .message {
    padding: 18px 24px;
    margin-bottom: 28px;
    border-radius: 16px;
    font-weight: 700;
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
    animation: slideIn 0.4s ease;
    border: 2px solid;
    display: flex;
    align-items: center;
    gap: 14px;
    backdrop-filter: blur(10px);
  }
  .message.success { background: rgba(0,255,135,0.1); border-color: #00ff87; color: #00ff87; }
  .message.success::before { content: '✓'; font-size: 1.6rem; font-weight: bold; }
  .message.error { background: rgba(255,0,128,0.1); border-color: #ff0080; color: #ff0080; }
  .message.error::before { content: '✕'; font-size: 1.6rem; font-weight: bold; }

  @keyframes slideIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }

  .card {
    background: linear-gradient(135deg, rgba(26,26,46,0.9), rgba(22,33,62,0.9));
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 36px;
    margin-bottom: 28px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.4);
    border: 2px solid rgba(0,212,255,0.25);
    position: relative;
    overflow: hidden;
  }
  .card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #00d4ff, #090979, #ff0080);
  }
  .card h2 {
    font-size: 1.4rem;
    background: linear-gradient(135deg, #00d4ff, #ff0080);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 28px;
    padding-bottom: 18px;
    border-bottom: 2px solid rgba(0,212,255,0.2);
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }
  label { display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 8px; color: rgba(0,212,255,0.9); text-transform: uppercase; letter-spacing: 0.5px; }
  input, textarea {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid rgba(0,212,255,0.25);
    border-radius: 10px;
    font-size: 0.95rem;
    transition: all 0.3s;
    font-family: inherit;
    background: rgba(15,12,41,0.6);
    color: #fff;
    font-weight: 500;
  }
  input::placeholder, textarea::placeholder { color: rgba(255,255,255,0.35); }
  input:focus, textarea:focus {
    outline: none;
    border-color: #00d4ff;
    box-shadow: 0 0 0 4px rgba(0,212,255,0.15);
    background: rgba(15,12,41,0.8);
  }
  textarea { resize: vertical; min-height: 70px; }

  .btn {
    padding: 14px 32px;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    font-size: 1rem;
    font-weight: 800;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .btn-primary { background: linear-gradient(135deg, #00d4ff, #090979); color: white; box-shadow: 0 4px 20px rgba(0,212,255,0.4); }
  .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(0,212,255,0.6); }

  table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
  thead { background: linear-gradient(135deg, #00d4ff 0%, #090979 100%); }
  th {
    padding: 18px 16px;
    text-align: left;
    font-weight: 800;
    text-transform: uppercase;
    font-size: 0.78rem;
    letter-spacing: 1.2px;
    color: white;
  }
  td { padding: 16px; border-bottom: 1px solid rgba(0,212,255,0.1); color: rgba(255,255,255,0.85); }
  tbody tr { transition: all 0.25s; }
  tbody tr:hover { background: rgba(0,212,255,0.07); }

  .btn-delete {
    background: linear-gradient(135deg, #ff0080, #ff0040);
    color: white;
    text-decoration: none;
    display: inline-block;
    padding: 8px 16px;
    font-size: 0.82rem;
    border-radius: 8px;
    transition: all 0.3s;
    font-weight: 700;
    box-shadow: 0 3px 12px rgba(255,0,128,0.35);
  }
  .btn-delete:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(255,0,128,0.55); }

  .btn-edit {
    background: linear-gradient(135deg, #ffd700, #ff8c00);
    color: #000;
    text-decoration: none;
    display: inline-block;
    padding: 8px 16px;
    font-size: 0.82rem;
    border-radius: 8px;
    transition: all 0.3s;
    margin-right: 8px;
    font-weight: 700;
    box-shadow: 0 3px 12px rgba(255,215,0,0.35);
  }
  .btn-edit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(255,215,0,0.55); }

  .search-box { position: relative; margin-bottom: 24px; }
  .search-results {
    position: absolute;
    top: 100%; left: 0; right: 0;
    background: #1a1a2e;
    border: 2px solid rgba(0,212,255,0.3);
    border-top: none;
    max-height: 280px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
    box-shadow: 0 16px 40px rgba(0,0,0,0.5);
    border-radius: 0 0 12px 12px;
  }
  .search-item {
    padding: 14px 16px;
    cursor: pointer;
    border-bottom: 1px solid rgba(0,212,255,0.1);
    transition: background 0.2s;
  }
  .search-item:hover { background: rgba(0,212,255,0.1); }
  .search-item strong { display: block; color: #fff; font-size: 0.95rem; margin-bottom: 4px; font-weight: 600; }
  .search-item small { color: rgba(0,212,255,0.7); font-size: 0.82rem; }
  .required { color: #ff0080; font-weight: 700; }

  @media (max-width: 768px) {
    .container { padding: 20px; }
    .page-header { padding: 28px 20px; margin: -20px -20px 24px -20px; }
    .page-header h1 { font-size: 1.7rem; }
    .form-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="container">

<div class="page-header">
  <h1>👥 User Management</h1>
  <p>Manage complainant and citizen information</p>
</div>

  <?php if ($message): ?>
    <div class="message <?= htmlspecialchars($message_type) ?>"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <div class="card">
    <h2>➕ Add New User</h2>
    
    <div class="search-box">
      <label>🔍 Search Existing User</label>
      <input type="text" id="searchUser" placeholder="Search by name or phone..." autocomplete="off">
      <div class="search-results" id="searchResults"></div>
    </div>
    
    <form method="POST" id="userForm">
      <input type="hidden" name="action" value="add">
      <div class="form-grid">
        <div>
          <label>Full Name <span class="required">*</span></label>
          <input type="text" name="full_name" id="full_name" placeholder="e.g. Rahul Sharma" required minlength="3">
        </div>
        <div>
          <label>Phone Number <span class="required">*</span></label>
          <input type="tel" name="phone" id="phone" placeholder="e.g. 9876543210" pattern="[0-9]{10}" required title="Please enter 10 digit phone number">
        </div>
        <div>
          <label>Email (Optional)</label>
          <input type="email" name="email" id="email" placeholder="e.g. rahul@example.com">
        </div>
        <div>
          <label>Address (Optional)</label>
          <textarea name="address" id="address" placeholder="e.g. 12 MG Road, Mumbai"></textarea>
        </div>
      </div>
      <br>
      <button type="submit" class="btn btn-primary">➕ Add User</button>
    </form>
  </div>

  <div class="card">
    <h2>👥 All Users</h2>
    <?php if ($users->num_rows === 0): ?>
      <p style="color:rgba(255,255,255,0.5);">No users found.</p>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Address</th>
          <th>Registered</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($row = $users->fetch_assoc()): ?>
        <tr>
          <td><?= intval($row['user_id']) ?></td>
          <td><?= htmlspecialchars($row['full_name']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td><?= htmlspecialchars($row['email'] ?: '-') ?></td>
          <td><?= htmlspecialchars(substr($row['address'] ?: '-', 0, 30)) ?><?= strlen($row['address'] ?: '') > 30 ? '...' : '' ?></td>
          <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
          <td>
            <a href="#" onclick="editUser(<?= htmlspecialchars(json_encode($row)) ?>); return false;" class="btn-edit">✏️ Edit</a>
            <a href="?delete=<?= intval($row['user_id']) ?>"
               onclick="return confirm('Delete user <?= htmlspecialchars($row['full_name']) ?>?')"
               class="btn-delete">🗑 Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>

</div>

<script>
const searchInput = document.getElementById('searchUser');
const searchResults = document.getElementById('searchResults');
const fullNameInput = document.getElementById('full_name');
const phoneInput = document.getElementById('phone');
const emailInput = document.getElementById('email');
const addressInput = document.getElementById('address');
const userForm = document.getElementById('userForm');
const formTitle = document.querySelector('.card h2');

let searchTimeout;
let editMode = false;

function editUser(user) {
  editMode = true;
  formTitle.innerHTML = '✏️ Update User';
  fullNameInput.value = user.full_name;
  phoneInput.value = user.phone;
  emailInput.value = user.email || '';
  addressInput.value = user.address || '';
  
  // Change form action
  let actionInput = userForm.querySelector('input[name="action"]');
  actionInput.value = 'update';
  
  // Add hidden user_id field
  let userIdInput = userForm.querySelector('input[name="user_id"]');
  if (!userIdInput) {
    userIdInput = document.createElement('input');
    userIdInput.type = 'hidden';
    userIdInput.name = 'user_id';
    userForm.insertBefore(userIdInput, userForm.firstChild);
  }
  userIdInput.value = user.user_id;
  
  // Change button text
  const submitBtn = userForm.querySelector('.btn-primary');
  submitBtn.innerHTML = '💾 Update User';
  
  // Scroll to form
  userForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetForm() {
  editMode = false;
  formTitle.innerHTML = '➕ Add New User';
  userForm.reset();
  
  let actionInput = userForm.querySelector('input[name="action"]');
  actionInput.value = 'add';
  
  let userIdInput = userForm.querySelector('input[name="user_id"]');
  if (userIdInput) userIdInput.remove();
  
  const submitBtn = userForm.querySelector('.btn-primary');
  submitBtn.innerHTML = '➕ Add User';
}

searchInput.addEventListener('input', function() {
  clearTimeout(searchTimeout);
  const query = this.value.trim();
  
  if (query.length < 2) {
    searchResults.style.display = 'none';
    return;
  }
  
  searchTimeout = setTimeout(() => {
    fetch(`?search=${encodeURIComponent(query)}`)
      .then(res => res.json())
      .then(data => {
        if (data.length === 0) {
          searchResults.innerHTML = '<div class="search-item" style="cursor:default;">No users found</div>';
          searchResults.style.display = 'block';
          return;
        }
        
        searchResults.innerHTML = data.map(user => `
          <div class="search-item" onclick='selectUser(${JSON.stringify(user)})'>
            <strong>${user.full_name}</strong>
            <small>📞 ${user.phone}${user.email ? ' | ✉ ' + user.email : ''}</small>
          </div>
        `).join('');
        searchResults.style.display = 'block';
      });
  }, 300);
});

function selectUser(user) {
  if (confirm('User already exists. Do you want to fill the form with this user\'s data?')) {
    fullNameInput.value = user.full_name;
    phoneInput.value = user.phone;
    emailInput.value = user.email || '';
    addressInput.value = user.address || '';
    searchInput.value = user.full_name;
  }
  searchResults.style.display = 'none';
}

document.addEventListener('click', function(e) {
  if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
    searchResults.style.display = 'none';
  }
});
</script>

<?php include 'sidebar_close.php'; ?>
</body>
</html>
