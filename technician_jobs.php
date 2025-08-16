<?php
// technician_jobs.php - Technician Job Management
session_start();
if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['technician', 'admin'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle recommendation submission
if(isset($_POST['add_recommendation'])) {
    $job_card_id = $_POST['job_card_id'];
    $recommendation = trim($_POST['recommendation']);
    $priority = $_POST['priority'];
    $estimated_cost = $_POST['estimated_cost'];
    
    if(empty($recommendation)) {
        $error = "Recommendation text is required!";
    } else {
        $query = "INSERT INTO recommendations (job_card_id, technician_id, recommendation, priority, estimated_cost) 
                 VALUES (:job_card_id, :technician_id, :recommendation, :priority, :estimated_cost)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':job_card_id', $job_card_id);
        $stmt->bindParam(':technician_id', $_SESSION['user_id']);
        $stmt->bindParam(':recommendation', $recommendation);
        $stmt->bindParam(':priority', $priority);
        $stmt->bindParam(':estimated_cost', $estimated_cost);
        
        if($stmt->execute()) {
            $success = "Recommendation added successfully!";
        } else {
            $error = "Failed to add recommendation!";
        }
    }
}

// Handle tool requirement submission
if(isset($_POST['add_tool'])) {
    $job_card_id = $_POST['job_card_id'];
    $tool_name = trim($_POST['tool_name']);
    $quantity = $_POST['quantity'];
    
    if(empty($tool_name)) {
        $error = "Tool name is required!";
    } else {
        $query = "INSERT INTO tools_required (job_card_id, tool_name, quantity) 
                 VALUES (:job_card_id, :tool_name, :quantity)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':job_card_id', $job_card_id);
        $stmt->bindParam(':tool_name', $tool_name);
        $stmt->bindParam(':quantity', $quantity);
        
        if($stmt->execute()) {
            $success = "Tool requirement added successfully!";
        } else {
            $error = "Failed to add tool requirement!";
        }
    }
}

// Handle tool status update
if(isset($_POST['update_tool_status'])) {
    $tool_id = $_POST['tool_id'];
    $status = $_POST['tool_status'];
    
    $query = "UPDATE tools_required SET status = :status WHERE id = :tool_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':tool_id', $tool_id);
    
    if($stmt->execute()) {
        $success = "Tool status updated successfully!";
    } else {
        $error = "Failed to update tool status!";
    }
}

// Get technician's assigned jobs
$jobs_query = "SELECT jc.*, 
               c.name as customer_name, c.phone as customer_phone,
               v.make, v.model, v.license_plate, v.year, v.color,
               u_staff.full_name as staff_name
               FROM job_cards jc
               JOIN customers c ON jc.customer_id = c.id
               JOIN vehicles v ON jc.vehicle_id = v.id
               LEFT JOIN users u_staff ON jc.staff_id = u_staff.id
               WHERE jc.technician_id = :technician_id
               ORDER BY jc.created_at DESC";

$jobs_stmt = $db->prepare($jobs_query);
$jobs_stmt->bindParam(':technician_id', $_SESSION['user_id']);
$jobs_stmt->execute();
$jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Jobs - Technician Dashboard";
include 'includes/header.php';
?>

<div class="header">
    <h1>My Assigned Jobs</h1>
    <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
</div>

