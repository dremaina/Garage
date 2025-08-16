<?php
// customers.php - Customer Management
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

// Handle form submission
if(isset($_POST['add_customer'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    
    if(empty($name) || empty($phone)) {
        $error = "Name and phone number are required!";
    } else {
        // Check if phone already exists
        $check_query = "SELECT id FROM customers WHERE phone = :phone";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':phone', $phone);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = "A customer with this phone number already exists!";
        } else {
            $query = "INSERT INTO customers (name, phone, email, address) VALUES (:name, :phone, :email, :address)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':address', $address);
            
            if($stmt->execute()) {
                $success = "Customer added successfully!";
            } else {
                $error = "Failed to add customer!";
            }
        }
    }
}

// Get all customers
$query = "SELECT * FROM customers ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Customer Management - Garage System";
include 'includes/header.php';
?>

<div class="header">
    <h1>Customer Management</h1>
    <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
</div>

<div class="container">
    <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <h3>Add New Customer</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" required 
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
            </div>
            <button type="submit" name="add_customer" class="btn btn-primary">Add Customer</button>
        </form>
    </div>
    
    <div class="card">
        <h3>Customer List (<?php echo count($customers); ?> customers)</h3>
        <?php if(count($customers) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Added</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($customers as $customer): ?>
                <tr>
                    <td><?php echo htmlspecialchars($customer['name']); ?></td>
                    <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                    <td><?php echo htmlspecialchars(substr($customer['address'], 0, 50)); ?><?php echo strlen($customer['address']) > 50 ? '...' : ''; ?></td>
                    <td><?php echo date('Y-m-d', strtotime($customer['created_at'])); ?></td>
                    <td>
                        <a href="edit_customer.php?id=<?php echo $customer['id']; ?>" class="btn btn-secondary">Edit</a>
                        <a href="view_customer.php?id=<?php echo $customer['id']; ?>" class="btn btn-primary">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p>No customers found. Add your first customer above.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>