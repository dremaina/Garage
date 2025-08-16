<?php
// create_job.php - Create Job Card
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
$selected_vehicle_id = isset($_GET['vehicle_id']) ? $_GET['vehicle_id'] : '';

// Handle form submission
if(isset($_POST['create_job'])) {
    $vehicle_id = $_POST['vehicle_id'];
    $customer_id = $_POST['customer_id'];
    $technician_id = $_POST['technician_id'];
    $service_description = trim($_POST['service_description']);
    $total_amount = $_POST['total_amount'];
    
    if(empty($vehicle_id) || empty($customer_id) || empty($service_description)) {
        $error = "Vehicle, customer, and service description are required!";
    } else {
        $query = "INSERT INTO job_cards (vehicle_id, customer_id, staff_id, technician_id, service_description, total_amount, status) 
                 VALUES (:vehicle_id, :customer_id, :staff_id, :technician_id, :service_description, :total_amount, 'pending')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':vehicle_id', $vehicle_id);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->bindParam(':staff_id', $_SESSION['user_id']);
        $stmt->bindParam(':technician_id', $technician_id);
        $stmt->bindParam(':service_description', $service_description);
        $stmt->bindParam(':total_amount', $total_amount);
        
        if($stmt->execute()) {
            $job_id = $db->lastInsertId();
            $success = "Job card created successfully! Job ID: #" . $job_id;
            
            // Clear form data
            unset($_POST);
        } else {
            $error = "Failed to create job card!";
        }
    }
}

// Get all customers and their vehicles
$customer_query = "SELECT c.id, c.name, c.phone, 
                   GROUP_CONCAT(CONCAT(v.id, ':', v.make, ' ', v.model, ' - ', v.license_plate) SEPARATOR '|') as vehicles
                   FROM customers c 
                   LEFT JOIN vehicles v ON c.id = v.customer_id 
                   GROUP BY c.id, c.name, c.phone 
                   ORDER BY c.name";
$customer_stmt = $db->prepare($customer_query);
$customer_stmt->execute();
$customers = $customer_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get technicians
$tech_query = "SELECT id, full_name FROM users WHERE role = 'technician' ORDER BY full_name";
$tech_stmt = $db->prepare($tech_query);
$tech_stmt->execute();
$technicians = $tech_stmt->fetchAll(PDO::FETCH_ASSOC);

// If vehicle_id is provided, get vehicle and customer info
$selected_vehicle = null;
$selected_customer = null;
if($selected_vehicle_id) {
    $vehicle_query = "SELECT v.*, c.id as customer_id, c.name as customer_name, c.phone 
                     FROM vehicles v 
                     JOIN customers c ON v.customer_id = c.id 
                     WHERE v.id = :vehicle_id";
    $vehicle_stmt = $db->prepare($vehicle_query);
    $vehicle_stmt->bindParam(':vehicle_id', $selected_vehicle_id);
    $vehicle_stmt->execute();
    $selected_vehicle = $vehicle_stmt->fetch(PDO::FETCH_ASSOC);
}

$page_title = "Create Job Card - Garage System";
include 'includes/header.php';
?>