<div class="container">
    <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if(count($jobs) > 0): ?>
        <?php foreach($jobs as $job): ?>
        <div class="card">
            <div class="form-grid" style="grid-template-columns: 2fr 1fr 1fr;">
                <div>
                    <h3>Job #<?php echo $job['id']; ?> - 
                        <span class="status-badge status-<?php echo $job['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?>
                        </span>
                    </h3>
                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($job['customer_name']); ?> (<?php echo htmlspecialchars($job['customer_phone']); ?>)</p>
                    <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($job['make'] . ' ' . $job['model'] . ' (' . $job['license_plate'] . ')'); ?></p>
                    <?php if($job['year'] || $job['color']): ?>
                    <p><strong>Details:</strong> <?php echo $job['year'] ? $job['year'] . ' ' : ''; ?><?php echo $job['color'] ? htmlspecialchars($job['color']) : ''; ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <p><strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($job['created_at'])); ?></p>
                    <p><strong>Staff:</strong> <?php echo htmlspecialchars($job['staff_name']); ?></p>
                    <?php if($job['total_amount']): ?>
                    <p><strong>Amount:</strong> KSh <?php echo number_format($job['total_amount'], 2); ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <a href="view_job.php?id=<?php echo $job['id']; ?>" class="btn btn-primary">View Details</a>
                </div>
            </div>
            
            <div class="form-group">
                <strong>Service Description:</strong>
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-top: 0.5rem;">
                    <?php echo nl2br(htmlspecialchars($job['service_description'])); ?>
                </div>
            </div>
            
            <?php
            // Get recommendations for this job
            $rec_query = "SELECT r.*, u.full_name FROM recommendations r 
                         JOIN users u ON r.technician_id = u.id 
                         WHERE r.job_card_id = :job_id ORDER BY r.created_at DESC";
            $rec_stmt = $db->prepare($rec_query);
            $rec_stmt->bindParam(':job_id', $job['id']);
            $rec_stmt->execute();
            $recommendations = $rec_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get tools for this job
            $tools_query = "SELECT * FROM tools_required WHERE job_card_id = :job_id ORDER BY created_at";
            $tools_stmt = $db->prepare($tools_query);
            $tools_stmt->bindParam(':job_id', $job['id']);
            $tools_stmt->execute();
            $tools = $tools_stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
                <!-- Recommendations Section -->
                <div>
                    <h4>Recommendations for Next Visit</h4>
                    <?php if(count($recommendations) > 0): ?>
                        <?php foreach($recommendations as $rec): ?>
                        <div style="background: #fff3cd; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; border-left: 4px solid #ffc107;">
                            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 0.5rem;">
                                <span class="status-badge" style="background: 
                                    <?php echo $rec['priority'] == 'high' ? '#dc3545' : ($rec['priority'] == 'medium' ? '#ffc107' : '#28a745'); ?>; 
                                    color: white;"><?php echo ucfirst($rec['priority']); ?></span>
                                <small><?php echo date('M j, Y', strtotime($rec['created_at'])); ?></small>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($rec['recommendation'])); ?></p>
                            <?php if($rec['estimated_cost']): ?>
                            <p><strong>Estimated Cost:</strong> KSh <?php echo number_format($rec['estimated_cost'], 2); ?></p>
                            <?php endif; ?>
                            <small><em>By: <?php echo htmlspecialchars($rec['full_name']); ?></em></small>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p><em>No recommendations added yet.</em></p>
                    <?php endif; ?>
                    
                    <!-- Add Recommendation Form -->
                    <form method="POST" style="background: #e7f3ff; padding: 1rem; border-radius: 5px;">
                        <h5>Add Recommendation</h5>
                        <input type="hidden" name="job_card_id" value="<?php echo $job['id']; ?>">
                        <div class="form-group">
                            <textarea name="recommendation" rows="3" placeholder="Enter recommendation for next visit..." required></textarea>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <select name="priority" required>
                                    <option value="low">Low Priority</option>
                                    <option value="medium" selected>Medium Priority</option>
                                    <option value="high">High Priority</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <input type="number" name="estimated_cost" step="0.01" min="0" placeholder="Estimated Cost (KSh)">
                            </div>
                        </div>
                        <button type="submit" name="add_recommendation" class="btn btn-primary">Add Recommendation</button>
                    </form>
                </div>
                
                <!-- Tools Section -->
                <div>
                    <h4>Tools Required</h4>
                    <?php if(count($tools) > 0): ?>
                        <?php foreach($tools as $tool): ?>
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($tool['tool_name']); ?></strong>
                                <br><small>Quantity: <?php echo $tool['quantity']; ?></small>
                            </div>
                            <div>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="tool_id" value="<?php echo $tool['id']; ?>">
                                    <select name="tool_status" onchange="this.form.submit()" style="font-size: 0.8rem;">
                                        <option value="required" <?php echo $tool['status'] == 'required' ? 'selected' : ''; ?>>Required</option>
                                        <option value="allocated" <?php echo $tool['status'] == 'allocated' ? 'selected' : ''; ?>>Allocated</option>
                                        <option value="returned" <?php echo $tool['status'] == 'returned' ? 'selected' : ''; ?>>Returned</option>
                                    </select>
                                    <input type="hidden" name="update_tool_status" value="1">
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p><em>No tools required yet.</em></p>
                    <?php endif; ?>
                    
                    <!-- Add Tool Form -->
                    <form method="POST" style="background: #f0f8f0; padding: 1rem; border-radius: 5px;">
                        <h5>Add Tool Requirement</h5>
                        <input type="hidden" name="job_card_id" value="<?php echo $job['id']; ?>">
                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <input type="text" name="tool_name" placeholder="Tool name..." required>
                            </div>
                            <div class="form-group">
                                <input type="number" name="quantity" min="1" value="1" required>
                            </div>
                        </div>
                        <button type="submit" name="add_tool" class="btn btn-success">Add Tool</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card">
            <div class="alert alert-info">
                No jobs assigned to you yet. Contact your supervisor for job assignments.
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>