<?php
require 'db.php';

$message = '';
$message_type = 'success';

// Update FIR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $fir_id = intval($_POST['fir_id']);
    $status = $_POST['status'];
    $officer_id = !empty($_POST['officer_id']) ? intval($_POST['officer_id']) : null;

    $stmt = $conn->prepare("UPDATE fir_reports SET status = ?, officer_id = ? WHERE fir_id = ?");
    $stmt->bind_param("sii", $status, $officer_id, $fir_id);
    if ($stmt->execute()) {
        $message = "✅ FIR updated!";
    } else {
        $message = "❌ Error updating FIR.";
        $message_type = 'error';
    }
    $stmt->close();
}

// Delete FIR
if (isset($_GET['delete'])) {
    $fir_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM fir_reports WHERE fir_id = ?");
    $stmt->bind_param("i", $fir_id);
    if ($stmt->execute()) {
        $message = "✅ FIR deleted.";
    } else {
        $message = "❌ Error deleting FIR.";
        $message_type = 'error';
    }
    $stmt->close();
}

// Fetch all FIRs
$firs = $conn->query("
    SELECT f.fir_id, u.full_name, u.phone, f.title, f.description,
           f.incident_date, f.location, f.status, f.filed_at, f.officer_id,
           COALESCE(o.officer_name, 'Not Assigned') AS officer_name
    FROM fir_reports f
    JOIN users u ON f.user_id = u.user_id
    LEFT JOIN police_officers o ON f.officer_id = o.officer_id
    ORDER BY f.filed_at DESC
");

// Fetch officers
$officers = $conn->query("SELECT officer_id, officer_name, station FROM police_officers ORDER BY officer_name");
$officers_list = [];
while ($o = $officers->fetch_assoc()) $officers_list[] = $o;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - FIR Management</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', sans-serif; color: #fff; }
  
  .page-header {
    background: linear-gradient(135deg, #00d4ff 0%, #090979 50%, #ff0080 100%);
    padding: 50px 40px;
    margin: -40px -40px 40px -40px;
    border-radius: 0 0 40px 40px;
    box-shadow: 0 20px 60px rgba(0,212,255,0.4);
    position: relative;
    overflow: hidden;
  }
  
  .page-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
    border-radius: 50%;
    animation: pulse 4s ease-in-out infinite;
  }
  
  @keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.8; }
  }
  
  .page-header h1 {
    font-size: 2.8rem;
    color: white;
    font-weight: 900;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 16px;
    position: relative;
    z-index: 1;
    filter: drop-shadow(0 0 20px rgba(0,212,255,0.7));
  }
  
  .page-header p {
    color: rgba(255,255,255,0.95);
    font-size: 1.2rem;
    margin-top: 12px;
    font-weight: 500;
    position: relative;
    z-index: 1;
    text-shadow: 0 2px 8px rgba(0,0,0,0.2);
  }
  
  .container { max-width: 1600px; margin: 0 auto; padding: 40px; }
  
  .message { 
    padding: 20px 28px; 
    margin-bottom: 32px; 
    border-radius: 20px; 
    font-weight: 700; 
    box-shadow: 0 10px 40px rgba(0,0,0,0.3); 
    animation: slideIn 0.5s cubic-bezier(0.4, 0, 0.2, 1); 
    border: 2px solid;
    display: flex;
    align-items: center;
    gap: 16px;
    backdrop-filter: blur(10px);
  }
  .message.success { 
    background: linear-gradient(135deg, rgba(0,255,135,0.2), rgba(0,255,135,0.05)); 
    border-color: #00ff87; 
    color: #00ff87; 
  }
  .message.success::before { content: '✓'; font-size: 2rem; font-weight: bold; }
  .message.error { 
    background: linear-gradient(135deg, rgba(255,0,128,0.2), rgba(255,0,128,0.05)); 
    border-color: #ff0080; 
    color: #ff0080; 
  }
  .message.error::before { content: '✕'; font-size: 2rem; font-weight: bold; }
  
  @keyframes slideIn { 
    from { opacity: 0; transform: translateY(-30px) scale(0.9); } 
    to { opacity: 1; transform: translateY(0) scale(1); } 
  }
  
  .stats { 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
    gap: 28px; 
    margin-bottom: 48px; 
  }
  
  .stat-card { 
    background: linear-gradient(135deg, rgba(26,26,46,0.9), rgba(22,33,62,0.9));
    backdrop-filter: blur(20px);
    padding: 36px; 
    border-radius: 24px; 
    box-shadow: 0 10px 40px rgba(0,0,0,0.4); 
    border: 2px solid rgba(0,212,255,0.3);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
  }
  
  .stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, #00d4ff, #090979, #ff0080);
  }
  
  .stat-card::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(0,212,255,0.1), transparent);
    transform: translate(-50%, -50%);
    border-radius: 50%;
  }
  
  .stat-card:hover { 
    transform: translateY(-15px) scale(1.03); 
    box-shadow: 0 20px 60px rgba(0,212,255,0.4); 
    border-color: #00d4ff;
  }
  
  .stat-card.total::before { background: linear-gradient(90deg, #00d4ff, #0066ff); }
  .stat-card.filed::before { background: linear-gradient(90deg, #00d4ff, #00ffff); }
  .stat-card.investigating::before { background: linear-gradient(90deg, #ffd700, #ff8c00); }
  .stat-card.closed::before { background: linear-gradient(90deg, #00ff87, #00d4aa); }
  
  .stat-card h3 { 
    font-size: 4rem; 
    margin: 0; 
    background: linear-gradient(135deg, #00d4ff, #ff0080);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-weight: 900;
    line-height: 1;
    position: relative;
    z-index: 1;
    filter: drop-shadow(0 0 12px rgba(0,212,255,0.6));
  }
  
  .stat-card p { 
    margin: 20px 0 0 0; 
    color: rgba(255,255,255,0.8); 
    font-size: 1.1rem; 
    font-weight: 700; 
    text-transform: uppercase; 
    letter-spacing: 1.5px; 
    position: relative;
    z-index: 1;
  }
  
  .card { 
    background: linear-gradient(135deg, rgba(26,26,46,0.9), rgba(22,33,62,0.9)); 
    backdrop-filter: blur(20px);
    border-radius: 24px; 
    padding: 40px; 
    margin-bottom: 32px; 
    box-shadow: 0 10px 40px rgba(0,0,0,0.4); 
    border: 2px solid rgba(0,212,255,0.3); 
  }
  
  .card h2 { 
    font-size: 1.8rem; 
    background: linear-gradient(135deg, #00d4ff, #ff0080);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 32px; 
    padding-bottom: 20px; 
    border-bottom: 3px solid;
    border-image: linear-gradient(90deg, #00d4ff, #090979, #ff0080) 1;
    font-weight: 900; 
    display: flex; 
    align-items: center; 
    gap: 12px; 
  }
  
  table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
  thead { background: linear-gradient(135deg, #00d4ff 0%, #090979 100%); }
  th { 
    padding: 20px; 
    text-align: left; 
    font-weight: 800; 
    text-transform: uppercase; 
    font-size: 0.85rem; 
    letter-spacing: 1.5px;
    color: white;
    text-shadow: 0 2px 8px rgba(0,0,0,0.3);
  }
  td { 
    padding: 20px; 
    border-bottom: 1px solid rgba(0,212,255,0.1); 
    color: rgba(255,255,255,0.9);
  }
  tbody tr { transition: all 0.3s ease; }
  tbody tr:hover { 
    background: linear-gradient(135deg, rgba(0,212,255,0.1), rgba(255,0,128,0.05)); 
    transform: scale(1.01);
    box-shadow: 0 4px 20px rgba(0,212,255,0.2);
  }
  
  .badge { 
    padding: 8px 18px; 
    border-radius: 30px; 
    font-size: 0.75rem; 
    font-weight: 800; 
    text-transform: uppercase; 
    letter-spacing: 1px;
    display: inline-block;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
  }
  .badge-filed { 
    background: linear-gradient(135deg, #00d4ff, #0066ff); 
    color: white;
    box-shadow: 0 4px 20px rgba(0,212,255,0.5);
  }
  .badge-investigating { 
    background: linear-gradient(135deg, #ffd700, #ff8c00); 
    color: #000;
    box-shadow: 0 4px 20px rgba(255,215,0,0.5);
  }
  .badge-closed { 
    background: linear-gradient(135deg, #00ff87, #00d4aa); 
    color: #000;
    box-shadow: 0 4px 20px rgba(0,255,135,0.5);
  }
  
  .action-form { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
  .action-form select { 
    padding: 12px 18px; 
    font-size: 0.9rem; 
    border: 2px solid rgba(0,212,255,0.3); 
    border-radius: 12px; 
    transition: all 0.3s; 
    background: rgba(26,26,46,0.8);
    color: #fff;
    font-weight: 600;
  }
  .action-form select:focus { 
    outline: none; 
    border-color: #00d4ff; 
    box-shadow: 0 0 20px rgba(0,212,255,0.4); 
  }
  
  .btn { 
    padding: 12px 28px; 
    border: none; 
    border-radius: 12px; 
    cursor: pointer; 
    font-size: 0.9rem; 
    font-weight: 800; 
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-transform: uppercase;
    letter-spacing: 1px;
  }
  .btn-sm { padding: 10px 20px; font-size: 0.85rem; }
  .btn-update { 
    background: linear-gradient(135deg, #00d4ff, #090979); 
    color: white;
    box-shadow: 0 4px 20px rgba(0,212,255,0.4);
  }
  .btn-update:hover { 
    transform: translateY(-3px); 
    box-shadow: 0 8px 30px rgba(0,212,255,0.6); 
  }
  .btn-delete { 
    background: linear-gradient(135deg, #ff0080, #ff0040); 
    color: white; 
    text-decoration: none; 
    margin-top: 6px;
    box-shadow: 0 4px 20px rgba(255,0,128,0.4);
  }
  .btn-delete:hover { 
    transform: translateY(-3px); 
    box-shadow: 0 8px 30px rgba(255,0,128,0.6); 
  }
  
  @media (max-width: 768px) { 
    .container { padding: 20px; }
    .page-header { padding: 32px 20px; margin: -20px -20px 28px -20px; }
    .page-header h1 { font-size: 2rem; }
    table { font-size: 0.85rem; } 
    th, td { padding: 14px 10px; } 
    .stats { grid-template-columns: 1fr 1fr; gap: 20px; } 
    .stat-card h3 { font-size: 2.5rem; }
  }
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="container">

<div class="page-header">
  <h1>📊 Dashboard</h1>
  <p>Real-time FIR Management & Analytics</p>
</div>

  <?php if ($message): ?>
    <div class="message <?= htmlspecialchars($message_type) ?>"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat-card total">
      <h3><?= $firs->num_rows ?></h3>
      <p>📄 Total FIRs</p>
    </div>
    <div class="stat-card filed">
      <h3><?php 
        $filed = $conn->query("SELECT COUNT(*) as count FROM fir_reports WHERE status='Filed'");
        echo $filed->fetch_assoc()['count'];
      ?></h3>
      <p>📁 Filed</p>
    </div>
    <div class="stat-card investigating">
      <h3><?php 
        $investigating = $conn->query("SELECT COUNT(*) as count FROM fir_reports WHERE status='Investigating'");
        echo $investigating->fetch_assoc()['count'];
      ?></h3>
      <p>🔍 Investigating</p>
    </div>
    <div class="stat-card closed">
      <h3><?php 
        $closed = $conn->query("SELECT COUNT(*) as count FROM fir_reports WHERE status='Closed'");
        echo $closed->fetch_assoc()['count'];
      ?></h3>
      <p>✅ Closed</p>
    </div>
  </div>

  <div class="card">
    <h2>📋 All FIR Records</h2>
    <?php if ($firs->num_rows === 0): ?>
      <p style="color:rgba(255,255,255,0.6);">No FIRs found.</p>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Complainant</th>
          <th>Phone</th>
          <th>Title</th>
          <th>Location</th>
          <th>Date</th>
          <th>Assigned Officer</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($row = $firs->fetch_assoc()): ?>
        <?php
          $badgeClass = match($row['status']) {
              'Filed' => 'badge-filed',
              'Investigating' => 'badge-investigating',
              'Closed' => 'badge-closed',
              default => ''
          };
        ?>
        <tr>
          <td><?= intval($row['fir_id']) ?></td>
          <td><?= htmlspecialchars($row['full_name']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td title="<?= htmlspecialchars($row['description']) ?>"><?= htmlspecialchars($row['title']) ?></td>
          <td><?= htmlspecialchars($row['location']) ?></td>
          <td><?= htmlspecialchars($row['incident_date']) ?></td>
          <td><?= htmlspecialchars($row['officer_name']) ?></td>
          <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
          <td>
            <form method="POST" class="action-form">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="fir_id" value="<?= intval($row['fir_id']) ?>">

              <select name="status">
                <option <?= $row['status']==='Filed' ? 'selected':'' ?>>Filed</option>
                <option <?= $row['status']==='Investigating' ? 'selected':'' ?>>Investigating</option>
                <option <?= $row['status']==='Closed' ? 'selected':'' ?>>Closed</option>
              </select>

              <select name="officer_id">
                <option value="">-- Assign Officer --</option>
                <?php foreach ($officers_list as $o): ?>
                  <option value="<?= intval($o['officer_id']) ?>"
                    <?= intval($row['officer_id']) === intval($o['officer_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($o['officer_name']) ?> (<?= htmlspecialchars($o['station']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>

              <button type="submit" class="btn btn-sm btn-update">✔ Save</button>
            </form>

            <a href="?delete=<?= intval($row['fir_id']) ?>"
               onclick="return confirm('Delete FIR #<?= intval($row['fir_id']) ?>?')"
               class="btn btn-sm btn-delete">🗑 Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>

</div>

<?php include 'sidebar_close.php'; ?>
</body>
</html>
