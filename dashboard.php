<?php
// dashboard.php - Main Dashboard
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$page_title = "Dashboard - Garage Management System";
include 'includes/header.php';

// Get statistics
$stats = [];

// Total customers
$stmt = $db->query("SELECT COUNT(*) as count FROM customers");
$stats['customers'] = $stmt->fetch()['count'];

// Total vehicles
$stmt = $db->query("SELECT COUNT(*) as count FROM vehicles");
$stats['vehicles'] = $stmt->fetch()['count'];

// Pending jobs
$stmt = $db->query("SELECT COUNT(*) as count FROM job_cards WHERE status = 'pending'");
$stats['pending_jobs'] = $stmt->fetch()['count'];

// Completed jobs today
$stmt = $db->query("SELECT COUNT(*) as count FROM job_cards WHERE status = 'completed' AND DATE(completed_at) = CURDATE()");
$stats['completed_today'] = $stmt->fetch()['count'];

// Total revenue this month
$stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
$stats['monthly_revenue'] = $stmt->fetch()['total'];
?>

<div class="header">
    <h1>🔧 Kwik Auto Garage Dashboard</h1>
    <div class="user-info">
        <span>Welcome, <?php echo $_SESSION['full_name']; ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['customers']; ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['vehicles']; ?></div>
            <div class="stat-label">Total Vehicles</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['pending_jobs']; ?></div>
            <div class="stat-label">Pending Jobs</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['completed_today']; ?></div>
            <div class="stat-label">Completed Today</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">KSh <?php echo number_format($stats['monthly_revenue'], 2); ?></div>
            <div class="stat-label">Monthly Revenue</div>
        </div>
    </div>
    
    <div class="dashboard-grid">
        <?php if($_SESSION['role'] == 'staff' || $_SESSION['role'] == 'admin'): ?>
        <div class="card">
            <h3>Customer & Vehicle Management</h3>
            <p>Manage customer information and vehicle records</p>
            <div class="card-actions">
                <a href="customers.php" class="btn btn-primary">Manage Customers</a>
                <a href="vehicles.php" class="btn btn-secondary">Manage Vehicles</a>
            </div>
        </div>
        
        <div class="card">
            <h3>Job Cards & Services</h3>
            <p>Create and manage service job cards</p>
            <div class="card-actions">
                <a href="job_cards.php" class="btn btn-primary">View Job Cards</a>
                <a href="create_job.php" class="btn btn-secondary">Create New Job</a>
            </div>
        </div>
        
        <div class="card">
            <h3>Payments</h3>
            <p>Process payments and view payment history</p>
            <div class="card-actions">
                <a href="payments.php" class="btn btn-primary">View Payments</a>
                <a href="process_payment.php" class="btn btn-secondary">Process Payment</a>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if($_SESSION['role'] == 'technician' || $_SESSION['role'] == 'admin'): ?>
        <div class="card">
            <h3>Technician Tools</h3>
            <p>View assigned jobs and manage recommendations</p>
            <div class="card-actions">
                <a href="technician_jobs.php" class="btn btn-primary">My Jobs</a>
                <a href="tools.php" class="btn btn-secondary">Tool Management</a>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if($_SESSION['role'] == 'admin'): ?>
        <div class="card">
            <h3>User Management</h3>
            <p>Manage staff and technician accounts</p>
            <div class="card-actions">
                <a href="users.php" class="btn btn-primary">Manage Users</a>
                <a href="add_user.php" class="btn btn-secondary">Add New User</a>
            </div>
        </div>
        
        <div class="card">
            <h3>Reports</h3>
            <p>View comprehensive reports and analytics</p>
            <div class="card-actions">
                <a href="reports.php" class="btn btn-primary">View Reports</a>
                <a href="analytics.php" class="btn btn-secondary">Analytics</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>