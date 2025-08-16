<?php
// users.php - User Management (Admin only)
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle user creation
if(isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    if(empty($username) || empty($password) || empty($role) || empty($full_name)) {
        $error = "Username, password, role, and full name are required!";
    } elseif($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        // Check if username already exists
        $check_query = "SELECT id FROM users WHERE username = :username";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':username', $username);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = "Username already exists!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (username, password, role, full_name, email, phone) 
                     VALUES (:username, :password, :role, :full_name, :email, :phone)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            
            if($stmt->execute()) {
                $success = "User created successfully!";
                // Clear form
                unset($_POST);
            } else {
                $error = "Failed to create user!";
            }
        }
    }
}

// Handle user deletion
if(isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    
    if($user_id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        // Check if user has associated records
        $check_jobs = $db->prepare("SELECT COUNT(*) as count FROM job_cards WHERE staff_id = :user_id OR technician_id = :user_id");
        $check_jobs->bindParam(':user_id', $user_id);
        $check_jobs->execute();
        $job_count = $check_jobs->fetch()['count'];
        
        if($job_count > 0) {
            $error = "Cannot delete user. They have associated job records.";
        } else {
            $delete_query = "DELETE FROM users WHERE id = :user_id";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->bindParam(':user_id', $user_id);
            
            if($delete_stmt->execute()) {
                $success = "User deleted successfully!";
            } else {
                $error = "Failed to delete user!";
            }
        }
    }
}

// Handle password reset
if(isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_new_password'];
    
    if(empty($new_password)) {
        $error = "New password is required!";
    } elseif($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif(strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $update_query = "UPDATE users SET password = :password WHERE id = :user_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(':password', $hashed_password);
        $update_stmt->bindParam(':user_id', $user_id);
        
        if($update_stmt->execute()) {
            $success = "Password reset successfully!";
        } else {
            $error = "Failed to reset password!";
        }
    }
}

// Get all users
$query = "SELECT * FROM users ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "User Management - Garage System";
include 'includes/header.php';
?>

<div class="header">
    <h1>User Management</h1>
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
        <h3>Add New User</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required 
                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="role">Role *</label>
                    <select id="role" name="role" required>
                        <option value="">Select Role</option>
                        <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                        <option value="staff" <?php echo (isset($_POST['role']) && $_POST['role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                        <option value="technician" <?php echo (isset($_POST['role']) && $_POST['role'] == 'technician') ? 'selected' : ''; ?>>Technician</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                </div>
            </div>
            <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
        </form>
    </div>
    
    <div class="card">
        <h3>System Users (<?php echo count($users); ?> users)</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Contact</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        <?php if($user['id'] == $_SESSION['user_id']): ?>
                        <br><small><em>(You)</em></small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    <td>
                        <span class="status-badge" style="background: 
                            <?php echo $user['role'] == 'admin' ? '#dc3545' : ($user['role'] == 'staff' ? '#007bff' : '#28a745'); ?>; 
                            color: white;">
                            <?php echo ucfirst($user['role']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if($user['email']): ?>
                        <div><?php echo htmlspecialchars($user['email']); ?></div>
                        <?php endif; ?>
                        <?php if($user['phone']): ?>
                        <div><?php echo htmlspecialchars($user['phone']); ?></div>
                        <?php endif; ?>
                        <?php if(!$user['email'] && !$user['phone']): ?>
                        <em>No contact info</em>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                    <td>
                        <?php if($user['id'] != $_SESSION['user_id']): ?>
                        <button onclick="showPasswordReset(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                class="btn btn-warning">Reset Password</button>
                        <button onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" 
                                class="btn btn-danger">Delete</button>
                        <?php else: ?>
                        <em>Current user</em>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- User Statistics -->
    <?php
    $role_stats = [];
    foreach($users as $user) {
        $role = $user['role'];
        $role_stats[$role] = isset($role_stats[$role]) ? $role_stats[$role] + 1 : 1;
    }
    ?>
    
    <div class="stats">
        <div class="stat-card">
            <div class="stat-number"><?php echo count($users); ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo isset($role_stats['admin']) ? $role_stats['admin'] : 0; ?></div>
            <div class="stat-label">Administrators</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo isset($role_stats['staff']) ? $role_stats['staff'] : 0; ?></div>
            <div class="stat-label">Staff Members</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo isset($role_stats['technician']) ? $role_stats['technician'] : 0; ?></div>
            <div class="stat-label">Technicians</div>
        </div>
    </div>
</div>

<!-- Password Reset Modal -->
<div id="passwordModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 10px; width: 90%; max-width: 400px;">
        <h3>Reset Password</h3>
        <p>Reset password for user: <strong id="resetUsername"></strong></p>
        <form method="POST">
            <input type="hidden" id="resetUserId" name="user_id">
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm_new_password">Confirm Password</label>
                <input type="password" id="confirm_new_password" name="confirm_new_password" required minlength="6">
            </div>
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button type="button" onclick="hidePasswordReset()" class="btn btn-secondary">Cancel</button>
                <button type="submit" name="reset_password" class="btn btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 10px; width: 90%; max-width: 400px;">
        <h3>Confirm Delete</h3>
        <p>Are you sure you want to delete user: <strong id="deleteUsername"></strong>?</p>
        <p><em>This action cannot be undone!</em></p>
        <form method="POST">
            <input type="hidden" id="deleteUserId" name="user_id">
            <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button type="button" onclick="hideDelete()" class="btn btn-secondary">Cancel</button>
                <button type="submit" name="delete_user" class="btn btn-danger">Delete User</button>
            </div>
        </form>
    </div>
</div>

<script>
function showPasswordReset(userId, username) {
    document.getElementById('resetUserId').value = userId;
    document.getElementById('resetUsername').textContent = username;
    document.getElementById('passwordModal').style.display = 'block';
}

function hidePasswordReset() {
    document.getElementById('passwordModal').style.display = 'none';
    document.getElementById('new_password').value = '';
    document.getElementById('confirm_new_password').value = '';
}

function confirmDelete(userId, username) {
    document.getElementById('deleteUserId').value = userId;
    document.getElementById('deleteUsername').textContent = username;
    document.getElementById('deleteModal').style.display = 'block';
}

function hideDelete() {
    document.getElementById('deleteModal').style.display = 'none';
}

// Close modals when clicking outside
document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) hidePasswordReset();
});

document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) hideDelete();
});
</script>

</body>
</html>