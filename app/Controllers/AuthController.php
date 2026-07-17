<?php

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new UserModel();
    }

    public function login() {
        // If already logged in, redirect
        if (isLoggedIn()) {
            if ($_SESSION['role'] === 'admin') {
                redirect('/index.php?route=admin/dashboard');
            } else {
                redirect('/index.php?route=teacher/dashboard');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = cleanInput($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = cleanInput($_POST['role'] ?? '');

            if (empty($username) || empty($password)) {
                setFlash('danger', 'Please fill in all fields.');
            } else {
                $user = $this->userModel->authenticate($username, $password);
                if ($user && ($role === '' || $user['role'] === $role)) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['display_name'] = ($user['role'] === 'teacher') ? $user['teacher_name'] : 'Administrator';

                    logActivity('User Login', "User {$user['username']} logged in successfully as {$user['role']}.");

                    setFlash('success', "Welcome back, {$_SESSION['display_name']}!");
                    if ($user['role'] === 'admin') {
                        redirect('/index.php?route=admin/dashboard');
                    } else {
                        redirect('/index.php?route=teacher/dashboard');
                    }
                } else {
                    if ($user && $user['role'] !== $role) {
                        setFlash('danger', 'Unauthorized role access option selected for these credentials.');
                        logActivity('Failed Login Attempt (Incorrect Access Option)', "Username: $username");
                    } else {
                        setFlash('danger', 'Invalid username or password.');
                        logActivity('Failed Login Attempt', "Username: $username");
                    }
                }
            }
        }

        // Render Login View
        require_once __DIR__ . '/../Views/auth/login.php';
    }

    public function logout() {
        if (isLoggedIn()) {
            logActivity('User Logout', "User {$_SESSION['username']} logged out.");
            
            // Unset all session variables
            $_SESSION = [];

            // Destroy the session
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            session_destroy();
        }
        
        // Start a fresh session to hold the logout flash message
        session_start();
        setFlash('success', 'You have been successfully logged out.');
        redirect('/index.php?route=auth/login');
    }
}
