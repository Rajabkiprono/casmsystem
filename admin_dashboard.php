<?php
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: simple_login.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=casms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$message = '';
$error = '';

// Handle Add User
if(isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $password, $role]);
        $message = "User added successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Add Vehicle
if(isset($_POST['add_vehicle'])) {
    $user_id = $_POST['user_id'];
    $brand = $_POST['brand'];
    $model = $_POST['model'];
    $year = $_POST['year'];
    $license_plate = $_POST['license_plate'];
    $color = $_POST['color'];
    $fuel_type = $_POST['fuel_type'];
    $transmission = $_POST['transmission'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO vehicles (user_id, brand, model, year, license_plate, color, fuel_type, transmission, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$user_id, $brand, $model, $year, $license_plate, $color, $fuel_type, $transmission]);
        $message = "Vehicle added successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle Add Booking
if(isset($_POST['add_booking'])) {
    $user_id = $_POST['user_id'];
    $vehicle_id = $_POST['vehicle_id'];
    $service_type = $_POST['service_type'];
    $booking_date = $_POST['booking_date'];
    $notes = $_POST['notes'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, vehicle_id, service_type, booking_date, notes, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$user_id, $vehicle_id, $service_type, $booking_date, $notes]);
        $message = "Booking added successfully!";
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get all users for dropdowns
$users = $pdo->query("SELECT * FROM users ORDER BY name")->fetchAll();

// Get all vehicles for dropdown
$vehicles = $pdo->query("SELECT v.*, u.name as owner_name FROM vehicles v LEFT JOIN users u ON v.user_id = u.id ORDER BY v.id DESC")->fetchAll();

// Get all bookings
$bookings = $pdo->query("
    SELECT b.*, u.name as user_name, v.brand, v.model, v.license_plate 
    FROM bookings b 
    LEFT JOIN users u ON b.user_id = u.id 
    LEFT JOIN vehicles v ON b.vehicle_id = v.id 
    ORDER BY b.id DESC
")->fetchAll();

// Get stats
$total_users = count($users);
$total_vehicles = count($vehicles);
$total_bookings = count($bookings);

// Get user counts by role for pie chart
$admin_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$mechanic_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mechanic'")->fetchColumn();
$finance_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'finance'")->fetchColumn();
$user_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

// Get monthly vehicle and booking data for bar chart (last 6 months)
$monthly_data = $pdo->query("
    SELECT 
        DATE_FORMAT(date_table.month_date, '%b') as month,
        COALESCE(vehicles.count, 0) as vehicle_count,
        COALESCE(bookings.count, 0) as booking_count
    FROM (
        SELECT DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 MONTH), '%Y-%m-01') as month_date UNION
        SELECT DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 4 MONTH), '%Y-%m-01') UNION
        SELECT DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 3 MONTH), '%Y-%m-01') UNION
        SELECT DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 2 MONTH), '%Y-%m-01') UNION
        SELECT DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m-01') UNION
        SELECT DATE_FORMAT(NOW(), '%Y-%m-01')
    ) date_table
    LEFT JOIN (
        SELECT DATE_FORMAT(created_at, '%Y-%m-01') as month, COUNT(*) as count 
        FROM vehicles WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
    ) vehicles ON date_table.month_date = vehicles.month
    LEFT JOIN (
        SELECT DATE_FORMAT(created_at, '%Y-%m-01') as month, COUNT(*) as count 
        FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
    ) bookings ON date_table.month_date = bookings.month
    ORDER BY date_table.month_date
")->fetchAll();

$months = [];
$vehicle_counts = [];
$booking_counts = [];

foreach($monthly_data as $data) {
    $months[] = $data['month'];
    $vehicle_counts[] = $data['vehicle_count'];
    $booking_counts[] = $data['booking_count'];
}

