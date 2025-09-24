<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gate Management System - Enhanced Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .mobile-hidden { display: none !important; }
            .mobile-grid-1 { grid-template-columns: repeat(1, minmax(0, 1fr)) !important; }
            .mobile-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        }
        .stat-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); }
        .pulse-dot { animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    </style>
</head>
<body class="bg-gray-50">
    
    <!-- Location Selector Bar -->
    <div class="bg-white border-b border-gray-200 px-4 py-3">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <i class="fas fa-map-marker-alt text-blue-600"></i>
                <select id="location_selector" class="border-0 bg-transparent text-sm font-medium text-gray-900 focus:ring-0">
                    <option value="1" selected>Headquarters (Ruiru)</option>
                    <option value="2">Nakuru Branch</option>
                    <option value="3">All Locations</option>
                </select>
            </div>
            <div class="flex items-center space-x-2 text-sm text-gray-500">
                <span class="pulse-dot w-2 h-2 bg-green-500 rounded-full"></span>
                <span>Live Updates</span>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-6">
        <!-- Enhanced Quick Actions with Vehicle Focus -->
        <div class="grid mobile-grid-2 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <a href="vehicle-scanner.php" class="bg-green-600 hover:bg-green-700 text-white p-6 rounded-xl shadow-sm transition-colors group">
                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-truck text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold">Vehicle Scanner</h3>
                    <p class="text-sm opacity-90 mobile-hidden">Scan vehicle QR codes</p>
                </div>
            </a>
            
            <a href="scanner.php" class="bg-blue-600 hover:bg-blue-700 text-white p-6 rounded-xl shadow-sm transition-colors group">
                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-qrcode text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold">Visitor Scanner</h3>
                    <p class="text-sm opacity-90 mobile-hidden">Scan visitor QR codes</p>
                </div>
            </a>
            
            <a href="delivery-tracking.php" class="bg-orange-600 hover:bg-orange-700 text-white p-6 rounded-xl shadow-sm transition-colors group">
                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-shipping-fast text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold">Delivery Tracking</h3>
                    <p class="text-sm opacity-90 mobile-hidden">Track deliveries</p>
                </div>
            </a>
            
            <a href="vehicle-dashboard.php" class="bg-purple-600 hover:bg-purple-700 text-white p-6 rounded-xl shadow-sm transition-colors group">
                <div class="flex flex-col items-center text-center">
                    <div class="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-tachometer-alt text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold">Vehicle Dashboard</h3>
                    <p class="text-sm opacity-90 mobile-hidden">Vehicle status</p>
                </div>
            </a>
        </div>

        <!-- Enhanced Statistics with Vehicle Focus -->
        <div class="grid mobile-grid-2 sm:grid-cols-2 lg:grid-cols-6 gap-4 mb-8">
            <div class="stat-card bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <i class="fas fa-users text-blue-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Visitors Inside</p>
                        <p class="text-2xl font-bold text-gray-900" id="visitors-inside">0</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg">
                        <i class="fas fa-car text-green-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Vehicles Inside</p>
                        <p class="text-2xl font-bold text-gray-900" id="vehicles-inside">0</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 bg-orange-100 rounded-lg">
                        <i class="fas fa-truck text-orange-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Active Deliveries</p>
                        <p class="text-2xl font-bold text-gray-900" id="active-deliveries">0</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <i class="fas fa-clock text-purple-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Overdue Vehicles</p>
                        <p class="text-2xl font-bold text-gray-900" id="overdue-vehicles">0</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 bg-indigo-100 rounded-lg">
                        <i class="fas fa-calendar-day text-indigo-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Today's Entries</p>
                        <p class="text-2xl font-bold text-gray-900" id="today-entries">0</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-lg">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Security Alerts</p>
                        <p class="text-2xl font-bold text-gray-900" id="security-alerts">0</p>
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
            </div>
        </div>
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

    
    <div id="notificationPanel" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 sm:hidden">
        <div class="fixed bottom-0 left-0 right-0 bg-white rounded-t-xl p-4 max-h-96 overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Notifications</h3>
                <button onclick="toggleNotifications()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="notificationContent">
                
            </div>
        </div>
    </div>
    </div>
    
    

    <script>
        // Location selector functionality
        document.getElementById('location_selector').addEventListener('change', function() {
            const locationId = this.value;
            updateDashboardByLocation(locationId);
        });

        function updateDashboardByLocation(locationId) {
            // Update statistics based on selected location
            fetch(`api-realtime.php?endpoint=dashboard_stats&location_id=${locationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateStatistics(data.data);
                    }
                })
                .catch(error => console.error('Error updating dashboard:', error));
        }

        function updateStatistics(stats) {
            document.getElementById('visitors-inside').textContent = stats.visitors_inside || 0;
            document.getElementById('vehicles-inside').textContent = stats.vehicles_inside || 0;
            document.getElementById('active-deliveries').textContent = stats.active_deliveries || 0;
            document.getElementById('overdue-vehicles').textContent = stats.overdue_vehicles || 0;
            document.getElementById('today-entries').textContent = stats.today_entries || 0;
            document.getElementById('security-alerts').textContent = stats.security_alerts || 0;
        }

        // Real-time updates every 30 seconds
        setInterval(() => {
            const locationId = document.getElementById('location_selector').value;
            updateDashboardByLocation(locationId);
        }, 30000);

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            updateDashboardByLocation('1'); // Default to Headquarters
        });
    </script>
</body>
</html>