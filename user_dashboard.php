<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: simple_login.php");
    exit();
}

// Database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user's vehicles
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll();

// Get user's bookings
$stmt = $pdo->prepare("
    SELECT b.*, v.brand, v.model, v.license_plate, s.service_name, s.price, s.category, s.duration
    FROM bookings b 
    LEFT JOIN vehicles v ON b.vehicle_id = v.id 
    LEFT JOIN services s ON b.service_id = s.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

// Get emergency bookings
$stmt = $pdo->prepare("
    SELECT eb.*, v.brand, v.model, v.license_plate 
    FROM emergency_bookings eb 
    LEFT JOIN vehicles v ON eb.vehicle_id = v.id 
    WHERE eb.user_id = ? 
    ORDER BY eb.created_at DESC
");
$stmt->execute([$user_id]);
$emergency_bookings = $stmt->fetchAll();

// Get notification count
$notification_count = count($bookings) + count($emergency_bookings);

// Get unread notifications (bookings with status pending)
$unread_count = 0;
foreach($bookings as $b) {
    if($b['status'] == 'pending') $unread_count++;
}
foreach($emergency_bookings as $e) {
    if($e['status'] == 'pending') $unread_count++;
}

// Get all services
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name")->fetchAll();

// Get service stats for pie chart
$service_stats = $pdo->query("
    SELECT category, COUNT(*) as count 
    FROM services 
    WHERE is_active = 1 
    GROUP BY category
")->fetchAll();

// Get monthly booking stats
$monthly_bookings = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%b') as month,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
    FROM bookings 
    WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY MONTH(created_at), YEAR(created_at)
    ORDER BY created_at ASC
");
$monthly_bookings->execute([$user_id]);
$monthly_stats = $monthly_bookings->fetchAll();

// Handle quick vehicle add
if(isset($_POST['quick_add_vehicle'])) {
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $license = strtoupper($_POST['license_plate']);
    $color = $_POST['color'] ?? '';
    
    $stmt = $pdo->prepare("INSERT INTO vehicles (user_id, brand, model, year, license_plate, color) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $brand, $model, $year, $license, $color]);
    
    header("Location: user_dashboard.php?msg=Vehicle added successfully! 🚗");
    exit();
}

// Handle emergency booking
if(isset($_POST['emergency_booking'])) {
    $vehicle_id = $_POST['vehicle_id'];
    $emergency_type = $_POST['emergency_type'];
    $description = $_POST['description'];
    $location_url = $_POST['location_url'];
    $photo_path = '';
    
    // Handle photo upload
    if(isset($_FILES['emergency_photo']) && $_FILES['emergency_photo']['error'] == 0) {
        $target_dir = "uploads/emergency/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['emergency_photo']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if(move_uploaded_file($_FILES['emergency_photo']['tmp_name'], $target_file)) {
            $photo_path = $target_file;
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO emergency_bookings (user_id, vehicle_id, emergency_type, description, location_url, photo_path, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->execute([$user_id, $vehicle_id, $emergency_type, $description, $location_url, $photo_path]);
    
    header("Location: user_dashboard.php?msg=Emergency assistance requested! 🆘 We'll contact you immediately.");
    exit();
}

$message = $_GET['msg'] ?? '';
$active_page = $_GET['page'] ?? 'dashboard';

// Theme preference
$theme = $_COOKIE['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CASMS Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Theme Variables */
        [data-theme="light"] {
            --bg-primary: #f8faff;
            --bg-secondary: #ffffff;
            --sidebar-bg: #ffffff;
            --text-primary: #1a1a2e;
            --text-secondary: #4a4a6a;
            --text-muted: #7a7a9a;
            --border-color: #eaeef5;
            --card-shadow: 0 30px 60px -15px rgba(65,88,208,0.15);
            --hover-shadow: 0 40px 80px -15px rgba(200,80,192,0.25);
            --gradient-1: #4158D0;
            --gradient-2: #C850C0;
            --gradient-3: #FFCC70;
            --accent: linear-gradient(135deg, #4158D0, #C850C0);
            --accent-hover: linear-gradient(135deg, #3046c0, #b840b0);
            --chart-bg: rgba(65,88,208,0.05);
            --emergency: #ff4757;
            --emergency-glow: rgba(255,71,87,0.3);
            --sidebar-hover: #f0f3ff;
        }

        [data-theme="dark"] {
            --bg-primary: #0a0a1a;
            --bg-secondary: #16162a;
            --sidebar-bg: #1a1a2e;
            --text-primary: #ffffff;
            --text-secondary: #b0b0d0;
            --text-muted: #8080a0;
            --border-color: #2a2a40;
            --card-shadow: 0 30px 60px -15px rgba(0,0,0,0.5);
            --hover-shadow: 0 40px 80px -15px rgba(200,80,192,0.3);
            --gradient-1: #4158D0;
            --gradient-2: #C850C0;
            --gradient-3: #FFCC70;
            --accent: linear-gradient(135deg, #4158D0, #C850C0);
            --accent-hover: linear-gradient(135deg, #3046c0, #b840b0);
            --chart-bg: rgba(65,88,208,0.15);
            --emergency: #ff4757;
            --emergency-glow: rgba(255,71,87,0.3);
            --sidebar-hover: #252542;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            transition: background-color 0.3s, color 0.3s;
            display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border-color);
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s;
            z-index: 1000;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
            padding: 0 15px;
        }

        .sidebar-logo-icon {
            width: 50px;
            height: 50px;
            background: var(--accent);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-logo-icon i {
            font-size: 25px;
            color: white;
        }

        .sidebar-logo-text h2 {
            font-size: 22px;
            font-weight: 700;
            background: var(--accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .sidebar-logo-text p {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu-item {
            margin-bottom: 10px;
        }

        .sidebar-menu-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 15px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .sidebar-menu-link i {
            width: 24px;
            font-size: 20px;
        }

        .sidebar-menu-link:hover {
            background: var(--sidebar-hover);
            color: var(--gradient-1);
            transform: translateX(5px);
        }

        .sidebar-menu-link.active {
            background: var(--accent);
            color: white;
            box-shadow: 0 10px 20px rgba(65,88,208,0.3);
        }

        .sidebar-menu-link.emergency-link {
            background: rgba(255,71,87,0.1);
            color: var(--emergency);
            border: 1px solid var(--emergency);
            animation: pulse 2s infinite;
        }

        .sidebar-menu-link.emergency-link:hover {
            background: var(--emergency);
            color: white;
        }

        .sidebar-menu-link.emergency-link i {
            color: var(--emergency);
        }

        .sidebar-menu-link.emergency-link:hover i {
            color: white;
        }

        .badge {
            background: var(--emergency);
            color: white;
            padding: 3px 8px;
            border-radius: 30px;
            font-size: 11px;
            margin-left: auto;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            background: var(--bg-secondary);
            padding: 20px 30px;
            border-radius: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            backdrop-filter: blur(10px);
            animation: slideDown 0.5s ease;
        }

        .page-title h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .page-title p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .top-bar-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        /* Notification Icon */
        .notification-icon {
            position: relative;
            cursor: pointer;
            width: 45px;
            height: 45px;
            background: var(--bg-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--border-color);
            transition: all 0.3s;
        }

        .notification-icon:hover {
            border-color: var(--gradient-2);
            transform: scale(1.1);
        }

        .notification-icon i {
            font-size: 20px;
            color: var(--text-primary);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--emergency);
            color: white;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            border: 2px solid var(--bg-secondary);
        }

        /* Notification Panel */
        .notification-panel {
            position: absolute;
            top: 60px;
            right: 0;
            width: 350px;
            background: var(--bg-secondary);
            border-radius: 20px;
            box-shadow: var(--hover-shadow);
            border: 1px solid var(--border-color);
            display: none;
            z-index: 1000;
            max-height: 500px;
            overflow-y: auto;
        }

        .notification-panel.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        .notification-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-header h3 {
            font-size: 16px;
            font-weight: 600;
        }

        .notification-header span {
            background: var(--emergency);
            color: white;
            padding: 3px 10px;
            border-radius: 30px;
            font-size: 12px;
        }

        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s;
            cursor: pointer;
        }

        .notification-item:hover {
            background: var(--bg-primary);
        }

        .notification-item.unread {
            background: rgba(65,88,208,0.05);
            border-left: 3px solid var(--gradient-1);
        }

        .notification-title {
            font-weight: 600;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
        }

        .notification-time {
            font-size: 11px;
            color: var(--text-muted);
        }

        .notification-desc {
            font-size: 13px;
            color: var(--text-secondary);
        }

        /* Theme Toggle */
        .theme-toggle {
            width: 80px;
            height: 40px;
            background: var(--bg-primary);
            border-radius: 40px;
            position: relative;
            cursor: pointer;
            border: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 5px;
        }

        .theme-toggle i {
            font-size: 20px;
            z-index: 2;
            transition: all 0.3s;
        }

        .fa-sun {
            color: #fbbf24;
            margin-left: 5px;
        }

        .fa-moon {
            color: #818cf8;
            margin-right: 5px;
        }

        .theme-toggle-slider {
            width: 34px;
            height: 34px;
            background: var(--accent);
            border-radius: 50%;
            position: absolute;
            top: 1px;
            left: 1px;
            transition: transform 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            box-shadow: 0 5px 10px rgba(65,88,208,0.3);
        }

        [data-theme="dark"] .theme-toggle-slider {
            transform: translateX(40px);
        }

        /* User Menu */
        .user-menu {
            position: relative;
        }

        .user-trigger {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 20px;
            background: var(--bg-primary);
            border-radius: 40px;
            cursor: pointer;
            border: 2px solid var(--border-color);
            transition: all 0.3s;
        }

        .user-trigger:hover {
            border-color: var(--gradient-2);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 20px;
        }

        .user-details {
            line-height: 1.4;
        }

        .user-name {
            font-weight: 700;
            color: var(--text-primary);
        }

        .user-role {
            font-size: 12px;
            color: var(--gradient-2);
            font-weight: 600;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 15px;
            background: var(--bg-secondary);
            border-radius: 20px;
            box-shadow: var(--hover-shadow);
            width: 220px;
            display: none;
            z-index: 1000;
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .dropdown-menu.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        .dropdown-item {
            padding: 15px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--text-primary);
            text-decoration: none;
            transition: all 0.3s;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        .dropdown-item:hover {
            background: var(--bg-primary);
            padding-left: 25px;
        }

        .dropdown-item i {
            width: 20px;
            color: var(--gradient-2);
            font-size: 18px;
        }

        .logout-item {
            color: #ff6b6b;
        }

        .logout-item i {
            color: #ff6b6b;
        }

        /* Content Sections */
        .content-section {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .content-section.active {
            display: block;
        }

        /* Welcome Section */
        .welcome-section {
            text-align: center;
            margin-bottom: 50px;
        }

        .welcome-section h2 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
            background: var(--accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .welcome-section h2 i {
            font-size: 50px;
            display: inline-block;
            animation: heartbeat 1.5s ease infinite;
        }

        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            25% { transform: scale(1.1); }
            50% { transform: scale(1); }
            75% { transform: scale(1.05); }
        }

        .date-badge {
            background: var(--bg-secondary);
            padding: 15px 30px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 20px;
            font-size: 16px;
            font-weight: 500;
            border: 1px solid var(--border-color);
            box-shadow: var(--card-shadow);
            color: var(--text-secondary);
        }

        .date-badge i {
            color: var(--gradient-2);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 50px;
        }

        .stat-card {
            background: var(--bg-secondary);
            padding: 30px;
            border-radius: 30px;
            text-align: center;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent);
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--hover-shadow);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            background: var(--accent);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 30px;
        }

        .stat-number {
            font-size: 42px;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 8px;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 15px;
            font-weight: 500;
        }

        /* Charts Container */
        .charts-container {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 30px;
            margin-bottom: 60px;
        }

        .chart-card {
            background: var(--bg-secondary);
            border-radius: 40px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .chart-card:hover {
            box-shadow: var(--hover-shadow);
        }

        .chart-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .chart-header i {
            font-size: 28px;
            color: var(--gradient-2);
        }

        .chart-header h3 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .chart-body {
            position: relative;
            height: 350px;
            width: 100%;
        }

        canvas#servicesPieChart {
            max-height: 350px;
            max-width: 350px;
            margin: 0 auto;
            display: block;
        }

        canvas#bookingsBarChart {
            max-height: 350px;
            width: 100%;
        }

        /* Emergency Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--bg-secondary);
            border-radius: 40px;
            padding: 40px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--hover-shadow);
            animation: slideUp 0.3s ease;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .modal-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--emergency);
        }

        .modal-header h2 i {
            margin-right: 10px;
        }

        .close-btn {
            background: none;
            border: none;
            color: var(--text-secondary);
            font-size: 24px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .close-btn:hover {
            color: var(--emergency);
            transform: rotate(90deg);
        }

        .emergency-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group label i {
            color: var(--emergency);
            margin-right: 5px;
        }

        .form-group select,
        .form-group textarea,
        .form-group input {
            width: 100%;
            padding: 15px 20px;
            background: var(--bg-primary);
            border: 2px solid var(--border-color);
            border-radius: 20px;
            color: var(--text-primary);
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-group select:focus,
        .form-group textarea:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--emergency);
            box-shadow: 0 0 0 4px var(--emergency-glow);
        }

        /* Free Location Picker */
        .location-picker {
            border: 2px solid var(--border-color);
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .location-picker iframe {
            width: 100%;
            height: 300px;
            border: none;
        }

        .location-url-input {
            margin-top: 10px;
        }

        .location-url-input input {
            width: 100%;
            padding: 12px 15px;
            background: var(--bg-primary);
            border: 2px solid var(--border-color);
            border-radius: 15px;
            color: var(--text-primary);
            font-size: 14px;
        }

        .emergency-type-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .emergency-type-btn {
            padding: 20px;
            background: var(--bg-primary);
            border: 2px solid var(--border-color);
            border-radius: 20px;
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .emergency-type-btn i {
            font-size: 30px;
            margin-bottom: 10px;
            display: block;
            color: var(--emergency);
        }

        .emergency-type-btn span {
            font-size: 14px;
            font-weight: 600;
            display: block;
        }

        .emergency-type-btn:hover {
            border-color: var(--emergency);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px var(--emergency-glow);
        }

        .emergency-type-btn.selected {
            background: var(--emergency);
            color: white;
            border-color: var(--emergency);
        }

        .emergency-type-btn.selected i {
            color: white;
        }

        .photo-upload {
            border: 2px dashed var(--border-color);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .photo-upload:hover {
            border-color: var(--emergency);
            background: var(--bg-primary);
        }

        .photo-upload i {
            font-size: 40px;
            color: var(--emergency);
            margin-bottom: 10px;
        }

        .photo-preview {
            display: none;
            margin-top: 20px;
            border-radius: 20px;
            overflow: hidden;
            position: relative;
        }

        .photo-preview img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .remove-photo {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(255,71,87,0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .submit-emergency {
            background: var(--emergency);
            color: white;
            border: none;
            padding: 18px;
            border-radius: 20px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .submit-emergency:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 30px var(--emergency-glow);
        }

        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .service-card {
            background: var(--bg-secondary);
            border-radius: 30px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all 0.3s;
            text-align: center;
        }

        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--hover-shadow);
        }

        .service-icon {
            width: 80px;
            height: 80px;
            background: var(--accent);
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 35px;
        }

        .service-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .service-price {
            font-size: 28px;
            font-weight: 800;
            color: var(--gradient-2);
            margin-bottom: 10px;
        }

        .service-duration {
            color: var(--text-secondary);
            margin-bottom: 20px;
            font-size: 14px;
        }

        .book-btn {
            display: inline-block;
            padding: 12px 35px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 40px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .book-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(65,88,208,0.3);
        }

        /* Recent Bookings */
        .recent-section {
            background: var(--bg-secondary);
            border-radius: 40px;
            padding: 35px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            margin-top: 30px;
        }

        .booking-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s;
        }

        .booking-item:last-child {
            border-bottom: none;
        }

        .booking-item:hover {
            background: var(--bg-primary);
            border-radius: 20px;
            padding-left: 30px;
        }

        .booking-info h4 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .booking-info p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .booking-status {
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-in_progress {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        /* Emergency List */
        .emergency-list {
            background: var(--bg-secondary);
            border-radius: 40px;
            padding: 35px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            margin-top: 30px;
        }

        .emergency-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s;
            background: rgba(255,71,87,0.05);
            border-radius: 20px;
            margin-bottom: 10px;
        }

        .emergency-item:hover {
            background: rgba(255,71,87,0.1);
            transform: translateX(5px);
        }

        .emergency-info h4 {
            font-size: 18px;
            font-weight: 600;
            color: var(--emergency);
            margin-bottom: 5px;
        }

        .emergency-info p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .emergency-badge {
            background: var(--emergency);
            color: white;
            padding: 5px 15px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
        }

        .location-link {
            color: var(--gradient-1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            margin-top: 5px;
        }

        .location-link:hover {
            color: var(--gradient-2);
        }

        /* Message */
        .message {
            background: var(--accent);
            color: white;
            padding: 20px 30px;
            border-radius: 30px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideDown 0.3s ease;
            font-weight: 500;
            box-shadow: 0 20px 30px rgba(65,88,208,0.3);
        }

        /* Profile Page */
        .profile-container {
            max-width: 600px;
            margin: 0 auto;
            background: var(--bg-secondary);
            border-radius: 40px;
            padding: 40px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 50px;
            font-weight: 700;
        }

        .profile-field {
            margin-bottom: 25px;
        }

        .profile-field label {
            display: block;
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .profile-field input {
            width: 100%;
            padding: 15px 20px;
            background: var(--bg-primary);
            border: 2px solid var(--border-color);
            border-radius: 20px;
            color: var(--text-primary);
            font-size: 16px;
        }

        .save-btn {
            width: 100%;
            padding: 15px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 20px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .save-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(65,88,208,0.3);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 var(--emergency-glow);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(255,71,87,0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255,71,87,0);
            }
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .charts-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                padding: 30px 10px;
            }
            
            .sidebar-logo-text,
            .sidebar-menu-link span {
                display: none;
            }
            
            .sidebar-logo {
                justify-content: center;
            }
            
            .sidebar-menu-link {
                justify-content: center;
            }
            
            .sidebar-menu-link i {
                margin: 0;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .emergency-type-buttons {
                grid-template-columns: 1fr;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-logo">
            <div class="sidebar-logo-icon">
                <i class="fas fa-car"></i>
            </div>
            <div class="sidebar-logo-text">
                <h2>CASMS</h2>
                <p>Auto Management</p>
            </div>
        </div>

        <ul class="sidebar-menu">
            <li class="sidebar-menu-item">
                <a href="?page=dashboard" class="sidebar-menu-link <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="?page=vehicles" class="sidebar-menu-link <?php echo $active_page == 'vehicles' ? 'active' : ''; ?>">
                    <i class="fas fa-car"></i>
                    <span>My Vehicles</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="?page=bookings" class="sidebar-menu-link <?php echo $active_page == 'bookings' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>My Bookings</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="?page=services" class="sidebar-menu-link <?php echo $active_page == 'services' ? 'active' : ''; ?>">
                    <i class="fas fa-tools"></i>
                    <span>Services</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="#" class="sidebar-menu-link emergency-link" onclick="openEmergencyModal()">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Emergency</span>
                    <span class="badge">SOS</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="?page=profile" class="sidebar-menu-link <?php echo $active_page == 'profile' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h2>
                    <?php 
                    switch($active_page) {
                        case 'dashboard': echo 'Dashboard'; break;
                        case 'vehicles': echo 'My Vehicles'; break;
                        case 'bookings': echo 'My Bookings'; break;
                        case 'services': echo 'Services'; break;
                        case 'profile': echo 'My Profile'; break;
                        default: echo 'Dashboard';
                    }
                    ?>
                </h2>
                <p>Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</p>
            </div>

            <div class="top-bar-actions">
                <!-- Notification Icon -->
                <div class="notification-icon" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <?php if($unread_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </div>

                <!-- Notification Panel -->
                <div class="notification-panel" id="notificationPanel">
                    <div class="notification-header">
                        <h3>Notifications</h3>
                        <span><?php echo $unread_count; ?> unread</span>
                    </div>
                    
                    <?php foreach(array_slice($bookings, 0, 3) as $booking): ?>
                    <div class="notification-item <?php echo $booking['status'] == 'pending' ? 'unread' : ''; ?>">
                        <div class="notification-title">
                            <strong>Service Booking</strong>
                            <span class="notification-time"><?php echo date('H:i', strtotime($booking['created_at'])); ?></span>
                        </div>
                        <div class="notification-desc">
                            <?php echo htmlspecialchars($booking['service_name']); ?> for 
                            <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php foreach(array_slice($emergency_bookings, 0, 2) as $emergency): ?>
                    <div class="notification-item <?php echo $emergency['status'] == 'pending' ? 'unread' : ''; ?>">
                        <div class="notification-title">
                            <strong style="color: var(--emergency);">🚨 Emergency</strong>
                            <span class="notification-time"><?php echo date('H:i', strtotime($emergency['created_at'])); ?></span>
                        </div>
                        <div class="notification-desc">
                            <?php echo ucfirst($emergency['emergency_type']); ?> assistance requested
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Theme Toggle -->
                <div class="theme-toggle" onclick="toggleTheme()">
                    <i class="fas fa-sun"></i>
                    <i class="fas fa-moon"></i>
                    <div class="theme-toggle-slider"></div>
                </div>

                <!-- User Menu -->
                <div class="user-menu">
                    <div class="user-trigger" onclick="toggleDropdown()">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                            <div class="user-role"><?php echo ucfirst($user['role'] ?? 'User'); ?></div>
                        </div>
                        <i class="fas fa-chevron-down" style="color: var(--text-muted);"></i>
                    </div>

                    <div class="dropdown-menu" id="dropdownMenu">
                        <a href="?page=profile" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            <span>My Profile</span>
                        </a>
                        <a href="simple_logout.php" class="dropdown-item logout-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message -->
        <?php if($message): ?>
            <div class="message">
                <i class="fas fa-check-circle" style="font-size: 24px;"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Dashboard Section -->
        <div class="content-section <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>" id="dashboard-section">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h2>Welcome back, <?php echo htmlspecialchars($user['name']); ?>! <i class="fas fa-heart" style="color: #ff6b6b;"></i></h2>
                <p style="font-size: 18px; color: var(--text-secondary); margin-bottom: 20px;">Good to see you again</p>
                <div class="date-badge">
                    <i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
                    <i class="fas fa-clock"></i> <span id="liveTime"><?php echo date('h:i:s A'); ?></span>
                </div>
            </div>

            <!-- First Time User Form -->
            <?php if(empty($vehicles)): ?>
            <div class="first-time-form">
                <h3>Welcome to CASMS! 🎉</h3>
                <p>Let's get started by adding your first vehicle</p>
                
                <form method="POST" class="vehicle-form">
                    <div class="form-row">
                        <input type="text" name="brand" placeholder="Brand (e.g., Toyota)" required>
                        <input type="text" name="model" placeholder="Model (e.g., Camry)" required>
                    </div>
                    <div class="form-row">
                        <input type="number" name="year" placeholder="Year (e.g., 2020)" required>
                        <input type="text" name="license_plate" placeholder="License Plate (e.g., KAA123A)" required>
                    </div>
                    <input type="text" name="color" placeholder="Color (Optional)" style="width: 100%; padding: 18px; border-radius: 20px; background: rgba(255,255,255,0.15); border: none; color: white; margin-bottom: 20px;">
                    <button type="submit" name="quick_add_vehicle">
                        <i class="fas fa-plus-circle"></i> Add My Vehicle
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="stat-number"><?php echo count($vehicles); ?></div>
                    <div class="stat-label">My Vehicles</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number"><?php echo count($bookings); ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number">
                        <?php 
                        $completed = 0;
                        foreach($bookings as $b) {
                            if($b['status'] == 'completed') $completed++;
                        }
                        echo $completed;
                        ?>
                    </div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number">
                        <?php 
                        $pending = 0;
                        foreach($bookings as $b) {
                            if($b['status'] == 'pending') $pending++;
                        }
                        echo $pending;
                        ?>
                    </div>
                    <div class="stat-label">In Progress</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-container">
                <!-- Pie Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <i class="fas fa-chart-pie"></i>
                        <h3>Service Distribution</h3>
                    </div>
                    <div class="chart-body pie-chart-container">
                        <canvas id="servicesPieChart"></canvas>
                    </div>
                </div>

                <!-- Bar Graph -->
                <div class="chart-card">
                    <div class="chart-header">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Monthly Booking Analytics</h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="bookingsBarChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <?php if(!empty($bookings)): ?>
            <div class="recent-section">
                <h3 style="margin-bottom: 20px;">Recent Bookings</h3>
                <?php foreach(array_slice($bookings, 0, 5) as $booking): ?>
                <div class="booking-item">
                    <div class="booking-info">
                        <h4><?php echo htmlspecialchars($booking['service_name'] ?? 'Service Booking'); ?></h4>
                        <p>
                            <i class="fas fa-car"></i> <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?> • 
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($booking['created_at'])); ?>
                        </p>
                    </div>
                    <span class="booking-status status-<?php echo $booking['status']; ?>">
                        <?php echo ucfirst($booking['status']); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Vehicles Section -->
        <div class="content-section <?php echo $active_page == 'vehicles' ? 'active' : ''; ?>" id="vehicles-section">
            <div class="recent-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h3>My Vehicles</h3>
                    <a href="add_vehicle.php" class="book-btn">Add New Vehicle</a>
                </div>
                
                <?php if(empty($vehicles)): ?>
                <p style="text-align: center; color: var(--text-secondary);">No vehicles added yet.</p>
                <?php else: ?>
                <?php foreach($vehicles as $vehicle): ?>
                <div class="booking-item">
                    <div class="booking-info">
                        <h4><?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?></h4>
                        <p>
                            <i class="fas fa-calendar"></i> <?php echo $vehicle['year']; ?> • 
                            <i class="fas fa-palette"></i> <?php echo htmlspecialchars($vehicle['color'] ?? 'N/A'); ?> •
                            <i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($vehicle['license_plate']); ?>
                        </p>
                    </div>
                    <span class="booking-status status-completed">Active</span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bookings Section -->
        <div class="content-section <?php echo $active_page == 'bookings' ? 'active' : ''; ?>" id="bookings-section">
            <div class="recent-section">
                <h3 style="margin-bottom: 30px;">All Bookings</h3>
                
                <?php if(empty($bookings)): ?>
                <p style="text-align: center; color: var(--text-secondary);">No bookings yet.</p>
                <?php else: ?>
                <?php foreach($bookings as $booking): ?>
                <div class="booking-item">
                    <div class="booking-info">
                        <h4><?php echo htmlspecialchars($booking['service_name'] ?? 'Service Booking'); ?></h4>
                        <p>
                            <i class="fas fa-car"></i> <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?> • 
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($booking['created_at'])); ?> •
                            <i class="fas fa-tag"></i> Ksh <?php echo number_format($booking['price'] ?? 0); ?>
                        </p>
                    </div>
                    <span class="booking-status status-<?php echo $booking['status']; ?>">
                        <?php echo ucfirst($booking['status']); ?>
                    </span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if(!empty($emergency_bookings)): ?>
            <div class="emergency-list" style="margin-top: 30px;">
                <h3 style="margin-bottom: 20px; color: var(--emergency);">Emergency Requests</h3>
                <?php foreach($emergency_bookings as $emergency): ?>
                <div class="emergency-item">
                    <div class="emergency-info">
                        <h4>
                            <?php 
                            switch($emergency['emergency_type']) {
                                case 'accident': echo '🚨 Accident Emergency'; break;
                                case 'breakdown': echo '🔧 Vehicle Breakdown'; break;
                                case 'flat_tire': echo '🛞 Flat Tire'; break;
                                case 'battery': echo '⚡ Battery Dead'; break;
                                case 'lockout': echo '🔒 Locked Out'; break;
                                default: echo '⚠️ ' . ucfirst($emergency['emergency_type']);
                            }
                            ?>
                        </h4>
                        <p>
                            <i class="fas fa-car"></i> <?php echo htmlspecialchars($emergency['brand'] . ' ' . $emergency['model']); ?> • 
                            <i class="fas fa-clock"></i> <?php echo date('M d, H:i', strtotime($emergency['created_at'])); ?>
                        </p>
                        <?php if($emergency['location_url']): ?>
                        <a href="<?php echo $emergency['location_url']; ?>" target="_blank" class="location-link">
                            <i class="fas fa-map-marker-alt"></i> View Location
                        </a>
                        <?php endif; ?>
                    </div>
                    <span class="emergency-badge"><?php echo ucfirst($emergency['status']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Services Section -->
        <div class="content-section <?php echo $active_page == 'services' ? 'active' : ''; ?>" id="services-section">
            <div class="services-grid">
                <?php foreach($services as $service): ?>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-wrench"></i>
                    </div>
                    <h4 class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></h4>
                    <div class="service-price">Ksh <?php echo number_format($service['price']); ?></div>
                    <div class="service-duration">
                        <i class="fas fa-clock"></i> <?php echo $service['duration']; ?> mins
                    </div>
                    <?php if(empty($vehicles)): ?>
                        <span class="book-btn disabled" style="opacity: 0.5; cursor: not-allowed;">Add Vehicle First</span>
                    <?php else: ?>
                        <a href="book_service.php?service_id=<?php echo $service['id']; ?>" class="book-btn">Book Now</a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Profile Section -->
        <div class="content-section <?php echo $active_page == 'profile' ? 'active' : ''; ?>" id="profile-section">
            <div class="profile-container">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                    <h2 style="color: var(--text-primary);">My Profile</h2>
                    <p style="color: var(--text-secondary);">Manage your account information</p>
                </div>

                <form method="POST" action="update_profile.php" id="profileForm">
                    <div class="profile-field">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>

                    <div class="profile-field">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="profile-field">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Enter your phone number">
                    </div>

                    <div class="profile-field">
                        <label><i class="fas fa-lock"></i> New Password (leave blank to keep current)</label>
                        <input type="password" name="new_password" placeholder="Enter new password">
                    </div>

                    <div class="profile-field">
                        <label><i class="fas fa-lock"></i> Confirm New Password</label>
                        <input type="password" name="confirm_password" placeholder="Confirm new password">
                    </div>

                    <button type="submit" name="update_profile" class="save-btn">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Emergency Modal -->
    <div class="modal" id="emergencyModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Emergency Assistance</h2>
                <button class="close-btn" onclick="closeEmergencyModal()">&times;</button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="emergency-form" id="emergencyForm" onsubmit="return validateEmergencyForm()">
                <div class="form-group">
                    <label><i class="fas fa-car"></i> Select Vehicle *</label>
                    <select name="vehicle_id" id="emergency_vehicle" required>
                        <option value="">Choose your vehicle</option>
                        <?php foreach($vehicles as $vehicle): ?>
                        <option value="<?php echo $vehicle['id']; ?>">
                            <?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'] . ' - ' . $vehicle['license_plate']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-exclamation-circle"></i> Emergency Type *</label>
                    <div class="emergency-type-buttons">
                        <div class="emergency-type-btn" onclick="selectEmergencyType('accident')">
                            <i class="fas fa-car-crash"></i>
                            <span>Accident</span>
                        </div>
                        <div class="emergency-type-btn" onclick="selectEmergencyType('breakdown')">
                            <i class="fas fa-tools"></i>
                            <span>Breakdown</span>
                        </div>
                        <div class="emergency-type-btn" onclick="selectEmergencyType('flat_tire')">
                            <i class="fas fa-tire"></i>
                            <span>Flat Tire</span>
                        </div>
                        <div class="emergency-type-btn" onclick="selectEmergencyType('battery')">
                            <i class="fas fa-car-battery"></i>
                            <span>Dead Battery</span>
                        </div>
                        <div class="emergency-type-btn" onclick="selectEmergencyType('lockout')">
                            <i class="fas fa-lock"></i>
                            <span>Locked Out</span>
                        </div>
                        <div class="emergency-type-btn" onclick="selectEmergencyType('other')">
                            <i class="fas fa-question-circle"></i>
                            <span>Other</span>
                        </div>
                    </div>
                    <input type="hidden" name="emergency_type" id="emergency_type" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Your Location * (Click on map to select)</label>
                    <div class="location-picker">
                        <iframe id="mapIframe" width="100%" height="300" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" 
                            src="https://www.openstreetmap.org/export/embed.html?bbox=-0.004017949104309083%2C51.47612752641776%2C0.00030577182769775396%2C51.478569861898606&layer=mapnik&marker=51.47734856672978%2C-0.001855890086233557" 
                            style="border: none; border-radius: 15px;">
                        </iframe>
                    </div>
                    <div class="location-url-input">
                        <input type="url" name="location_url" id="location_url" placeholder="Or paste Google Maps link" required>
                        <small style="color: var(--text-muted); display: block; margin-top: 5px;">📍 Share your exact location from Google Maps</small>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-camera"></i> Take Photo (Optional)</label>
                    <div class="photo-upload" onclick="document.getElementById('photoInput').click()">
                        <i class="fas fa-camera"></i>
                        <p>Click to take a photo of the situation</p>
                    </div>
                    <input type="file" id="photoInput" name="emergency_photo" accept="image/*" capture="environment" style="display: none;" onchange="previewPhoto(this)">
                    <div class="photo-preview" id="photoPreview">
                        <img id="previewImg" src="" alt="Preview">
                        <button type="button" class="remove-photo" onclick="removePhoto()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-pencil-alt"></i> Description *</label>
                    <textarea name="description" id="emergency_description" rows="4" placeholder="Describe the emergency situation..." required></textarea>
                </div>

                <button type="submit" name="emergency_booking" class="submit-emergency">
                    <i class="fas fa-exclamation-triangle"></i>
                    Request Emergency Assistance
                </button>
            </form>
        </div>
    </div>

    <script>
        // Live Time Update
        function updateTime() {
            const now = new Date();
            const options = { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: true 
            };
            const timeElement = document.getElementById('liveTime');
            if(timeElement) {
                timeElement.textContent = now.toLocaleTimeString('en-US', options);
            }
        }
        updateTime();
        setInterval(updateTime, 1000);

        // Theme Toggle
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            document.cookie = `theme=${newTheme}; path=/; max-age=31536000`;
        }

        // Dropdown Toggle
        function toggleDropdown() {
            document.getElementById('dropdownMenu').classList.toggle('active');
        }

        // Close dropdown when clicking outside
        window.addEventListener('click', function(event) {
            const dropdown = document.getElementById('dropdownMenu');
            const trigger = document.querySelector('.user-trigger');
            
            if (trigger && !trigger.contains(event.target) && dropdown && !dropdown.contains(event.target)) {
                dropdown.classList.remove('active');
            }
            
            // Close notification panel when clicking outside
            const notifPanel = document.getElementById('notificationPanel');
            const notifIcon = document.querySelector('.notification-icon');
            
            if (notifIcon && !notifIcon.contains(event.target) && notifPanel && !notifPanel.contains(event.target)) {
                notifPanel.classList.remove('active');
            }
        });

        // Notification Panel
        function toggleNotifications() {
            document.getElementById('notificationPanel').classList.toggle('active');
        }

        // Emergency Modal Functions
        function openEmergencyModal() {
            document.getElementById('emergencyModal').classList.add('active');
        }

        function closeEmergencyModal() {
            document.getElementById('emergencyModal').classList.remove('active');
        }

        // Select Emergency Type
        function selectEmergencyType(type) {
            document.querySelectorAll('.emergency-type-btn').forEach(btn => {
                btn.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.getElementById('emergency_type').value = type;
        }

        // Form Validation
        function validateEmergencyForm() {
            const vehicle = document.getElementById('emergency_vehicle').value;
            const emergencyType = document.getElementById('emergency_type').value;
            const location = document.getElementById('location_url').value;
            const description = document.getElementById('emergency_description').value;
            
            if(!vehicle) {
                alert('Please select a vehicle');
                return false;
            }
            
            if(!emergencyType) {
                alert('Please select emergency type');
                return false;
            }
            
            if(!location) {
                alert('Please provide your location (Google Maps link)');
                return false;
            }
            
            if(!description) {
                alert('Please describe the emergency');
                return false;
            }
            
            return true;
        }

        // Get User Location (opens Google Maps for sharing)
        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const mapsUrl = `https://www.google.com/maps?q=${lat},${lng}`;
                    document.getElementById('location_url').value = mapsUrl;
                    
                    // Update iframe to show location (using OpenStreetMap)
                    document.getElementById('mapIframe').src = `https://www.openstreetmap.org/export/embed.html?bbox=${lng-0.01}%2C${lat-0.01}%2C${lng+0.01}%2C${lat+0.01}&layer=mapnik&marker=${lat}%2C${lng}`;
                });
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        }

        // Call getLocation when modal opens
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-get location when modal opens
            const modal = document.getElementById('emergencyModal');
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.target.classList.contains('active')) {
                        getLocation();
                    }
                });
            });
            
            observer.observe(modal, { attributes: true, attributeFilter: ['class'] });
        });

        // Photo Upload Functions
        function previewPhoto(input) {
            const preview = document.getElementById('photoPreview');
            const previewImg = document.getElementById('previewImg');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        function removePhoto() {
            document.getElementById('photoPreview').style.display = 'none';
            document.getElementById('photoInput').value = '';
        }

        // Profile Form Handling
        document.getElementById('profileForm')?.addEventListener('submit', function(e) {
            const newPass = document.querySelector('input[name="new_password"]').value;
            const confirmPass = document.querySelector('input[name="confirm_password"]').value;
            
            if(newPass && newPass !== confirmPass) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });

        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('emergencyModal');
            if (event.target === modal) {
                closeEmergencyModal();
            }
        });

        // Charts Initialization
        document.addEventListener('DOMContentLoaded', function() {
            // Pie Chart
            const pieCtx = document.getElementById('servicesPieChart')?.getContext('2d');
            if(pieCtx) {
                <?php 
                $pie_labels = [];
                $pie_data = [];
                $pie_colors = ['#4158D0', '#C850C0', '#FFCC70', '#28a745', '#ff6b6b', '#17a2b8', '#fd7e14'];
                
                if(!empty($service_stats)) {
                    foreach($service_stats as $stat) {
                        $pie_labels[] = $stat['category'];
                        $pie_data[] = $stat['count'];
                    }
                } else {
                    $pie_labels = ['Maintenance', 'Repairs', 'Inspection', 'Diagnostic', 'Oil Change'];
                    $pie_data = [12, 8, 5, 7, 10];
                }
                ?>
                
                new Chart(pieCtx, {
                    type: 'pie',
                    data: {
                        labels: <?php echo json_encode($pie_labels); ?>,
                        datasets: [{
                            data: <?php echo json_encode($pie_data); ?>,
                            backgroundColor: <?php echo json_encode(array_slice($pie_colors, 0, count($pie_data))); ?>,
                            borderWidth: 0,
                            hoverOffset: 15
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: getComputedStyle(document.documentElement).getPropertyValue('--text-secondary').trim(),
                                    font: { size: 12 }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0,0,0,0.8)',
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((context.raw / total) * 100).toFixed(1);
                                        return `${context.label}: ${context.raw} (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Bar Chart
            const barCtx = document.getElementById('bookingsBarChart')?.getContext('2d');
            if(barCtx) {
                <?php
                $months = [];
                $completed_data = [];
                $pending_data = [];
                
                foreach($monthly_stats as $stat) {
                    $months[] = $stat['month'];
                    $completed_data[] = $stat['completed'];
                    $pending_data[] = $stat['pending'];
                }
                
                if(empty($months)) {
                    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
                    $completed_data = [3, 5, 4, 7, 6, 8];
                    $pending_data = [2, 3, 2, 4, 3, 5];
                }
                ?>
                
                new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode($months); ?>,
                        datasets: [
                            {
                                label: 'Completed Bookings',
                                data: <?php echo json_encode($completed_data); ?>,
                                backgroundColor: '#4158D0',
                                borderRadius: 8,
                                barPercentage: 0.6
                            },
                            {
                                label: 'Pending Bookings',
                                data: <?php echo json_encode($pending_data); ?>,
                                backgroundColor: '#C850C0',
                                borderRadius: 8,
                                barPercentage: 0.6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: getComputedStyle(document.documentElement).getPropertyValue('--text-secondary').trim(),
                                    font: { size: 12 }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0,0,0,0.8)'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0,0,0,0.05)'
                                },
                                ticks: {
                                    stepSize: 1
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }
        });

        // Auto-hide message
        setTimeout(() => {
            const msg = document.querySelector('.message');
            if(msg) {
                msg.style.transition = 'opacity 0.5s';
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            }
        }, 5000);
    </script>
</body>
</html>