<?php
require_once 'config/database.php';

date_default_timezone_set('Africa/Nairobi');

$database = new Database();
$db = $database->getConnection();

$session = requireAuth($db);
$settings = getSettings($db);

$stmt = $db->prepare("SELECT 
    COUNT(CASE WHEN log_type = 'check_in' AND DATE(CONVERT_TZ(log_timestamp, '+00:00', '+03:00')) = CURDATE() THEN 1 END) as today_check_ins,
    COUNT(CASE WHEN log_type = 'check_out' AND DATE(CONVERT_TZ(log_timestamp, '+00:00', '+03:00')) = CURDATE() THEN 1 END) as today_check_outs,
    COUNT(DISTINCT CASE WHEN DATE(CONVERT_TZ(log_timestamp, '+00:00', '+03:00')) = CURDATE() THEN visitor_id END) as today_unique_visitors,
    (SELECT COUNT(*) FROM visitors WHERE status = 'active') as total_active_visitors,
    (SELECT COUNT(*) FROM pre_registrations WHERE status = 'pending' AND visit_date >= CURDATE()) as pending_pre_reg
FROM gate_logs");
$stmt->execute();
$stats = $stmt->fetch();

$stmt = $db->prepare("SELECT gl.*, v.full_name, v.phone, v.vehicle_number, go.operator_name,
                     CONVERT_TZ(gl.log_timestamp, '+00:00', '+03:00') as kenya_time
                     FROM gate_logs gl 
                     JOIN visitors v ON gl.visitor_id = v.visitor_id 
                     JOIN gate_operators go ON gl.operator_id = go.id 
                     ORDER BY gl.log_timestamp DESC 
                     LIMIT 10");
$stmt->execute();
$recent_activities = $stmt->fetchAll();

$stmt = $db->prepare("SELECT COUNT(*) as inside_count FROM (
    SELECT visitor_id, 
           MAX(CASE WHEN log_type = 'check_in' THEN log_timestamp END) as last_checkin,
           MAX(CASE WHEN log_type = 'check_out' THEN log_timestamp END) as last_checkout
    FROM gate_logs 
    GROUP BY visitor_id
    HAVING last_checkin IS NOT NULL AND (last_checkout IS NULL OR last_checkin > last_checkout)
) as inside_visitors");
$stmt->execute();
$inside_count = $stmt->fetch()['inside_count'];

$stmt = $db->prepare("SELECT 
    DATE(CONVERT_TZ(log_timestamp, '+00:00', '+03:00')) as log_date,
    COUNT(CASE WHEN log_type = 'check_in' THEN 1 END) as check_ins,
    COUNT(CASE WHEN log_type = 'check_out' THEN 1 END) as check_outs
FROM gate_logs 
WHERE CONVERT_TZ(log_timestamp, '+00:00', '+03:00') >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY DATE(CONVERT_TZ(log_timestamp, '+00:00', '+03:00'))
ORDER BY log_date ASC");
$stmt->execute();
$weekly_stats = $stmt->fetchAll();

$message = getMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['system_name'] ?? 'Gate Management System'); ?> - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '<?php echo $settings['primary_color'] ?? '#2563eb'; ?>',
                        secondary: '<?php echo $settings['secondary_color'] ?? '#1f2937'; ?>',
                        accent: '<?php echo $settings['accent_color'] ?? '#10b981'; ?>'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Mobile-first responsive design */
        @media (max-width: 640px) {
            .mobile-hidden { display: none !important; }
            .mobile-grid-1 { grid-template-columns: repeat(1, minmax(0, 1fr)) !important; }
            .mobile-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
            .mobile-text-xs { font-size: 0.75rem !important; }
            .mobile-text-sm { font-size: 0.875rem !important; }
            .mobile-p-2 { padding: 0.5rem !important; }
            .mobile-p-3 { padding: 0.75rem !important; }
            .mobile-mb-2 { margin-bottom: 0.5rem !important; }
            .mobile-space-y-2 > * + * { margin-top: 0.5rem !important; }
            
            /* Mobile-specific stat cards */
            .stat-card {
                padding: 0.75rem !important;
            }
            
            .stat-card .text-2xl {
                font-size: 1.25rem !important;
                line-height: 1.75rem !important;
            }
            
            .stat-card .text-sm {
                font-size: 0.75rem !important;
                line-height: 1rem !important;
            }
            
            .stat-card .p-3 {
                padding: 0.5rem !important;
            }
            
            .stat-card i {
                font-size: 0.875rem !important;
            }
        }

        /* Enhanced mobile navigation */
        .mobile-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            border-top: 1px solid #e5e7eb;
            z-index: 50;
            padding: 0.5rem;
        }

        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0.5rem;
            text-decoration: none;
            color: #6b7280;
            transition: color 0.2s;
        }

        .mobile-nav-item:hover,
        .mobile-nav-item.active {
            color: #2563eb;
        }

        .mobile-nav-item i {
            font-size: 1.25rem;
            margin-bottom: 0.25rem;
        }

        .mobile-nav-item span {
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* Animation classes */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .scale-in {
            animation: scaleIn 0.3s ease-out;
        }

        @keyframes scaleIn {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        /* Dashboard specific styles */
        .stat-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .action-button {
            transition: all 0.2s ease;
        }

        .action-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Real-time updates indicator */
        .pulse-dot {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Custom scrollbar for mobile */
        .custom-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .custom-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 2px;
        }
    </style>
</head>
<body class="bg-gray-50 pb-20 sm:pb-0">
    
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8">
            <div class="flex justify-between h-14 sm:h-16">
                <div class="flex items-center space-x-2 sm:space-x-4">
                    <div class="flex-shrink-0">
                        <div class="h-8 w-8 sm:h-10 sm:w-10 bg-blue-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-shield-alt text-white text-sm sm:text-base"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="text-base sm:text-xl font-semibold text-gray-900 truncate">
                            <?php echo htmlspecialchars($settings['system_name'] ?? 'Gate Management'); ?>
                        </h1>
                        <p class="text-xs sm:text-sm text-gray-500 hidden sm:block">
                            Welcome, <?php echo htmlspecialchars($session['operator_name']); ?>
                        </p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-2 sm:space-x-4">
                    <div class="flex items-center text-xs sm:text-sm text-gray-500">
                        <span class="pulse-dot w-2 h-2 bg-green-500 rounded-full mr-2"></span>
                        <span class="mobile-hidden" id="current-time"><?php echo date('D, M j, Y - g:i A'); ?></span>
                        <span class="sm:hidden" id="current-time-mobile"><?php echo date('H:i'); ?></span>
                    </div>
                    <button onclick="toggleNotifications()" class="relative text-gray-500 hover:text-gray-700 sm:hidden">
                        <i class="fas fa-bell"></i>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center">
                            <?php
                            $stmt = $db->prepare("SELECT COUNT(*) as unread FROM notifications WHERE is_read = 0");
                            $stmt->execute();
                            $unread = $stmt->fetch()['unread'];
                            echo $unread > 9 ? '9+' : $unread;
                            ?>
                        </span>
                    </button>
                    <a href="logout.php" class="text-gray-500 hover:text-gray-700 mobile-hidden">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="ml-1">Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8 py-4 sm:py-8">
        <?php if ($message): ?>
            <div class="mb-4 sm:mb-6 p-3 sm:p-4 rounded-lg border scale-in <?php 
                echo $message['type'] === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 
                    ($message['type'] === 'warning' ? 'bg-yellow-50 border-yellow-200 text-yellow-700' : 
                     'bg-green-50 border-green-200 text-green-700'); ?>">
                <div class="flex items-center">
                    <i class="fas <?php 
                        echo $message['type'] === 'error' ? 'fa-exclamation-circle' : 
                            ($message['type'] === 'warning' ? 'fa-exclamation-triangle' : 'fa-check-circle'); 
                        ?> mr-2"></i>
                    <span class="text-sm sm:text-base"><?php echo htmlspecialchars($message['message']); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Action Buttons -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-6 sm:mb-8">
            <a href="scanner.php" class="action-button bg-blue-600 hover:bg-blue-700 text-white p-4 sm:p-6 rounded-xl shadow-sm transition-colors fade-in">
                <div class="flex flex-col items-center text-center">
                    <i class="fas fa-qrcode text-xl sm:text-2xl mb-2"></i>
                    <h3 class="text-sm sm:text-lg font-semibold">QR Scanner</h3>
                    <p class="text-xs sm:text-sm opacity-90 mobile-hidden">Scan visitor codes</p>
                </div>
            </a>
            <a href="vehicle-scanner.php" class="action-button bg-purple-600 hover:bg-purple-700 text-white p-4 sm:p-6 rounded-xl shadow-sm transition-colors fade-in">
                <div class="flex flex-col items-center text-center">
                    <i class="fas fa-truck text-xl sm:text-2xl mb-2"></i>
                    <h3 class="text-sm sm:text-lg font-semibold">Vehicle Scanner</h3>
                    <p class="text-xs sm:text-sm opacity-90 mobile-hidden">Scan vehicle QR codes</p>
                </div>
            </a>
            
            <a href="visitors.php" class="action-button bg-green-600 hover:bg-green-700 text-white p-4 sm:p-6 rounded-xl shadow-sm transition-colors fade-in">
                <div class="flex flex-col items-center text-center">
                    <i class="fas fa-users text-xl sm:text-2xl mb-2"></i>
                    <h3 class="text-sm sm:text-lg font-semibold">Visitors</h3>
                    <p class="text-xs sm:text-sm opacity-90 mobile-hidden">Manage visitors</p>
                </div>
            </a>
            
            <a href="quick-checkin.php" class="action-button bg-orange-600 hover:bg-orange-700 text-white p-4 sm:p-6 rounded-xl shadow-sm transition-colors fade-in">
                <div class="flex flex-col items-center text-center">
                    <i class="fas fa-tachometer-alt text-xl sm:text-2xl mb-2"></i>
                    <h3 class="text-sm sm:text-lg font-semibold">Quick Check</h3>
                    <p class="text-xs sm:text-sm opacity-90 mobile-hidden">Manual check-in/out</p>
                </div>
            </a>
        </div>

        <!-- Stats Overview - Mobile Responsive -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 mb-6 sm:mb-8">
            <div class="stat-card bg-white p-3 sm:p-6 rounded-lg sm:rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-blue-100 rounded-lg">
                        <i class="fas fa-users text-blue-600 text-sm"></i>
                    </div>
                    <div class="ml-2 sm:ml-4">
                        <p class="text-xs sm:text-sm font-medium text-gray-600">Inside</p>
                        <p class="text-lg sm:text-2xl font-bold text-gray-900"><?php echo $inside_count; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-3 sm:p-6 rounded-lg sm:rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-green-100 rounded-lg">
                        <i class="fas fa-sign-in-alt text-green-600 text-sm"></i>
                    </div>
                    <div class="ml-2 sm:ml-4">
                        <p class="text-xs sm:text-sm font-medium text-gray-600">Today In</p>
                        <p class="text-lg sm:text-2xl font-bold text-gray-900"><?php echo $stats['today_check_ins']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-3 sm:p-6 rounded-lg sm:rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-red-100 rounded-lg">
                        <i class="fas fa-sign-out-alt text-red-600 text-sm"></i>
                    </div>
                    <div class="ml-2 sm:ml-4">
                        <p class="text-xs sm:text-sm font-medium text-gray-600">Today Out</p>
                        <p class="text-lg sm:text-2xl font-bold text-gray-900"><?php echo $stats['today_check_outs']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-3 sm:p-6 rounded-lg sm:rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-purple-100 rounded-lg">
                        <i class="fas fa-user-friends text-purple-600 text-sm"></i>
                    </div>
                    <div class="ml-2 sm:ml-4">
                        <p class="text-xs sm:text-sm font-medium text-gray-600">Unique</p>
                        <p class="text-lg sm:text-2xl font-bold text-gray-900"><?php echo $stats['today_unique_visitors']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-3 sm:p-6 rounded-lg sm:rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-yellow-100 rounded-lg">
                        <i class="fas fa-clock text-yellow-600 text-sm"></i>
                    </div>
                    <div class="ml-2 sm:ml-4">
                        <p class="text-xs sm:text-sm font-medium text-gray-600">Pending</p>
                        <p class="text-lg sm:text-2xl font-bold text-gray-900"><?php echo $stats['pending_pre_reg']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-3 sm:p-6 rounded-lg sm:rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-2 sm:p-3 bg-indigo-100 rounded-lg">
                        <i class="fas fa-users-cog text-indigo-600 text-sm"></i>
                    </div>
                    <div class="ml-2 sm:ml-4">
                        <p class="text-xs sm:text-sm font-medium text-gray-600">Active</p>
                        <p class="text-lg sm:text-2xl font-bold text-gray-900"><?php echo $stats['total_active_visitors']; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicle Status Overview -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Currently Inside Vehicles -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        <i class="fas fa-car mr-2 text-green-600"></i>Vehicles Currently Inside
                    </h3>
                    <button class="text-green-600 hover:text-green-800">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                
                <div class="space-y-4" id="inside-vehicles">
                    <!-- Sample Vehicle Entry -->
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-truck text-green-600"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-900">KCA 123X</h4>
                                <p class="text-sm text-gray-600">Toyota Hiace • Delivery</p>
                                <p class="text-xs text-gray-500">Driver: John Kamau • Dest: Administration</p>
                                <p class="text-xs text-gray-500">Authorized by: Admin • 45 min ago</p>
                            </div>
                        </div>
                        <div class="flex flex-col items-end space-y-2">
                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                Inside
                            </span>
                            <button class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fas fa-sign-out-alt mr-1"></i>Check Out
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-yellow-300">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-car text-yellow-600"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-900">KBZ 456Y</h4>
                                <p class="text-sm text-gray-600">Nissan X-Trail • Service</p>
                                <p class="text-xs text-gray-500">Driver: Mary Wanjiku • Dest: IT Department</p>
                                <p class="text-xs text-gray-500">Authorized by: Admin • 2 hrs ago</p>
                            </div>
                        </div>
                        <div class="flex flex-col items-end space-y-2">
                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">
                                Overdue
                            </span>
                            <button class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fas fa-sign-out-alt mr-1"></i>Check Out
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats & Actions -->
            <div class="space-y-6">
                <!-- Location Quick Stats -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Location Stats</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Headquarters (Ruiru)</span>
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 bg-green-500 rounded-full"></span>
                                <span class="text-sm font-medium">12 vehicles</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Nakuru Branch</span>
                            <div class="flex items-center space-x-2">
                                <span class="w-3 h-3 bg-blue-500 rounded-full"></span>
                                <span class="text-sm font-medium">8 vehicles</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Management Actions -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Management</h3>
                    <div class="space-y-3">
                        <a href="manage-vehicles.php" class="block w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg text-center font-medium transition-colors">
                            <i class="fas fa-car mr-2"></i>Manage Vehicles
                        </a>
                        <a href="manage-locations.php" class="block w-full bg-green-600 hover:bg-green-700 text-white px-4 py-3 rounded-lg text-center font-medium transition-colors">
                            <i class="fas fa-map-marker-alt mr-2"></i>Manage Locations
                        </a>
                        <a href="vehicle-reports.php" class="block w-full bg-purple-600 hover:bg-purple-700 text-white px-4 py-3 rounded-lg text-center font-medium transition-colors">
                            <i class="fas fa-chart-bar mr-2"></i>Vehicle Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity with Enhanced Vehicle Tracking -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 bg-green-500 rounded-full"></span>
                            <span class="text-sm text-gray-600">Vehicles</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="w-3 h-3 bg-blue-500 rounded-full"></span>
                            <span class="text-sm text-gray-600">Visitors</span>
                        </div>
                        <a href="reports.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="divide-y divide-gray-200 max-h-96 overflow-y-auto" id="recent-activity">
                <!-- Sample Activities -->
                <div class="px-6 py-4 hover:bg-gray-50 transition-colors">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                                <i class="fas fa-truck text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Vehicle KCA 123X checked in</p>
                                <p class="text-xs text-gray-500">
                                    Driver: John Kamau • Destination: Administration • Purpose: Delivery
                                </p>
                                <p class="text-xs text-gray-500">
                                    Location: Headquarters (Ruiru) • Authorized by: Admin
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-900">2 min ago</p>
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                Check In
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="px-6 py-4 hover:bg-gray-50 transition-colors">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                                <i class="fas fa-user text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Dennis Mwangi checked out</p>
                                <p class="text-xs text-gray-500">
                                    Phone: +254758256440 • Company: Zurihub • Vehicle: KDQ 123J
                                </p>
                                <p class="text-xs text-gray-500">
                                    Location: Headquarters (Ruiru) • Duration: 1h 23m
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-900">8 min ago</p>
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">
                                Check Out
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="px-6 py-4 hover:bg-gray-50 transition-colors">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center">
                                <i class="fas fa-shipping-fast text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Delivery KBX 789Z completed</p>
                                <p class="text-xs text-gray-500">
                                    Driver: Peter Ochieng • Company: DHL • Reference: DHL123456
                                </p>
                                <p class="text-xs text-gray-500">
                                    Location: Nakuru Branch • Duration: 45m
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-900">15 min ago</p>
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-orange-100 text-orange-800">
                                Delivery
                            </span>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($recent_activities)): ?>
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="px-4 sm:px-6 py-3 sm:py-4 hover:bg-gray-50 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3 sm:space-x-4 flex-1 min-w-0">
                                    <div class="flex-shrink-0">
                                        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full flex items-center justify-center <?php 
                                            echo $activity['log_type'] === 'check_in' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?>">
                                            <i class="fas <?php echo $activity['log_type'] === 'check_in' ? 'fa-sign-in-alt' : 'fa-sign-out-alt'; ?> text-xs sm:text-sm"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center space-x-2">
                                            <p class="text-xs sm:text-sm font-medium text-gray-900 truncate">
                                                <?php echo htmlspecialchars($activity['full_name']); ?>
                                            </p>
                                            <span class="px-2 py-1 text-xs font-medium rounded-full flex-shrink-0 <?php 
                                                echo $activity['log_type'] === 'check_in' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $activity['log_type'])); ?>
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-gray-500">
                                            <span><?php echo htmlspecialchars($activity['phone']); ?></span>
                                            <?php if ($activity['vehicle_number']): ?>
                                                <span class="ml-2 mobile-hidden">• Vehicle: <?php echo htmlspecialchars($activity['vehicle_number']); ?></span>
                                            <?php endif; ?>
                                            <span class="ml-2">• By: <?php echo htmlspecialchars($activity['operator_name']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500 flex-shrink-0 ml-2">
                                    <div class="sm:hidden"><?php echo date('H:i', strtotime($activity['kenya_time'])); ?></div>
                                    <div class="mobile-hidden"><?php echo date('M j, g:i A', strtotime($activity['kenya_time'])); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Access -->
        <div class="mt-8 sm:mt-12">
            <h3 class="text-lg font-semibold text-gray-900 mb-4 px-2 sm:px-0">Quick Access</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                <a href="reports.php" class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border border-gray-200 text-center hover:shadow-md transition-shadow">
                    <i class="fas fa-chart-bar text-orange-500 text-xl sm:text-2xl mb-2"></i>
                    <p class="text-xs sm:text-sm font-medium text-gray-700">Reports</p>
                </a>
                
                <a href="settings.php" class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border border-gray-200 text-center hover:shadow-md transition-shadow">
                    <i class="fas fa-cog text-gray-500 text-xl sm:text-2xl mb-2"></i>
                    <p class="text-xs sm:text-sm font-medium text-gray-700">Settings</p>
                </a>
                
                <a href="notifications.php" class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border border-gray-200 text-center hover:shadow-md transition-shadow relative">
                    <i class="fas fa-bell text-yellow-500 text-xl sm:text-2xl mb-2"></i>
                    <p class="text-xs sm:text-sm font-medium text-gray-700">Notifications</p>
                    <?php if ($unread > 0): ?>
                        <span class="absolute top-1 right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                            <?php echo $unread > 9 ? '9+' : $unread; ?>
                        </span>
                    <?php endif; ?>
                </a>
                
                <a href="backup-system.php" class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border border-gray-200 text-center hover:shadow-md transition-shadow">
                    <i class="fas fa-database text-green-500 text-xl sm:text-2xl mb-2"></i>
                    <p class="text-xs sm:text-sm font-medium text-gray-700">Backup</p>
                </a>
                
                <a href="system-health.php" class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border border-gray-200 text-center hover:shadow-md transition-shadow">
                    <i class="fas fa-heartbeat text-red-500 text-xl sm:text-2xl mb-2"></i>
                    <p class="text-xs sm:text-sm font-medium text-gray-700">Health</p>
                </a>
                
                <a href="operators.php" class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border border-gray-200 text-center hover:shadow-md transition-shadow">
                    <i class="fas fa-users-cog text-blue-500 text-xl sm:text-2xl mb-2"></i>
                    <p class="text-xs sm:text-sm font-medium text-gray-700">Operators</p>
                </a>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation -->
    <div class="mobile-nav sm:hidden">
        <div class="grid grid-cols-5 gap-1">
            <a href="dashboard.php" class="mobile-nav-item active">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a href="scanner.php" class="mobile-nav-item">
                <i class="fas fa-qrcode"></i>
                <span>Scan</span>
            </a>
            <a href="visitors.php" class="mobile-nav-item">
                <i class="fas fa-users"></i>
                <span>Visitors</span>
            </a>
            <a href="reports.php" class="mobile-nav-item">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
            <a href="settings.php" class="mobile-nav-item">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
        </div>
    </div>

    <!-- Notification Panel -->
    <div id="notificationPanel" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 sm:hidden">
        <div class="fixed bottom-0 left-0 right-0 bg-white rounded-t-xl p-4 max-h-96 overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Notifications</h3>
                <button onclick="toggleNotifications()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="notificationContent">
                <!-- Dynamic content loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Global variables for timers to prevent conflicts
        let dashboardUpdateInterval = null;
        let timeUpdateInterval = null;
        let isRefreshing = false;

        document.addEventListener('DOMContentLoaded', function() {
            initializeDashboard();
        });

        function initializeDashboard() {
            // Start real-time updates with proper interval management
            startRealTimeUpdates();
            
            // Initialize action button effects
            initializeActionButtons();
            
            // Update active navigation
            updateActiveNavItem();
            
            // Disable problematic swipe refresh on mobile
            disableSwipeRefresh();
        }

        function startRealTimeUpdates() {
            // Clear any existing intervals
            if (dashboardUpdateInterval) clearInterval(dashboardUpdateInterval);
            if (timeUpdateInterval) clearInterval(timeUpdateInterval);
            
            // Update stats every 30 seconds (less frequent to reduce load)
            dashboardUpdateInterval = setInterval(updateDashboardStats, 30000);
            
            // Update time every minute
            timeUpdateInterval = setInterval(updateCurrentTime, 60000);
            
            // Initial time update
            updateCurrentTime();
        }

        function updateDashboardStats() {
            if (isRefreshing) return; // Prevent multiple simultaneous updates
            
            isRefreshing = true;
            
            // Simple stats update without complex API calls
            fetch('api-realtime.php?endpoint=dashboard_stats')
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        updateStatCards(data.data);
                    }
                })
                .catch(error => {
                    console.log('Stats update skipped:', error.message);
                })
                .finally(() => {
                    isRefreshing = false;
                });
        }

        function updateStatCards(stats) {
            // Update stat cards with smooth animation
            const statElements = [
                { selector: '.stat-card:nth-child(1) .text-lg, .stat-card:nth-child(1) .text-2xl', value: stats.inside_count || 0 },
                { selector: '.stat-card:nth-child(2) .text-lg, .stat-card:nth-child(2) .text-2xl', value: stats.today_check_ins || 0 },
                { selector: '.stat-card:nth-child(3) .text-lg, .stat-card:nth-child(3) .text-2xl', value: stats.today_check_outs || 0 },
                { selector: '.stat-card:nth-child(4) .text-lg, .stat-card:nth-child(4) .text-2xl', value: stats.today_unique_visitors || 0 },
                { selector: '.stat-card:nth-child(5) .text-lg, .stat-card:nth-child(5) .text-2xl', value: stats.pending_pre_reg || 0 },
                { selector: '.stat-card:nth-child(6) .text-lg, .stat-card:nth-child(6) .text-2xl', value: stats.total_active_visitors || 0 }
            ];

            statElements.forEach(item => {
                const element = document.querySelector(item.selector);
                if (element && element.textContent !== item.value.toString()) {
                    animateNumber(element, parseInt(element.textContent) || 0, item.value);
                }
            });
        }

        function animateNumber(element, start, end) {
            const duration = 800;
            const startTime = performance.now();
            
            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                const current = Math.round(start + (end - start) * progress);
                element.textContent = current;
                
                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }
            
            requestAnimationFrame(update);
        }

        function updateCurrentTime() {
            const now = new Date();
            
            // Update desktop time
            const desktopTimeElement = document.getElementById('current-time');
            if (desktopTimeElement) {
                const timeString = now.toLocaleString('en-KE', {
                    weekday: 'short',
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true,
                    timeZone: 'Africa/Nairobi'
                });
                desktopTimeElement.textContent = timeString;
            }
            
            // Update mobile time
            const mobileTimeElement = document.getElementById('current-time-mobile');
            if (mobileTimeElement) {
                const mobileTimeString = now.toLocaleTimeString('en-KE', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                    timeZone: 'Africa/Nairobi'
                });
                mobileTimeElement.textContent = mobileTimeString;
            }
        }

        function initializeActionButtons() {
            document.querySelectorAll('.action-button').forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!this.classList.contains('loading')) {
                        this.classList.add('loading');
                        const icon = this.querySelector('i');
                        if (icon) {
                            const originalClass = icon.className;
                            icon.className = 'fas fa-spinner fa-spin text-xl sm:text-2xl mb-2';
                            
                            // Reset after navigation
                            setTimeout(() => {
                                this.classList.remove('loading');
                                icon.className = originalClass;
                            }, 1500);
                        }
                    }
                });
            });
        }

        function toggleNotifications() {
            const panel = document.getElementById('notificationPanel');
            const content = document.getElementById('notificationContent');
            
            if (panel.classList.contains('hidden')) {
                // Show notifications
                loadNotifications();
                panel.classList.remove('hidden');
            } else {
                // Hide notifications
                panel.classList.add('hidden');
            }
        }

        function loadNotifications() {
            const content = document.getElementById('notificationContent');
            content.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
            
            // Simulate loading notifications (replace with actual API call)
            setTimeout(() => {
                content.innerHTML = `
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-bell-slash text-3xl mb-2"></i>
                        <p>No new notifications</p>
                    </div>
                `;
            }, 1000);
        }

        function updateActiveNavItem() {
            const currentPath = window.location.pathname;
            const navItems = document.querySelectorAll('.mobile-nav-item');
            
            navItems.forEach(item => {
                item.classList.remove('active');
                const href = item.getAttribute('href');
                if (href && (currentPath.endsWith(href) || (href === 'dashboard.php' && currentPath.endsWith('/')))) {
                    item.classList.add('active');
                }
            });
        }

        function disableSwipeRefresh() {
            // Disable the problematic swipe-to-refresh functionality
            let startY = 0;
            let isScrolling = false;

            document.addEventListener('touchstart', function(e) {
                startY = e.touches[0].clientY;
                isScrolling = window.scrollY > 0;
            }, { passive: true });

            document.addEventListener('touchmove', function(e) {
                const currentY = e.touches[0].clientY;
                const diff = currentY - startY;
                
                // Only prevent pull-to-refresh if at top of page and pulling down
                if (window.scrollY === 0 && diff > 0 && !isScrolling) {
                    e.preventDefault();
                }
            }, { passive: false });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case '1':
                        e.preventDefault();
                        window.location.href = 'scanner.php';
                        break;
                    case '2':
                        e.preventDefault();
                        window.location.href = 'quick-checkin.php';
                        break;
                    case '3':
                        e.preventDefault();
                        window.location.href = 'visitors.php';
                        break;
                    case 'r':
                        e.preventDefault();
                        if (!isRefreshing) {
                            updateDashboardStats();
                        }
                        break;
                }
            }
        });

        // Clean up intervals when page is hidden
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                if (dashboardUpdateInterval) clearInterval(dashboardUpdateInterval);
                if (timeUpdateInterval) clearInterval(timeUpdateInterval);
            } else {
                startRealTimeUpdates();
            }
        });

        // Clean up on page unload
        window.addEventListener('beforeunload', function() {
            if (dashboardUpdateInterval) clearInterval(dashboardUpdateInterval);
            if (timeUpdateInterval) clearInterval(timeUpdateInterval);
        });
    </script>
</body>
</html>
