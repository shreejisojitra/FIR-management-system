<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
  background-attachment: fixed;
  color: #fff;
  min-height: 100vh;
}
.layout { display: flex; min-height: 100vh; }

.sidebar {
  width: 280px;
  background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
  color: white;
  position: fixed;
  height: 100vh;
  left: 0; top: 0;
  z-index: 1000;
  box-shadow: 0 0 40px rgba(0,212,255,0.3);
  border-right: 2px solid rgba(0,212,255,0.2);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.sidebar::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 300px;
  background: radial-gradient(circle at top, rgba(0,212,255,0.15), transparent);
  z-index: 0;
}

.sidebar-header {
  padding: 32px 24px;
  border-bottom: 2px solid rgba(0,212,255,0.2);
  position: relative;
  z-index: 1;
}

.sidebar-header .logo {
  font-size: 1.6rem;
  font-weight: 900;
  color: #b8babe;
  letter-spacing: -0.5px;
  margin-bottom: 6px;
  display: flex;
  align-items: center;
  gap: 10px;
  animation: glow 3s ease-in-out infinite;
}

@keyframes glow {
  0%, 100% { text-shadow: 0 0 10px rgba(0,212,255,0.8), 0 0 20px rgba(0,212,255,0.4); }
  50% { text-shadow: 0 0 20px rgba(0,212,255,1), 0 0 40px rgba(0,212,255,0.6), 0 0 60px rgba(0,212,255,0.3); }
}

.sidebar-header .subtitle {
  font-size: 0.7rem;
  color: rgba(0,212,255,0.8);
  font-weight: 700;
  letter-spacing: 3px;
  text-transform: uppercase;
  margin-left: 44px;
}

.sidebar-nav {
  flex: 1;
  padding: 24px 0;
  overflow-y: auto;
}

.sidebar-nav::-webkit-scrollbar { width: 4px; }
.sidebar-nav::-webkit-scrollbar-track { background: rgba(0,0,0,0.2); }
.sidebar-nav::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #00d4ff, #090979);
  border-radius: 3px;
}

.nav-section { margin-bottom: 28px; }

.nav-section-title {
  padding: 6px 24px;
  font-size: 0.68rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 2px;
  color: rgba(0,212,255,0.5);
  margin-bottom: 6px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 13px 24px;
  color: rgba(255,255,255,0.7);
  text-decoration: none;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  font-size: 0.93rem;
  font-weight: 600;
  margin: 3px 12px;
  border-radius: 12px;
  position: relative;
  overflow: hidden;
}

.nav-item::before {
  content: '';
  position: absolute;
  left: 0; top: 0; bottom: 0;
  width: 4px;
  background: linear-gradient(180deg, #00d4ff, #ff0080);
  transform: scaleY(0);
  transition: transform 0.3s ease;
  border-radius: 0 4px 4px 0;
}

.nav-item:hover {
  background: linear-gradient(135deg, rgba(0,212,255,0.15), rgba(255,0,128,0.1));
  color: #00d4ff;
  transform: translateX(6px);
  box-shadow: 0 4px 20px rgba(0,212,255,0.2);
}

.nav-item:hover::before { transform: scaleY(1); }

.nav-item.active {
  background: linear-gradient(135deg, rgba(0,212,255,0.2), rgba(255,0,128,0.15));
  color: #00d4ff;
  font-weight: 700;
  box-shadow: 0 4px 20px rgba(0,212,255,0.35);
  border: 1px solid rgba(0,212,255,0.3);
}

.nav-item.active::before { transform: scaleY(1); }

.sidebar-footer {
  padding: 18px 24px;
  border-top: 2px solid rgba(0,212,255,0.2);
  font-size: 0.68rem;
  color: rgba(0,212,255,0.5);
  text-align: center;
  font-weight: 600;
  background: rgba(0,0,0,0.3);
}

.main-content {
  margin-left: 280px;
  flex: 1;
  min-height: 100vh;
  width: calc(100% - 280px);
}

.menu-toggle {
  display: none;
  position: fixed;
  top: 18px; left: 18px;
  z-index: 1100;
  background: linear-gradient(135deg, #00d4ff 0%, #090979 100%);
  color: white;
  border: none;
  padding: 12px 16px;
  border-radius: 14px;
  cursor: pointer;
  font-size: 1.4rem;
  box-shadow: 0 6px 28px rgba(0,212,255,0.5);
  transition: all 0.3s ease;
}

.menu-toggle:hover {
  transform: translateY(-2px) scale(1.05);
  box-shadow: 0 10px 36px rgba(0,212,255,0.7);
}

@media (max-width: 768px) {
  .sidebar {
    transform: translateX(-100%);
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  }
  .sidebar.active { transform: translateX(0); }
  .main-content { margin-left: 0; width: 100%; }
  .menu-toggle { display: block; }
  .sidebar-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.8);
    z-index: 999;
    backdrop-filter: blur(6px);
  }
  .sidebar-overlay.active { display: block; }
}
</style>

<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="logo">🛡️ FIR System</div>
      <div class="subtitle">Government Portal</div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-section-title">Main Menu</div>
        <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
          📊 Dashboard
        </a>
        <a href="fir_registration.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'fir_registration.php' ? 'active' : '' ?>">
          📝 File FIR
        </a>
      </div>

      <div class="nav-section">
        <div class="nav-section-title">Management</div>
        <a href="user_details.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'user_details.php' ? 'active' : '' ?>">
          👥 Users
        </a>
        <a href="officer_details.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'officer_details.php' ? 'active' : '' ?>">
          👮 Officers
        </a>
      </div>
    </nav>

    <div class="sidebar-footer">FIR Management System v1.0</div>
  </aside>

  <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()">☰</button>
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

  <div class="main-content">
