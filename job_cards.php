<?php
// job_cards.php - View Job Cards
session_start();
if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Handle status updates
if(isset($_POST['update_status'])) {
    $job_id = $_POST['job_id'];
    $new_status = $_POST['status'];
    
    $update_query = "UPDATE job_cards SET status = :status";
    if($new_status == 'completed') {
        $update_query .= ", completed_at = NOW()";
    }
    $update_query .= " WHERE id = :job_id";
    
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':status', $new_status);
    $update_stmt->bindParam(':job_id', $job_id);
    
    if($update_stmt->execute()) {
        $success = "Job status updated successfully!";
    } else {
        $error = "Failed to update job status!";
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with filters
$where_conditions = [];
$params = [];

if($status_filter) {
    $where_conditions[] = "jc.status = :status";
    $params[':status'] = $status_filter;
}

if($search) {
    $where_conditions[] = "(c.name LIKE :search OR c.phone LIKE :search OR 
                           CONCAT(v.make, ' ', v.model) LIKE :search OR 
                           v.license_plate LIKE :search OR 
                           jc.service_description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$where_clause = '';
if(count($where_conditions) > 0) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get job cards with related information
$query = "SELECT jc.*, 
          c.name as customer_name, c.phone as customer_phone,
          v.make, v.model, v.license_plate,
          u_staff.full_name as staff_name,
          u_tech.full_name as technician_name
          FROM job_cards jc
          JOIN customers c ON jc.customer_id = c.id
          JOIN vehicles v ON jc.vehicle_id = v.id
          LEFT JOIN users u_staff ON jc.staff_id = u_staff.id
          LEFT JOIN users u_tech ON jc.technician_id = u_tech.id
          $where_clause
          ORDER BY jc.created_at DESC";

$stmt = $db->prepare($query);
foreach($params as $param => $value) {
    $stmt->bindValue($param, $value);
}
$stmt->execute();
$job_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Job Cards - Garage System";
include 'includes/header.php';
?>

<div class="header">
    <h1>Job Cards Management</h1>
    <div>
        <a href="create_job.php" class="btn btn-primary">Create New Job</a>
        <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
    </div>
</div>

<div class="container">
    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Filters -->
    <div class="card">
        <h3>Filter Job Cards</h3>
        <form method="GET" class="form-grid">
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo ($status_filter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="in_progress" <?php echo ($status_filter == 'in_progress') ? 'selected' : ''; ?>>In Progress</option>
                    <option value="completed" <?php echo ($status_filter == 'completed') ? 'selected' : ''; ?>>Completed</option>
                </select>
            </div>
            <div class="form-group">
                <label for="search">Search</label>
                <input type="text" id="search" name="search" placeholder="Customer name, phone, vehicle..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="form-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="job_cards.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
    
    <div class="card">
        <h3>Job Cards (<?php echo count($job_cards); ?> jobs)</h3>
        <?php if(count($job_cards) > 0): ?>
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Job ID</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Service</th>
                        <th>Technician</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($job_cards as $job): ?>
                    <tr>
                        <td><strong>#<?php echo $job['id']; ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($job['customer_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($job['customer_phone']); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?></strong><br>
                            <small><?php echo htmlspecialchars($job['license_plate']); ?></small>
                        </td>
                        <td>
                            <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars(substr($job['service_description'], 0, 100)); ?>
                                <?php echo strlen($job['service_description']) > 100 ? '...' : ''; ?>
                            </div>
                        </td>
                        <td>
                            <?php echo $job['technician_name'] ? htmlspecialchars($job['technician_name']) : '<em>Not assigned</em>'; ?>
                        </td>
                        <td>
                            <?php if($job['total_amount']): ?>
                                KSh <?php echo number_format($job['total_amount'], 2); ?>
                            <?php else: ?>
                                <em>Not set</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $job['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('M j, Y', strtotime($job['created_at'])); ?><br>
                            <small><?php echo date('g:i A', strtotime($job['created_at'])); ?></small>
                        </td>
                        <td>
                            <div style="white-space: nowrap;">
                                <a href="view_job.php?id=<?php echo $job['id']; ?>" class="btn btn-primary" style="font-size: 0.8rem; padding: 0.3rem 0.6rem;">View</a>
                                
                                <?php if($job['status'] != 'completed'): ?>
                                <form method="POST" style="display: inline-block; margin-left: 0.25rem;">
                                    <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                    <select name="status" style="font-size: 0.8rem; padding: 0.3rem;" onchange="this.form.submit()">
                                        <option value="">Change Status</option>
                                        <?php if($job['status'] == 'pending'): ?>
                                        <option value="in_progress">Start Work</option>
                                        <option value="completed">Complete</option>
                                        <?php elseif($job['status'] == 'in_progress'): ?>
                                        <option value="completed">Complete</option>
                                        <option value="pending">Back to Pending</option>
                                        <?php endif; ?>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <?php if($status_filter || $search): ?>
                No job cards found matching your criteria. <a href="job_cards.php">View all jobs</a>
            <?php else: ?>
                No job cards found. <a href="create_job.php">Create your first job card</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Statistics -->
    <?php
    $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    COALESCE(SUM(total_amount), 0) as total_revenue
                    FROM job_cards";
    $stats_stmt = $db->query($stats_query);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    ?>
    
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Total Jobs</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['completed']; ?></div>
            <div class="stat-label">Completed</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">KSh <?php echo number_format($stats['total_revenue'], 2); ?></div>
            <div class="stat-label">Total Revenue</div>
        </div>
    </div>
</div>

</body>
</html>