// Get admin name for welcome message
$admin_name = $_SESSION['user_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CASMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px;
            min-height: 100vh;
        }
        
        /* Light Theme (Default) */
        body.light-theme {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecf2 100%);
            color: #1e293b;
        }
        
        body.light-theme .card,
        body.light-theme .header,
        body.light-theme .add-section,
        body.light-theme .chart-card,
        body.light-theme .tab-content,
        body.light-theme .tabs,
        body.light-theme .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        body.light-theme table {
            background: white;
        }
        
        body.light-theme th {
            background: #f8fafc;
            color: #1e293b;
        }
        
        body.light-theme td {
            color: #334155;
            border-bottom: 1px solid #e2e8f0;
        }
        
        /* Dark Theme */
        body.dark-theme {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f1f5f9;
        }
        
        body.dark-theme .card,
        body.dark-theme .header,
        body.dark-theme .add-section,
        body.dark-theme .chart-card,
        body.dark-theme .tab-content,
        body.dark-theme .tabs,
        body.dark-theme .stat-card {
            background: rgba(30, 41, 59, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        
        body.dark-theme table {
            background: #1e293b;
        }
        
        body.dark-theme th {
            background: #334155;
            color: #f1f5f9;
        }
        
        body.dark-theme td {
            color: #cbd5e1;
            border-bottom: 1px solid #334155;
        }
        
        body.dark-theme .form-group input,
        body.dark-theme .form-group select,
        body.dark-theme .form-group textarea {
            background: #334155;
            border-color: #475569;
            color: #f1f5f9;
        }
        
        body.dark-theme .form-group label {
            color: #cbd5e1;
        }
        
        .container {
            max-width: 1600px;
            margin: 0 auto;
        }
        
        /* Header with theme toggle and welcome message */
        .header {
            padding: 20px 30px;
            border-radius: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .welcome-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .welcome-message {
            display: flex;
            flex-direction: column;
        }
        
        .welcome-message h2 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .welcome-message p {
            opacity: 0.8;
            font-size: 14px;
        }
        
        .realtime-clock {
            background: rgba(24, 119, 242, 0.1);
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .realtime-clock i {
            color: #1877f2;
            font-size: 18px;
        }
        
        .theme-toggle {
            display: flex;
            gap: 10px;
            background: rgba(0, 0, 0, 0.1);
            padding: 5px;
            border-radius: 50px;
        }
        
        .theme-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: all 0.3s ease;
        }
        
        .theme-btn.light {
            background: #fbbf24;
            color: #1e293b;
        }
        
        .theme-btn.dark {
            background: #1e293b;
            color: #fbbf24;
        }
        
        .theme-btn.active {
            transform: scale(1.1);
            box-shadow: 0 0 15px currentColor;
        }
        
        .logout {
            background: #dc3545;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        /* Stats Cards */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            padding: 25px;
            border-radius: 20px;
            text-align: center;
        }
        
        .stat-card i {
            font-size: 40px;
            color: #1877f2;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.8;
        }
        
        /* Charts Section - Now BEFORE Quick Add */
        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .chart-card {
            padding: 25px;
            border-radius: 20px;
        }
        
        .chart-card h3 {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
        }
        
        .chart-card h3 i {
            color: #1877f2;
        }
        
        .chart-container {
            position: relative;
            height: 280px;
            width: 100%;
        }
        
        .chart-legend {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }
        
        .legend-color {
            width: 14px;
            height: 14px;
            border-radius: 4px;
        }
        
        /* Quick Add Section */
        .add-section {
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
        }
        
        .add-section h2 {
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
        }
        
        .add-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }
        
        .add-card {
            background: rgba(24, 119, 242, 0.05);
            padding: 25px;
            border-radius: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border-radius: 12px;
            border: 1px solid transparent;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1877f2;
        }
        
        .btn-block {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            color: white;
            background: #1877f2;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .btn-block:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(24, 119, 242, 0.3);
        }
        
        .btn-green {
            background: #28a745;
        }
        
        .btn-orange {
            background: #fd7e14;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 50px;
        }
        
        .tab-btn {
            padding: 12px 30px;
            border: none;
            background: transparent;
            color: inherit;
            cursor: pointer;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .tab-btn i {
            margin-right: 8px;
        }
        
        .tab-btn.active {
            background: #1877f2;
            color: white;
        }
        
        .tab-content {
            padding: 25px;
            border-radius: 20px;
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Professional Tables */
        .table-container {
            overflow-x: auto;
            border-radius: 15px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 16px;
        }
        
        .role-badge {
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }
        
        .role-admin { background: #dc3545; color: white; }
        .role-user { background: #1877f2; color: white; }
        .role-mechanic { background: #fd7e14; color: white; }
        .role-finance { background: #20c997; color: white; }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }
        
        .status-pending { background: #ffc107; color: #1e293b; }
        .status-completed { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        
        /* Messages */
        .message, .error {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        
        .message {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .charts-section,
            .add-grid-3 {
                grid-template-columns: 1fr;
            }
            
            .stats {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .welcome-section {
                flex-direction: column;
            }
        }
    </style>
</head>
<body class="light-theme">
    <div class="container">
        <!-- Header with Welcome, Real-time Clock, and Theme Toggle -->
        <div class="header card">
            <div class="welcome-section">
                <i class="fas fa-user-circle" style="font-size: 50px; color: #1877f2;"></i>
                <div class="welcome-message">
                    <h2>Welcome back, <?php echo htmlspecialchars($admin_name); ?>! 👋</h2>
                    <p>Here's what's happening with your CASMS platform today</p>
                </div>
            </div>
            
            <div style="display: flex; align-items: center; gap: 20px;">
                <div class="realtime-clock" id="realtimeClock">
                    <i class="far fa-clock"></i>
                    <span id="clockTime">Loading...</span>
                </div>
                
                <div class="theme-toggle">
                    <button class="theme-btn light active" onclick="setTheme('light')">
                        <i class="fas fa-sun"></i>
                    </button>
                    <button class="theme-btn dark" onclick="setTheme('dark')">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
                
                <a href="simple_logout.php" class="logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats">
            <div class="stat-card card">
                <i class="fas fa-users"></i>
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card card">
                <i class="fas fa-car"></i>
                <div class="stat-number"><?php echo $total_vehicles; ?></div>
                <div class="stat-label">Total Vehicles</div>
            </div>
            <div class="stat-card card">
                <i class="fas fa-calendar-check"></i>
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
        </div>

        <!-- Messages -->
        <?php if($message): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- CHARTS SECTION - Now BEFORE Quick Add -->
        <div class="charts-section">
            <!-- Pie Chart - User Roles -->
            <div class="chart-card card">
                <h3>
                    <i class="fas fa-chart-pie"></i>
                    User Role Distribution
                </h3>
                <div class="chart-container">
                    <canvas id="rolePieChart"></canvas>
                </div>
                <div class="chart-legend">
                    <div class="legend-item">
                        <div class="legend-color" style="background: #dc3545;"></div>
                        <span>Admin (<?php echo $admin_count; ?>)</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #fd7e14;"></div>
                        <span>Mechanic (<?php echo $mechanic_count; ?>)</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #20c997;"></div>
                        <span>Finance (<?php echo $finance_count; ?>)</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #1877f2;"></div>
                        <span>User (<?php echo $user_count; ?>)</span>
                    </div>
                </div>
            </div>

            <!-- Bar Graph - Vehicles vs Bookings -->
            <div class="chart-card card">
                <h3>
                    <i class="fas fa-chart-bar"></i>
                    Vehicles vs Bookings (6 Months)
                </h3>
                <div class="chart-container">
                    <canvas id="vehiclesBookingsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- QUICK ADD SECTION -->
        <div class="add-section card">
            <h2><i class="fas fa-plus-circle" style="color: #1877f2;"></i> Quick Add</h2>
            
            <div class="add-grid-3">
                <!-- Add User Form -->
                <div class="add-card">
                    <h3 style="margin-bottom: 20px; color: #1877f2;">
                        <i class="fas fa-user-plus"></i> Add New User
                    </h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required placeholder="John Doe">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required placeholder="john@example.com">
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" required placeholder="0712345678">
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" required placeholder="******">
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" required>
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                                <option value="mechanic">Mechanic</option>
                                <option value="finance">Finance</option>
                            </select>
                        </div>
                        <button type="submit" name="add_user" class="btn-block">
                            <i class="fas fa-save"></i> Add User
                        </button>
                    </form>
                </div>

                <!-- Add Vehicle Form -->
                <div class="add-card">
                    <h3 style="margin-bottom: 20px; color: #28a745;">
                        <i class="fas fa-car"></i> Add New Vehicle
                    </h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Select Owner</label>
                            <select name="user_id" required>
                                <option value="">-- Select User --</option>
                                <?php foreach($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name'] . ' - ' . $user['email']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Brand</label>
                            <input type="text" name="brand" required placeholder="Toyota">
                        </div>
                        <div class="form-group">
                            <label>Model</label>
                            <input type="text" name="model" required placeholder="Corolla">
                        </div>
                        <div class="form-group">
                            <label>Year</label>
                            <input type="number" name="year" required placeholder="2020">
                        </div>
                        <div class="form-group">
                            <label>License Plate</label>
                            <input type="text" name="license_plate" required placeholder="Kxx 123A">
                        </div>
                        <div class="form-group">
                            <label>Color</label>
                            <input type="text" name="color" placeholder="Red">
                        </div>
                        <div class="form-group">
                            <label>Fuel Type</label>
                            <select name="fuel_type">
                                <option value="Petrol">Petrol</option>
                                <option value="Diesel">Diesel</option>
                                <option value="Electric">Electric</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Transmission</label>
                            <select name="transmission">
                                <option value="Manual">Manual</option>
                                <option value="Automatic">Automatic</option>
                                <option value="CVT">CVT</option>
                            </select>
                        </div>
                        <button type="submit" name="add_vehicle" class="btn-block btn-green">
                            <i class="fas fa-save"></i> Add Vehicle
                        </button>
                    </form>
                </div>

                <!-- Add Booking Form -->
                <div class="add-card">
                    <h3 style="margin-bottom: 20px; color: #fd7e14;">
                        <i class="fas fa-calendar-plus"></i> Book Service
                    </h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Select User</label>
                            <select name="user_id" id="user_select" required onchange="loadUserVehicles(this.value)">
                                <option value="">-- Select User --</option>
                                <?php foreach($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name'] . ' - ' . $user['email']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Select Vehicle</label>
                            <select name="vehicle_id" id="vehicle_select" required>
                                <option value="">-- Select User First --</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Service Type</label>
                            <input type="text" name="service_type" required placeholder="Oil Change, Brake Repair...">
                        </div>
                        <div class="form-group">
                            <label>Booking Date</label>
                            <input type="datetime-local" name="booking_date" required>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" rows="3" placeholder="Any special requests..."></textarea>
                        </div>
                        <button type="submit" name="add_booking" class="btn-block btn-orange">
                            <i class="fas fa-save"></i> Create Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabs for Viewing Data -->
        <div class="tabs card">
            <button class="tab-btn active" onclick="showTab('users_tab')">
                <i class="fas fa-users"></i> Users
            </button>
            <button class="tab-btn" onclick="showTab('vehicles_tab')">
                <i class="fas fa-car"></i> Vehicles
            </button>
            <button class="tab-btn" onclick="showTab('bookings_tab')">
                <i class="fas fa-calendar"></i> Bookings
            </button>
        </div>

        <!-- Users Tab -->
        <div id="users_tab" class="tab-content active card">
            <h3 style="margin-bottom: 20px;">User Management</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td>#<?php echo str_pad($user['id'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-user-circle" style="color: #1877f2; font-size: 20px;"></i>
                                    <?php echo htmlspecialchars($user['name']); ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <span style="color: #28a745;">
                                    <i class="fas fa-circle" style="font-size: 8px;"></i> Active
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Vehicles Tab -->
        <div id="vehicles_tab" class="tab-content card">
            <h3 style="margin-bottom: 20px;">Vehicle Fleet</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Owner</th>
                            <th>Vehicle</th>
                            <th>Year</th>
                            <th>License Plate</th>
                            <th>Color</th>
                            <th>Fuel</th>
                            <th>Transmission</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($vehicles as $vehicle): ?>
                        <tr>
                            <td>#<?php echo str_pad($vehicle['id'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-user" style="color: #1877f2; font-size: 14px;"></i>
                                    <?php echo htmlspecialchars($vehicle['owner_name'] ?? 'N/A'); ?>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-car" style="color: #28a745;"></i>
                                    <?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?>
                                </div>
                            </td>
                            <td><?php echo $vehicle['year']; ?></td>
                            <td><code><?php echo htmlspecialchars($vehicle['license_plate']); ?></code></td>
                            <td>
                                <span style="display: flex; align-items: center; gap: 5px;">
                                    <span style="width: 12px; height: 12px; border-radius: 3px; background: <?php echo strtolower($vehicle['color'] ?? '#999'); ?>; border: 1px solid #ccc;"></span>
                                    <?php echo htmlspecialchars($vehicle['color'] ?? 'N/A'); ?>
                                </span>
                            </td>
                            <td><?php echo $vehicle['fuel_type'] ?? 'N/A'; ?></td>
                            <td><?php echo $vehicle['transmission'] ?? 'N/A'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bookings Tab -->
        <div id="bookings_tab" class="tab-content card">
            <h3 style="margin-bottom: 20px;">Service Bookings</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Vehicle</th>
                            <th>Service</th>
                            <th>Booking Date</th>
                            <th>Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($bookings as $booking): ?>
                        <tr>
                            <td>#<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($booking['user_name'] ?? 'N/A'); ?></td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span><?php echo htmlspecialchars(($booking['brand'] ?? '') . ' ' . ($booking['model'] ?? '')); ?></span>
                                    <small style="opacity: 0.6;"><?php echo htmlspecialchars($booking['license_plate'] ?? ''); ?></small>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($booking['service_type'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($booking['booking_date'] ?? $booking['created_at'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $booking['status'] ?? 'pending'; ?>">
                                    <?php echo ucfirst($booking['status'] ?? 'pending'); ?>
                                </span>
                            </td>
                            <td>
                                <span title="<?php echo htmlspecialchars($booking['notes'] ?? ''); ?>">
                                    <?php echo htmlspecialchars(substr($booking['notes'] ?? '', 0, 20)) . '...'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Real-time clock
        function updateClock() {
            const now = new Date();
            const options = { 
                weekday: 'short', 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric',
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit',
                hour12: true 
            };
            document.getElementById('clockTime').textContent = now.toLocaleString('en-US', options);
        }
        updateClock();
        setInterval(updateClock, 1000);

        // Theme toggle
        function setTheme(theme) {
            const body = document.body;
            body.classList.remove('light-theme', 'dark-theme');
            body.classList.add(theme + '-theme');
            
            // Update active state of theme buttons
            document.querySelectorAll('.theme-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector('.theme-btn.' + theme).classList.add('active');
            
            // Save preference to localStorage
            localStorage.setItem('casms_theme', theme);
        }

        // Load saved theme
        const savedTheme = localStorage.getItem('casms_theme') || 'light';
        setTheme(savedTheme);

        // Tab switching
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        // Load vehicles for selected user
        function loadUserVehicles(userId) {
            if(!userId) return;
            
            document.getElementById('vehicle_select').innerHTML = '<option value="">Loading...</option>';
            
            <?php 
            $vehicles_by_user = [];
            foreach($vehicles as $v) {
                $vehicles_by_user[$v['user_id']][] = $v;
            }
            ?>
            
            var vehiclesByUser = <?php echo json_encode($vehicles_by_user); ?>;
            
            setTimeout(() => {
                if(vehiclesByUser[userId] && vehiclesByUser[userId].length > 0) {
                    var options = '<option value="">-- Select Vehicle --</option>';
                    vehiclesByUser[userId].forEach(function(vehicle) {
                        options += '<option value="' + vehicle.id + '">' + 
                                  vehicle.brand + ' ' + vehicle.model + ' - ' + 
                                  vehicle.license_plate + '</option>';
                    });
                    document.getElementById('vehicle_select').innerHTML = options;
                } else {
                    document.getElementById('vehicle_select').innerHTML = '<option value="">No vehicles for this user</option>';
                }
            }, 300);
        }

        // Auto-hide messages
        setTimeout(function() {
            document.querySelectorAll('.message, .error').forEach(el => {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 500);
            });
        }, 5000);

        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Pie Chart
            const pieCtx = document.getElementById('rolePieChart').getContext('2d');
            new Chart(pieCtx, {
                type: 'pie',
                data: {
                    labels: ['Admin', 'Mechanic', 'Finance', 'User'],
                    datasets: [{
                        data: [<?php echo $admin_count; ?>, <?php echo $mechanic_count; ?>, <?php echo $finance_count; ?>, <?php echo $user_count; ?>],
                        backgroundColor: ['#dc3545', '#fd7e14', '#20c997', '#1877f2'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    }
                }
            });

            // Bar Chart
            const barCtx = document.getElementById('vehiclesBookingsChart').getContext('2d');
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($months); ?>,
                    datasets: [
                        {
                            label: 'Vehicles Added',
                            data: <?php echo json_encode($vehicle_counts); ?>,
                            backgroundColor: '#28a745',
                            borderRadius: 6,
                            barPercentage: 0.6
                        },
                        {
                            label: 'Bookings Created',
                            data: <?php echo json_encode($booking_counts); ?>,
                            backgroundColor: '#fd7e14',
                            borderRadius: 6,
                            barPercentage: 0.6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 8,
                                font: { size: 11 }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)' },
                            ticks: { stepSize: 1 }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>