<div class="header">
    <h1>Create New Job Card</h1>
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
        <h3>Job Card Details</h3>
        <?php if(count($customers) == 0): ?>
            <div class="alert alert-warning">
                No customers found. <a href="customers.php">Add customers and vehicles</a> first.
            </div>
        <?php else: ?>
        <form method="POST" id="jobForm">
            <div class="form-grid">
                <div class="form-group">
                    <label for="customer_id">Customer *</label>
                    <select id="customer_id" name="customer_id" required onchange="updateVehicles()">
                        <option value="">Select Customer</option>
                        <?php foreach($customers as $customer): ?>
                        <option value="<?php echo $customer['id']; ?>" 
                                data-vehicles="<?php echo htmlspecialchars($customer['vehicles']); ?>"
                                <?php echo ($selected_vehicle && $selected_vehicle['customer_id'] == $customer['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($customer['name'] . ' - ' . $customer['phone']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="vehicle_id">Vehicle *</label>
                    <select id="vehicle_id" name="vehicle_id" required>
                        <option value="">Select Vehicle</option>
                        <?php if($selected_vehicle): ?>
                        <option value="<?php echo $selected_vehicle['id']; ?>" selected>
                            <?php echo htmlspecialchars($selected_vehicle['make'] . ' ' . $selected_vehicle['model'] . ' - ' . $selected_vehicle['license_plate']); ?>
                        </option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="technician_id">Assign Technician</label>
                    <select id="technician_id" name="technician_id">
                        <option value="">Select Technician (Optional)</option>
                        <?php foreach($technicians as $tech): ?>
                        <option value="<?php echo $tech['id']; ?>">
                            <?php echo htmlspecialchars($tech['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="total_amount">Estimated Amount (KSh)</label>
                    <input type="number" id="total_amount" name="total_amount" step="0.01" min="0" 
                           value="<?php echo isset($_POST['total_amount']) ? $_POST['total_amount'] : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="service_description">Service Description *</label>
                <textarea id="service_description" name="service_description" rows="5" required 
                          placeholder="Describe the services to be performed..."><?php echo isset($_POST['service_description']) ? htmlspecialchars($_POST['service_description']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <button type="submit" name="create_job" class="btn btn-primary">Create Job Card</button>
                <a href="job_cards.php" class="btn btn-secondary">View All Jobs</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
    
    <?php if($selected_vehicle): ?>
    <div class="card">
        <h3>Vehicle Information</h3>
        <div class="form-grid">
            <div><strong>Customer:</strong> <?php echo htmlspecialchars($selected_vehicle['customer_name']); ?></div>
            <div><strong>Phone:</strong> <?php echo htmlspecialchars($selected_vehicle['phone']); ?></div>
            <div><strong>Vehicle:</strong> <?php echo htmlspecialchars($selected_vehicle['make'] . ' ' . $selected_vehicle['model']); ?></div>
            <div><strong>Year:</strong> <?php echo $selected_vehicle['year'] ?: 'N/A'; ?></div>
            <div><strong>License Plate:</strong> <?php echo htmlspecialchars($selected_vehicle['license_plate']); ?></div>
            <div><strong>Color:</strong> <?php echo htmlspecialchars($selected_vehicle['color']); ?></div>
            <div><strong>Mileage:</strong> <?php echo $selected_vehicle['mileage'] ? number_format($selected_vehicle['mileage']) . ' km' : 'N/A'; ?></div>
            <?php if($selected_vehicle['vin']): ?>
            <div><strong>VIN:</strong> <?php echo htmlspecialchars($selected_vehicle['vin']); ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function updateVehicles() {
    const customerSelect = document.getElementById('customer_id');
    const vehicleSelect = document.getElementById('vehicle_id');
    const selectedOption = customerSelect.options[customerSelect.selectedIndex];
    
    // Clear vehicle options
    vehicleSelect.innerHTML = '<option value="">Select Vehicle</option>';
    
    if (selectedOption.value && selectedOption.dataset.vehicles) {
        const vehicles = selectedOption.dataset.vehicles.split('|');
        vehicles.forEach(vehicle => {
            if (vehicle) {
                const [id, info] = vehicle.split(':', 2);
                const option = document.createElement('option');
                option.value = id;
                option.textContent = info;
                vehicleSelect.appendChild(option);
            }
        });
    }
}

// Initialize vehicles if customer is pre-selected
document.addEventListener('DOMContentLoaded', function() {
    const customerSelect = document.getElementById('customer_id');
    if (customerSelect.value) {
        updateVehicles();
        // Re-select the vehicle if it was pre-selected
        const vehicleId = '<?php echo $selected_vehicle_id; ?>';
        if (vehicleId) {
            document.getElementById('vehicle_id').value = vehicleId;
        }
    }
});
</script>

</body>
</html>