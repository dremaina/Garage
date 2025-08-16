<?php
// vehicles.php - Vehicle Management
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
if(isset($_POST['add_vehicle'])) {
    $customer_id = $_POST['customer_id'];
    $make = trim($_POST['make']);
    $model = trim($_POST['model']);
    $year = $_POST['year'];
    $license_plate = trim($_POST['license_plate']);
    $vin = trim($_POST['vin']);
    $color = trim($_POST['color']);
    $mileage = $_POST['mileage'];
    
    if(empty($customer_id) || empty($make) || empty($model) || empty($license_plate)) {
        $error = "Customer, make, model, and license plate are required!";
    } else {
        // Check if license plate already exists
        $check_query = "SELECT id FROM vehicles WHERE license_plate = :license_plate";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':license_plate', $license_plate);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = "A vehicle with this license plate already exists!";
        } else {
            $query = "INSERT INTO vehicles (customer_id, make, model, year, license_plate, vin, color, mileage) 
                     VALUES (:customer_id, :make, :model, :year, :license_plate, :vin, :color, :mileage)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':customer_id', $customer_id);
            $stmt->bindParam(':make', $make);
            $stmt->bindParam(':model', $model);
            $stmt->bindParam(':year', $year);
            $stmt->bindParam(':license_plate', $license_plate);
            $stmt->bindParam(':vin', $vin);
            $stmt->bindParam(':color', $color);
            $stmt->bindParam(':mileage', $mileage);
            
            if($stmt->execute()) {
                $success = "Vehicle added successfully!";
            } else {
                $error = "Failed to add vehicle!";
            }
        }
    }
}

// Get all customers for dropdown
$customer_query = "SELECT id, name, phone FROM customers ORDER BY name";
$customer_stmt = $db->prepare($customer_query);
$customer_stmt->execute();
$customers = $customer_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all vehicles with customer info
$query = "SELECT v.*, c.name as customer_name, c.phone as customer_phone 
          FROM vehicles v 
          JOIN customers c ON v.customer_id = c.id 
          ORDER BY v.id DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Vehicle Management - Garage System";
include 'includes/header.php';
?>

<div class="header">
    <h1>Vehicle Management</h1>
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
        <h3>Add New Vehicle</h3>
        <?php if(count($customers) == 0): ?>
            <div class="alert alert-warning">
                No customers found. <a href="customers.php">Add a customer</a> first before adding vehicles.
            </div>
        <?php else: ?>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_id">Customer *</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>" 
                                <?php echo (isset($_POST['customer_id']) && $_POST['customer_id'] == $customer['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($customer['name'] . ' - ' . $customer['phone']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="make">Make *</label>
                    <input type="text" id="make" name="make" required 
                           value="<?php echo isset($_POST['make']) ? htmlspecialchars($_POST['make']) : ''; ?>"
                           placeholder="e.g., Toyota, Honda, Ford">
                </div>
                <div class="form-group">
                    <label for="model">Model *</label>
                    <input type="text" id="model" name="model" required 
                           value="<?php echo isset($_POST['model']) ? htmlspecialchars($_POST['model']) : ''; ?>"
                           placeholder="e.g., Camry, Civic, F-150">
                </div>
                <div class="form-group">
                    <label for="year">Year</label>
                    <input type="number" id="year" name="year" min="1900" max="<?php echo date('Y') + 1; ?>" 
                           value="<?php echo isset($_POST['year']) ? $_POST['year'] : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="license_plate">License Plate *</label>
                    <input type="text" id="license_plate" name="license_plate" required 
                           value="<?php echo isset($_POST['license_plate']) ? htmlspecialchars($_POST['license_plate']) : ''; ?>"
                           style="text-transform: uppercase;">
                </div>
                <div class="form-group">
                    <label for="vin">VIN Number</label>
                    <input type="text" id="vin" name="vin" 
                           value="<?php echo isset($_POST['vin']) ? htmlspecialchars($_POST['vin']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="color">Color</label>
                    <input type="text" id="color" name="color" 
                           value="<?php echo isset($_POST['color']) ? htmlspecialchars($_POST['color']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="mileage">Mileage (km)</label>
                    <input type="number" id="mileage" name="mileage" min="0" 
                           value="<?php echo isset($_POST['mileage']) ? $_POST['mileage'] : ''; ?>">
                </div>
            </div>
            <button type="submit" name="add_vehicle" class="btn btn-primary">Add Vehicle</button>
        </form>
        <?php endif; ?>
    </div>
    
    <div class="card">
        <h3>Vehicle List (<?php echo count($vehicles); ?> vehicles)</h3>
        <?php if(count($vehicles) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>License Plate</th>
                    <th>Year</th>
                    <th>Color</th>
                    <th>Mileage</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($vehicles as $vehicle): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($vehicle['customer_name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($vehicle['customer_phone']); ?></small>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></strong>
                        <?php if($vehicle['vin']): ?>
                        <br><small>VIN: <?php echo htmlspecialchars($vehicle['vin']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td><strong><?php echo htmlspecialchars($vehicle['license_plate']); ?></strong></td>
                    <td><?php echo $vehicle['year'] ? $vehicle['year'] : 'N/A'; ?></td>
                    <td><?php echo htmlspecialchars($vehicle['color']); ?></td>
                    <td><?php echo $vehicle['mileage'] ? number_format($vehicle['mileage']) . ' km' : 'N/A'; ?></td>
                    <td>
                        <a href="edit_vehicle.php?id=<?php echo $vehicle['id']; ?>" class="btn btn-secondary">Edit</a>
                        <a href="create_job.php?vehicle_id=<?php echo $vehicle['id']; ?>" class="btn btn-success">New Job</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p>No vehicles found. Add your first vehicle above.</p>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-uppercase license plate
document.getElementById('license_plate').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

</body>
</html>