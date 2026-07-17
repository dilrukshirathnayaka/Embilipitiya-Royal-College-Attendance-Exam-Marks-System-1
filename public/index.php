<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Dynamically include models so they are available everywhere
require_once __DIR__ . '/../app/Models/UserModel.php';
require_once __DIR__ . '/../app/Models/StudentModel.php';
require_once __DIR__ . '/../app/Models/TeacherModel.php';
require_once __DIR__ . '/../app/Models/ClassModel.php';
require_once __DIR__ . '/../app/Models/SubjectModel.php';
require_once __DIR__ . '/../app/Models/AttendanceModel.php';
require_once __DIR__ . '/../app/Models/MarkModel.php';
require_once __DIR__ . '/../app/Models/ReportModel.php';
require_once __DIR__ . '/../app/Models/LogModel.php';

// Include helpers
require_once __DIR__ . '/../app/Helpers/SmsHelper.php';
require_once __DIR__ . '/../app/Helpers/EmailHelper.php';

// Route parsing
$route = isset($_GET['route']) ? cleanInput($_GET['route']) : '';

// Routing resolution
if (empty($route)) {
    if (isLoggedIn()) {
        if ($_SESSION['role'] === 'admin') {
            redirect('/index.php?route=admin/dashboard');
        } else {
            redirect('/index.php?route=teacher/dashboard');
        }
    } else {
        redirect('/index.php?route=auth/login');
    }
}

// Map of route names to Controller classes and methods
$routes = [
    // Auth
    'auth/login' => ['AuthController', 'login'],
    'auth/logout' => ['AuthController', 'logout'],

    // Admin pages
    'admin/dashboard' => ['AdminController', 'dashboard'],
    
    'admin/teachers' => ['AdminController', 'teachers'],
    'admin/teachers/create' => ['AdminController', 'createTeacher'],
    'admin/teachers/edit' => ['AdminController', 'editTeacher'],
    'admin/teachers/delete' => ['AdminController', 'deleteTeacher'],
    
    'admin/students' => ['AdminController', 'students'],
    'admin/students/create' => ['AdminController', 'createStudent'],
    'admin/students/edit' => ['AdminController', 'editStudent'],
    'admin/students/delete' => ['AdminController', 'deleteStudent'],
    
    'admin/classes' => ['AdminController', 'classes'],
    'admin/classes/create' => ['AdminController', 'createClass'],
    'admin/classes/edit' => ['AdminController', 'editClass'],
    'admin/classes/delete' => ['AdminController', 'deleteClass'],
    
    'admin/subjects' => ['AdminController', 'subjects'],
    'admin/subjects/create' => ['AdminController', 'createSubject'],
    'admin/subjects/edit' => ['AdminController', 'editSubject'],
    'admin/subjects/delete' => ['AdminController', 'deleteSubject'],
    'admin/subjects/assign' => ['AdminController', 'assignSubject'],
    'admin/subjects/unassign' => ['AdminController', 'unassignSubject'],

    'admin/electives' => ['AdminController', 'electives'],
    'admin/electives/assign' => ['AdminController', 'assignElectives'],
    
    'admin/users' => ['AdminController', 'users'],
    'admin/users/create' => ['AdminController', 'createUser'],
    'admin/users/edit' => ['AdminController', 'editUser'],
    'admin/users/delete' => ['AdminController', 'deleteUser'],

    'admin/logs' => ['AdminController', 'logs'],
    'admin/logs/clear' => ['AdminController', 'clearLogs'],
    'admin/backup' => ['BackupController', 'index'],
    'admin/backup/run' => ['BackupController', 'runBackup'],
    'admin/backup/restore' => ['BackupController', 'runRestore'],


    // Teacher pages
    'teacher/dashboard' => ['TeacherController', 'dashboard'],
    'teacher/attendance' => ['AttendanceController', 'index'],
    'teacher/attendance/save' => ['AttendanceController', 'save'],
    
    'teacher/marks' => ['MarkController', 'index'],
    'teacher/marks/save' => ['MarkController', 'save'],
    
    'teacher/practicals' => ['MarkController', 'practicals'],
    'teacher/practicals/save' => ['MarkController', 'savePracticals'],
    
    'teacher/reports' => ['ReportController', 'index'],
    'teacher/reports/generate' => ['ReportController', 'generateRankings'],
    'teacher/reports/card' => ['ReportController', 'reportCard'],
    'teacher/reports/save_comments' => ['ReportController', 'saveComments'],
    'teacher/reports/send_sms' => ['ReportController', 'sendStudentSms'],
    'teacher/reports/send_class_sms' => ['ReportController', 'sendClassSms'],

    // Student transcript pages
    'student/report' => ['StudentReportController', 'index'],
    'student/report/search' => ['StudentReportController', 'search']
];

if (array_key_exists($route, $routes)) {
    list($controllerName, $actionName) = $routes[$route];
    
    $controllerFile = __DIR__ . '/../app/Controllers/' . $controllerName . '.php';
    if (file_exists($controllerFile)) {
        require_once $controllerFile;
        if (class_exists($controllerName)) {
            $controller = new $controllerName();
            if (method_exists($controller, $actionName)) {
                // Execute the action
                $controller->$actionName();
            } else {
                die("Action '$actionName' not found in Controller '$controllerName'.");
            }
        } else {
            die("Controller class '$controllerName' not found.");
        }
    } else {
        die("Controller file for '$controllerName' not found.");
    }
} else {
    // 404
    http_response_code(404);
    echo "<h1>404 Page Not Found</h1>";
    echo "The requested route '" . htmlspecialchars($route) . "' is not valid.";
}
