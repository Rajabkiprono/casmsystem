<?php
session_start();

if(!isset($_SESSION['user_id'])) {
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

// Get user's vehicles
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll();

// Get active services
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name")->fetchAll();

// Handle booking
if(isset($_POST['book_service'])) {
    $vehicle_id = $_POST['vehicle_id'];
    $service_id = $_POST['service_id'];
    $appointment_datetime = $_POST['appointment_datetime'];
    $notes = $_POST['notes'] ?? '';
    
    // Split datetime into date and time
    $datetime = new DateTime($appointment_datetime);
    $appointment_date = $datetime->format('Y-m-d');
    $appointment_time = $datetime->format('H:i:s');
    
    // Generate booking number
    $booking_number = 'BK-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // Get service price for estimated cost
    $stmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    $estimated_cost = $service['price'];
    
    // Insert booking with correct column names from your table
    $stmt = $pdo->prepare("INSERT INTO bookings (
        booking_number, 
        user_id, 
        vehicle_id, 
        service_id, 
        appointment_date, 
        appointment_time, 
        notes, 
        status, 
        estimated_cost,
        created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())");
    
    $stmt->execute([
        $booking_number,
        $user_id, 
        $vehicle_id, 
        $service_id, 
        $appointment_date, 
        $appointment_time, 
        $notes, 
        $estimated_cost
    ]);
    
    $_SESSION['success'] = "Service booked successfully! Your booking number is " . $booking_number;
    header("Location: user_dashboard.php?msg=Booking created successfully");
    exit();
}

// Redirect if no vehicles
if(empty($vehicles)) {
    header("Location: add_vehicle.php?msg=Please add a vehicle first");
    exit();
}

$message = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Book Service - CASMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #333;
            font-size: 24px;
        }

        .header h1 i {
            color: #667eea;
            margin-right: 10px;
        }

        .back-btn {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
        }

        .back-btn i {
            margin-right: 5px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group label i {
            color: #667eea;
            margin-right: 8px;
        }

        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .service-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: none;
        }

        .service-info.active {
            display: block;
        }

        .service-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
        }

        .service-price {
            font-size: 18px;
            font-weight: 700;
            color: #28a745;
        }

        .service-duration {
            color: #666;
            font-size: 14px;
        }

        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .btn i {
            margin-right: 8px;
        }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-text {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-calendar-plus"></i> Book a Service</h1>
            <a href="user_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <?php if($message): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" id="bookingForm">
                <div class="form-group">
                    <label><i class="fas fa-car"></i> Select Vehicle</label>
                    <select name="vehicle_id" required>
                        <option value="">-- Choose your vehicle --</option>
                        <?php foreach($vehicles as $vehicle): ?>
                        <option value="<?php echo $vehicle['id']; ?>">
                            <?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'] . ' - ' . $vehicle['license_plate']); ?>
                            <?php if($vehicle['color']): ?> (<?php echo $vehicle['color']; ?>)<?php endif; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tools"></i> Select Service</label>
                    <select name="service_id" id="serviceSelect" required onchange="showServiceInfo()">
                        <option value="">-- Choose a service --</option>
                        <?php foreach($services as $service): ?>
                        <option value="<?php echo $service['id']; ?>" 
                                data-price="<?php echo $service['price']; ?>"
                                data-duration="<?php echo $service['duration']; ?>">
                            <?php echo htmlspecialchars($service['service_name']); ?> - Ksh <?php echo number_format($service['price']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="serviceInfo" class="service-info">
                    <h4 style="margin-bottom: 10px;">Service Details</h4>
                    <div class="service-detail">
                        <span class="service-price" id="selectedPrice">Ksh 0</span>
                        <span class="service-duration" id="selectedDuration"><i class="fas fa-clock"></i> 0 mins</span>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Appointment Date & Time</label>
                    <input type="datetime-local" name="appointment_datetime" id="appointment_datetime" required 
                           min="<?php echo date('Y-m-d\TH:i', strtotime('+1 day')); ?>">
                    <div class="info-text">Select your preferred appointment date and time</div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Additional Notes (Optional)</label>
                    <textarea name="notes" rows="4" placeholder="Describe any specific issues or special requests..."></textarea>
                </div>

                <button type="submit" name="book_service" class="btn">
                    <i class="fas fa-calendar-check"></i> Confirm Booking
                </button>
            </form>
        </div>
    </div>

    <script>
        function showServiceInfo() {
            const select = document.getElementById('serviceSelect');
            const option = select.options[select.selectedIndex];
            const serviceInfo = document.getElementById('serviceInfo');
            
            if(option.value) {
                const price = option.dataset.price;
                const duration = option.dataset.duration;
                
                document.getElementById('selectedPrice').textContent = 'Ksh ' + Number(price).toLocaleString();
                document.getElementById('selectedDuration').innerHTML = '<i class="fas fa-clock"></i> ' + duration + ' mins';
                serviceInfo.classList.add('active');
            } else {
                serviceInfo.classList.remove('active');
            }
        }

        // Set minimum date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const year = tomorrow.getFullYear();
        const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
        const day = String(tomorrow.getDate()).padStart(2, '0');
        document.getElementById('appointment_datetime').min = `${year}-${month}-${day}T00:00`;

        // Auto-hide message
        setTimeout(() => {
            const msg = document.querySelector('.message');
            if(msg) msg.remove();
        }, 5000);
    </script>
</body>
</html>