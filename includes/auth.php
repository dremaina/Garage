<?php
// includes/auth.php - Authentication Class
class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function login($username, $password) {
        $query = "SELECT id, username, password, role, full_name FROM users WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $row['password'])) {
                session_start();
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['full_name'] = $row['full_name'];
                return true;
            }
        }
        return false;
    }
    
    public function logout() {
        session_start();
        session_unset();
        session_destroy();
    }
    
    public function isLoggedIn() {
        session_start();
        return isset($_SESSION['user_id']);
    }
    
    public function requireLogin() {
        if(!$this->isLoggedIn()) {
            header("Location: index.php");
            exit();
        }
    }
    
    public function requireRole($roles) {
        session_start();
        if(!in_array($_SESSION['role'], $roles)) {
            header("Location: unauthorized.php");
            exit();
        }
    }
}
?>