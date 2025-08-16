<?php
// process_payment.php - Payment Processing
session_start();
if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';
$job_id = isset($_GET['job_id']) ? $_GET['job_id'] : '';

// Handle payment submission
if(isset($_POST['process_payment'])) {
    $job_card_id = $_POST['job_card_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = trim($_POST['transaction_id']);
    
    if(empty($job_card_id) || empty($amount) || empty($payment_method)) {
        $error = "Job, amount, and payment method are required!";
    } elseif($amount <= 0) {
        $error = "Payment amount must be greater than 0!";
    } else {
        try {
            $db->beginTransaction();
            
            // Insert payment record
            $payment_query = "INSERT INTO payments (job_card_id, amount, payment_method, transaction_id) 
                             VALUES (:job_card_id, :amount, :payment_method, :transaction_id)";
            $payment_stmt = $db->prepare($payment_query);
            $payment_stmt->bindParam(':job_card_id', $job_card_id);
            $payment_stmt->bindParam(':amount', $amount);
            $payment_stmt->bindParam(':payment_method', $payment_method);
            $payment_stmt->bindParam(':transaction_id', $transaction_id);
            $payment_stmt->execute();
            
            // Get total paid and job total
            $total_query = "SELECT 
                           COALESCE(SUM(p.amount), 0) as total_paid,
                           jc.total_amount
                           FROM job_cards jc
                           LEFT JOIN payments p ON jc.id = p.job_card_id
                           WHERE jc.id = :job_id
                           GROUP BY jc.id, jc.total_amount";
            $total_stmt = $db->prepare($total_query);
            $total_stmt->bindParam(':job_id', $job_card_id);
            $total_stmt->execute();
            $totals = $total_stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update payment status
            $payment_status = 'completed';
            if($totals['total_amount'] && $totals['total_paid'] < $totals['total_amount']) {
                $payment_status = 'partial';
            } elseif(!$totals['total_amount']) {
                $payment_status = 'completed';
            }
            
            $update_query = "UPDATE job_cards SET payment_status = :payment_status WHERE id = :job_id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(':payment_status', $payment_status);
            $update_stmt->bindParam(':job_id', $job_card_id);
            $update_stmt->execute();
            
            $db->commit();
            $success = "Payment processed successfully! Payment status: " . ucfirst($payment_status);
            
            // Clear form
            unset($_POST);
        } catch(Exception $e) {
            $db->rollback();
            $error = "Failed to process payment: " . $e->getMessage();
        }
    }
}

// Get pending/incomplete payment jobs
$jobs_query = "SELECT jc.id, jc.total_amount, jc.payment_status,
               c.name as customer_name,
               v.make, v.model, v.license_plate,
               COALESCE(SUM(p.amount), 0) as total_paid
               FROM job_cards jc
               JOIN customers c ON jc.customer_id = c.id
               JOIN vehicles v ON jc.vehicle_id = v.id
               LEFT JOIN payments p ON jc.id = p.job_card_id
               WHERE jc.payment_status IN ('pending', 'partial')
               GROUP BY jc.id, jc.total_amount, jc.payment_status, c.name, v.make, v.model, v.license_plate
               ORDER BY jc.created_at DESC";
$jobs_stmt = $db->prepare($jobs_query);
$jobs_stmt->execute();
$pending_jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

// If job_id is provided, get job details
$selected_job = null;
if($job_id) {
    foreach($pending_jobs as $job) {
        if($job['id'] == $job_id) {
            $selected_job = $job;
            break;
        }
    }
}

$page_title = "Process Payment - Garage System";
include 'includes/header.php';
?>

<div class="header">
    <h1>Process Payment</h1>
    <div>
        <a href="payments.php" class="btn btn-secondary">View All Payments</a>
        <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
    </div>
</div>

<div class="container">
    <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <h3>Process New Payment</h3>
        <?php if(count($pending_jobs) == 0): ?>
            <div class="alert alert-info">
                No jobs with pending payments found. All jobs are fully paid!
            </div>
        <?php else: ?>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="job_card_id">Select Job *</label>
                    <select id="job_card_id" name="job_card_id" required onchange="updateJobInfo()">
                        <option value="">Select Job Card</option>
                        <?php foreach($pending_jobs as $job): ?>
                        <option value="<?php echo $job['id']; ?>" 
                                data-total="<?php echo $job['total_amount']; ?>"
                                data-paid="<?php echo $job['total_paid']; ?>"
                                <?php echo ($selected_job && $selected_job['id'] == $job['id']) ? 'selected' : ''; ?>>
                            Job #<?php echo $job['id']; ?> - <?php echo htmlspecialchars($job['customer_name']); ?> 
                            (<?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method *</label>
                    <select id="payment_method" name="payment_method" required onchange="toggleTransactionId()">
                        <option value="">Select Payment Method</option>
                        <option value="cash">Cash</option>
                        <option value="mpesa">M-Pesa</option>
                        <option value="card">Card</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="amount">Payment Amount (KSh) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" required
                           value="<?php echo isset($_POST['amount']) ? $_POST['amount'] : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="transaction_id">Transaction ID</label>
                    <input type="text" id="transaction_id" name="transaction_id" 
                           placeholder="Required for M-Pesa and Card payments"
                           value="<?php echo isset($_POST['transaction_id']) ? htmlspecialchars($_POST['transaction_id']) : ''; ?>">
                </div>
            </div>
            
            <div id="job_info" style="display: none; background: #f8f9fa; padding: 1rem; border-radius: 5px; margin: 1rem 0;">
                <h4>Job Payment Information</h4>
                <div class="form-grid">
                    <div><strong>Total Amount:</strong> <span id="job_total">KSh 0.00</span></div>
                    <div><strong>Amount Paid:</strong> <span id="job_paid">KSh 0.00</span></div>
                    <div><strong>Balance Due:</strong> <span id="job_balance">KSh 0.00</span></div>
                </div>
            </div>
            
            <button type="submit" name="process_payment" class="btn btn-primary">Process Payment</button>
        </form>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h3>Jobs Pending Payment (<?php echo count($pending_jobs); ?>)</h3>
        <?php if(count($pending_jobs) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Job ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Total Amount</th>
                    <th>Amount Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($pending_jobs as $job): ?>
                <tr>
                    <td><strong>#<?php echo $job['id']; ?></strong></td>
                    <td><?php echo htmlspecialchars($job['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($job['make'] . ' ' . $job['model']); ?><br>
                        <small><?php echo htmlspecialchars($job['license_plate']); ?></small></td>
                    <td>
                        <?php if($job['total_amount']): ?>
                            KSh <?php echo number_format($job['total_amount'], 2); ?>
                        <?php else: ?>
                            <em>Not set</em>
                        <?php endif; ?>
                    </td>
                    <td>KSh <?php echo number_format($job['total_paid'], 2); ?></td>
                    <td>
                        <?php if($job['total_amount']): ?>
                            KSh <?php echo number_format($job['total_amount'] - $job['total_paid'], 2); ?>
                        <?php else: ?>
                            <em>Unknown</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $job['payment_status']; ?>">
                            <?php echo ucfirst($job['payment_status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="?job_id=<?php echo $job['id']; ?>" class="btn btn-primary">Pay</a>
                        <a href="view_job.php?id=<?php echo $job['id']; ?>" class="btn btn-secondary">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="alert alert-success">
            🎉 Excellent! All jobs have been fully paid.
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Payments -->
    <?php
    $recent_query = "SELECT p.*, jc.id as job_id,
                     c.name as customer_name,
                     v.make, v.model, v.license_plate
                     FROM payments p
                     JOIN job_cards jc ON p.job_card_id = jc.id
                     JOIN customers c ON jc.customer_id = c.id
                     JOIN vehicles v ON jc.vehicle_id = v.id
                     ORDER BY p.payment_date DESC
                     LIMIT 10";
    $recent_stmt = $db->prepare($recent_query);
    $recent_stmt->execute();
    $recent_payments = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <?php if(count($recent_payments) > 0): ?>
    <div class="card">
        <h3>Recent Payments</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Job ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Transaction ID</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($recent_payments as $payment): ?>
                <tr>
                    <td><?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></td>
                    <td><strong>#<?php echo $payment['job_id']; ?></strong></td>
                    <td><?php echo htmlspecialchars($payment['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($payment['make'] . ' ' . $payment['model']); ?></td>
                    <td><strong>KSh <?php echo number_format($payment['amount'], 2); ?></strong></td>
                    <td>
                        <span class="status-badge" style="background: 
                            <?php echo $payment['payment_method'] == 'cash' ? '#28a745' : ($payment['payment_method'] == 'mpesa' ? '#17a2b8' : '#ffc107'); ?>; 
                            color: <?php echo $payment['payment_method'] == 'card' ? '#212529' : 'white'; ?>;">
                            <?php echo strtoupper($payment['payment_method']); ?>
                        </span>
                    </td>
                    <td><?php echo $payment['transaction_id'] ? htmlspecialchars($payment['transaction_id']) : '-'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function updateJobInfo() {
    const jobSelect = document.getElementById('job_card_id');
    const selectedOption = jobSelect.options[jobSelect.selectedIndex];
    const jobInfo = document.getElementById('job_info');
    
    if (selectedOption.value) {
        const total = parseFloat(selectedOption.dataset.total) || 0;
        const paid = parseFloat(selectedOption.dataset.paid) || 0;
        const balance = total - paid;
        
        document.getElementById('job_total').textContent = 'KSh ' + total.toLocaleString('en-KE', {minimumFractionDigits: 2});
        document.getElementById('job_paid').textContent = 'KSh ' + paid.toLocaleString('en-KE', {minimumFractionDigits: 2});
        document.getElementById('job_balance').textContent = 'KSh ' + balance.toLocaleString('en-KE', {minimumFractionDigits: 2});
        
        // Set suggested amount to balance due
        if (balance > 0) {
            document.getElementById('amount').value = balance.toFixed(2);
        }
        
        jobInfo.style.display = 'block';
    } else {
        jobInfo.style.display = 'none';
    }
}

function toggleTransactionId() {
    const paymentMethod = document.getElementById('payment_method').value;
    const transactionField = document.getElementById('transaction_id');
    
    if (paymentMethod === 'cash') {
        transactionField.required = false;
        transactionField.placeholder = 'Optional for cash payments';
    } else {
        transactionField.required = true;
        transactionField.placeholder = 'Required for ' + paymentMethod.toUpperCase() + ' payments';
    }
}

// Initialize if job is pre-selected
document.addEventListener('DOMContentLoaded', function() {
    updateJobInfo();
    toggleTransactionId();
});
</script>

</body>
</html>