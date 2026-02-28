<?php
session_start();

if(!isset($_SESSION['user_id']) || ($_SESSION['user_role'] != 'mechanic' && $_SESSION['user_role'] != 'admin')) {
    header("Location: simple_login.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Mechanic';

// Get mechanic profile
$profile = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$profile->execute([$user_id]);
$mechanic = $profile->fetch();

// Update profile
if(isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    
    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
    $stmt->execute([$name, $email, $phone, $user_id]);
    
    $_SESSION['user_name'] = $name;
    $success = "Profile updated successfully!";
}

// Accept job from available pool
if(isset($_POST['accept_job'])) {
    $booking_id = $_POST['booking_id'];
    
    $stmt = $pdo->prepare("UPDATE bookings SET mechanic_id = ?, status = 'in_progress', updated_at = NOW() WHERE id = ? AND (mechanic_id IS NULL OR mechanic_id = 0)");
    $stmt->execute([$user_id, $booking_id]);
    
    if($stmt->rowCount() > 0) {
        $success = "Job #$booking_id accepted successfully!";
    } else {
        $error = "Job already taken by another mechanic";
    }
}

// Update job status
if(isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];
    
    $stmt = $pdo->prepare("UPDATE bookings SET status = ?, notes = ?, updated_at = NOW() WHERE id = ? AND mechanic_id = ?");
    $stmt->execute([$status, $notes, $booking_id, $user_id]);
    $success = "Job status updated successfully!";
}

// Get ALL pending jobs that need a mechanic (mechanic_id is NULL or 0)
$available_jobs = $pdo->prepare("
    SELECT b.*, 
           u.name as customer, 
           u.phone, 
           u.email as customer_email,
           v.brand, 
           v.model, 
           v.license_plate,
           v.color,
           s.service_name,
           s.price,
           s.duration,
           s.category
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN services s ON b.service_id = s.id
    WHERE b.status = 'pending' 
      AND (b.mechanic_id IS NULL OR b.mechanic_id = 0)
    ORDER BY b.created_at ASC
");
$available_jobs->execute();
$available_jobs = $available_jobs->fetchAll();

// Get jobs assigned to this mechanic
$assigned_jobs = $pdo->prepare("
    SELECT b.*, 
           u.name as customer, 
           u.phone, 
           u.email as customer_email,
           v.brand, 
           v.model, 
           v.license_plate,
           v.color,
           s.service_name,
           s.price,
           s.duration,
           s.category
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN services s ON b.service_id = s.id
    WHERE b.mechanic_id = ? 
      AND b.status IN ('pending', 'in_progress')
    ORDER BY 
        CASE b.status
            WHEN 'in_progress' THEN 1
            WHEN 'pending' THEN 2
        END,
        b.created_at DESC
");
$assigned_jobs->execute([$user_id]);
$assigned_jobs = $assigned_jobs->fetchAll();

// Get completed jobs
$completed_jobs = $pdo->prepare("
    SELECT b.*, u.name as customer, v.brand, v.model, s.service_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN services s ON b.service_id = s.id
    WHERE b.status = 'completed' AND b.mechanic_id = ?
    ORDER BY b.updated_at DESC LIMIT 10
");
$completed_jobs->execute([$user_id]);
$completed_jobs = $completed_jobs->fetchAll();

// Get counts
$pending_count = 0;
$progress_count = 0;
$available_count = count($available_jobs);

$count_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM bookings WHERE mechanic_id = ? GROUP BY status");
$count_stmt->execute([$user_id]);
while($row = $count_stmt->fetch()) {
    if($row['status'] == 'pending') $pending_count = $row['count'];
    if($row['status'] == 'in_progress') $progress_count = $row['count'];
}

$message = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechanic Dashboard - CASMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 25px;
        }

        .dashboard {
            max-width: 1600px;
            margin: 0 auto;
        }

        /* Header Styles */
        .header {
            background: white;
            border-radius: 24px;
            padding: 25px 35px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            animation: slideDown 0.5s ease;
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

        .header-left h1 {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-left h1 i {
            color: #667eea;
            font-size: 32px;
        }

        .header-left .date-badge {
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #666;
            font-size: 14px;
        }

        .header-left .date-badge i {
            color: #667eea;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .user-profile:hover {
            border-color: #667eea;
            background: white;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 700;
            color: #333;
            font-size: 15px;
        }

        .user-role {
            color: #667eea;
            font-size: 12px;
            font-weight: 600;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(220,53,69,0.3);
        }

        /* Messages */
        .message {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 16px 25px;
            border-radius: 16px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
            box-shadow: 0 10px 20px rgba(40,167,69,0.2);
        }

        .error-message {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 16px 25px;
            border-radius: 16px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s;
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .stat-info h3 {
            color: #666;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            color: #333;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 28px;
            color: white;
        }

        /* Section Titles */
        .section-title {
            margin: 30px 0 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title h2 {
            font-size: 24px;
            font-weight: 700;
            color: white;
        }

        .section-title .badge {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
        }

        /* Available Jobs Section */
        .available-jobs {
            background: white;
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .available-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .available-header h3 {
            color: #28a745;
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .available-header h3 i {
            font-size: 24px;
        }

        .refresh-btn {
            background: #f8f9fa;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            color: #666;
            cursor: pointer;
            transition: all 0.3s;
        }

        .refresh-btn:hover {
            background: #e9ecef;
            color: #333;
        }

        /* Job Cards Grid */
        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 25px;
        }

        .job-card {
            background: #f8f9fa;
            border-radius: 20px;
            padding: 25px;
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .job-card.available {
            border-left: 4px solid #28a745;
        }

        .job-card.assigned {
            border-left: 4px solid #667eea;
        }

        .job-card.priority {
            border-left: 4px solid #ffc107;
        }

        .job-card:hover {
            border-color: #667eea;
            background: white;
            transform: translateY(-5px);
            box-shadow: 0 20px 30px rgba(102,126,234,0.1);
        }

        .job-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .job-id {
            font-size: 18px;
            font-weight: 700;
            color: #333;
        }

        .job-id i {
            color: #667eea;
            margin-right: 8px;
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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

        .job-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #555;
            font-size: 14px;
        }

        .detail-item i {
            width: 20px;
            color: #667eea;
        }

        .detail-item strong {
            color: #333;
            font-weight: 600;
        }

        .job-price {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 8px 16px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 16px;
            display: inline-block;
            margin-bottom: 15px;
        }

        .job-notes {
            background: white;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
            border-left: 3px solid #667eea;
        }

        .job-notes i {
            color: #667eea;
            margin-right: 8px;
        }

        .accept-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .accept-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40,167,69,0.3);
        }

        .job-form {
            display: grid;
            grid-template-columns: 1fr 2fr 1fr;
            gap: 10px;
            margin-top: 15px;
        }

        .job-form select,
        .job-form textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .job-form select:focus,
        .job-form textarea:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .job-form button {
            padding: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .job-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }

        /* History Table */
        .history-table {
            background: white;
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: #555;
            font-size: 14px;
            white-space: nowrap;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f0f0f0;
            color: #444;
            font-size: 14px;
        }

        tr:hover {
            background: #f8f9fa;
        }

        /* Profile Form */
        .profile-form {
            background: white;
            border-radius: 24px;
            padding: 40px;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        .form-group label i {
            color: #667eea;
            margin-right: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 14px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 4px rgba(102,126,234,0.1);
        }

        .profile-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .profile-info p {
            margin-bottom: 10px;
            color: #555;
        }

        .profile-info i {
            color: #667eea;
            width: 25px;
        }

        .btn-primary {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102,126,234,0.3);
        }

        .btn-primary i {
            margin-right: 8px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px;
            color: #999;
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .empty-state p {
            font-size: 16px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 12px;
            margin: 30px 0 20px;
            background: white;
            padding: 12px;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 12px 25px;
            border: none;
            background: #f8f9fa;
            color: #666;
            font-weight: 600;
            font-size: 15px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .tab-btn:hover {
            background: #e9ecef;
            color: #333;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .jobs-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .user-menu {
                width: 100%;
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .tabs {
                flex-direction: column;
            }

            .tab-btn {
                width: 100%;
                justify-content: center;
            }

            .job-details {
                grid-template-columns: 1fr;
            }

            .job-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1>
                    <i class="fas fa-wrench"></i>
                    Mechanic Dashboard
                </h1>
                <div class="date-badge">
                    <span><i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?></span>
                    <span><i class="fas fa-clock"></i> <span id="liveTime"><?php echo date('h:i:s A'); ?></span></span>
                </div>
            </div>
            
            <div class="user-menu">
                <div class="user-profile" onclick="toggleDropdown()">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($mechanic['name'] ?? $user_name, 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($mechanic['name'] ?? $user_name); ?></div>
                        <div class="user-role">Mechanic</div>
                    </div>
                    <i class="fas fa-chevron-down" style="color: #999;"></i>
                </div>
                
                <a href="simple_logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if(isset($success)): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Available Jobs</h3>
                    <div class="stat-number"><?php echo $available_count; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-bell"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>My Pending</h3>
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>In Progress</h3>
                    <div class="stat-number"><?php echo $progress_count; ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-spinner"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Completed</h3>
                    <div class="stat-number"><?php echo count($completed_jobs); ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>

        <!-- Available Jobs Section (Jobs allocated by finance) -->
        <?php if(!empty($available_jobs)): ?>
        <div class="available-jobs">
            <div class="available-header">
                <h3>
                    <i class="fas fa-bell"></i>
                    New Jobs Available (Allocated by Finance)
                </h3>
                <button class="refresh-btn" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            
            <div class="jobs-grid">
                <?php foreach($available_jobs as $job): ?>
                    <div class="job-card available">
                        <div class="job-header">
                            <span class="job-id">
                                <i class="fas fa-hashtag"></i> Job #<?php echo $job['id']; ?>
                            </span>
                            <span class="status-badge status-pending">
                                <i class="fas fa-clock"></i> Available
                            </span>
                        </div>
                        
                        <div class="job-details">
                            <div class="detail-item">
                                <i class="fas fa-user"></i>
                                <span><strong>Customer:</strong> <?php echo htmlspecialchars($job['customer']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-phone"></i>
                                <span><strong>Phone:</strong> <?php echo htmlspecialchars($job['phone']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-car"></i>
                                <span><strong>Vehicle:</strong> <?php echo htmlspecialchars($job['brand'] . ' ' . $job['model']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-palette"></i>
                                <span><strong>Color:</strong> <?php echo htmlspecialchars($job['color'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-qrcode"></i>
                                <span><strong>Plate:</strong> <?php echo htmlspecialchars($job['license_plate']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-tag"></i>
                                <span><strong>Service:</strong> <?php echo htmlspecialchars($job['service_name'] ?? $job['service_type']); ?></span>
                            </div>
                            <?php if(!empty($job['price'])): ?>
                            <div class="detail-item">
                                <i class="fas fa-money-bill"></i>
                                <span><strong>Price:</strong> Ksh <?php echo number_format($job['price']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if(!empty($job['duration'])): ?>
                            <div class="detail-item">
                                <i class="fas fa-clock"></i>
                                <span><strong>Duration:</strong> <?php echo $job['duration']; ?> mins</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if(!empty($job['notes'])): ?>
                            <div class="job-notes">
                                <i class="fas fa-sticky-note"></i>
                                <strong>Notes:</strong> <?php echo htmlspecialchars($job['notes']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="booking_id" value="<?php echo $job['id']; ?>">
                            <button type="submit" name="accept_job" class="accept-btn">
                                <i class="fas fa-hand-paper"></i> Accept Job
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('myjobs')">
                <i class="fas fa-tasks"></i> My Jobs (<?php echo count($assigned_jobs); ?>)
            </button>
            <button class="tab-btn" onclick="showTab('history')">
                <i class="fas fa-history"></i> History
            </button>
            <button class="tab-btn" onclick="showTab('profile')">
                <i class="fas fa-user-cog"></i> Profile
            </button>
        </div>

        <!-- My Jobs Tab -->
        <div id="myjobs" class="tab-content active">
            <?php if(empty($assigned_jobs)): ?>
                <div class="empty-state" style="background: white; border-radius: 24px; padding: 60px;">
                    <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    <p>No active jobs. Check available jobs above!</p>
                </div>
            <?php else: ?>
                <div class="jobs-grid">
                    <?php foreach($assigned_jobs as $job): ?>
                        <div class="job-card assigned <?php echo $job['status'] == 'in_progress' ? 'priority' : ''; ?>">
                            <div class="job-header">
                                <span class="job-id">
                                    <i class="fas fa-hashtag"></i> Job #<?php echo $job['id']; ?>
                                </span>
                                <span class="status-badge status-<?php echo $job['status']; ?>">
                                    <i class="fas fa-<?php echo $job['status'] == 'pending' ? 'clock' : 'spinner'; ?>"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?>
                                </span>
                            </div>
                            
                            <div class="job-details">
                                <div class="detail-item">
                                    <i class="fas fa-user"></i>
                                    <span><strong>Customer:</strong> <?php echo htmlspecialchars($job['customer']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-phone"></i>
                                    <span><strong>Phone:</strong> <?php echo htmlspecialchars($job['phone']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-car"></i>
                                    <span><strong>Vehicle:</strong> <?php echo htmlspecialchars($job['brand'] . ' ' . $job['model']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-qrcode"></i>
                                    <span><strong>Plate:</strong> <?php echo htmlspecialchars($job['license_plate']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-tag"></i>
                                    <span><strong>Service:</strong> <?php echo htmlspecialchars($job['service_name'] ?? $job['service_type']); ?></span>
                                </div>
                                <?php if(!empty($job['price'])): ?>
                                <div class="detail-item">
                                    <i class="fas fa-money-bill"></i>
                                    <span><strong>Price:</strong> Ksh <?php echo number_format($job['price']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if(!empty($job['notes'])): ?>
                                <div class="job-notes">
                                    <i class="fas fa-sticky-note"></i>
                                    <strong>Notes:</strong> <?php echo htmlspecialchars($job['notes']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" class="job-form">
                                <input type="hidden" name="booking_id" value="<?php echo $job['id']; ?>">
                                <select name="status" required>
                                    <option value="pending" <?php echo $job['status']=='pending'?'selected':''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $job['status']=='in_progress'?'selected':''; ?>>In Progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                                <textarea name="notes" placeholder="Add work notes..."><?php echo htmlspecialchars($job['notes'] ?? ''); ?></textarea>
                                <button type="submit" name="update_status">
                                    <i class="fas fa-sync-alt"></i> Update
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- History Tab -->
        <div id="history" class="tab-content">
            <div class="history-table">
                <div style="margin-bottom: 20px;">
                    <h3 style="color: white;">Completed Jobs</h3>
                </div>
                
                <?php if(empty($completed_jobs)): ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <p>No completed jobs yet</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Job ID</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Service</th>
                                <th>Completed Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($completed_jobs as $job): ?>
                            <tr>
                                <td><strong>#<?php echo $job['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($job['customer']); ?></td>
                                <td><?php echo htmlspecialchars($job['brand'] . ' ' . $job['model']); ?></td>
                                <td><?php echo htmlspecialchars($job['service_name'] ?? $job['service_type']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($job['updated_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profile Tab -->
        <div id="profile" class="tab-content">
            <div class="profile-form">
                <div class="profile-info">
                    <p><i class="fas fa-id-card"></i> <strong>Member since:</strong> <?php echo date('F j, Y', strtotime($mechanic['created_at'] ?? 'now')); ?></p>
                    <p><i class="fas fa-briefcase"></i> <strong>Role:</strong> <?php echo ucfirst($mechanic['role'] ?? 'Mechanic'); ?></p>
                    <p><i class="fas fa-tasks"></i> <strong>Jobs completed:</strong> <?php echo count($completed_jobs); ?></p>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($mechanic['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($mechanic['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($mechanic['phone'] ?? ''); ?>" required>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Live Time Update
        function updateTime() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: true 
            });
            const timeElement = document.getElementById('liveTime');
            if(timeElement) timeElement.textContent = timeStr;
        }
        updateTime();
        setInterval(updateTime, 1000);

        // Tab switching
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        // Auto-refresh available jobs every 30 seconds
        setTimeout(() => {
            location.reload();
        }, 30000);

        // Auto-hide messages
        setTimeout(() => {
            document.querySelector('.message')?.remove();
            document.querySelector('.error-message')?.remove();
        }, 5000);
    </script>
</body>
</html>