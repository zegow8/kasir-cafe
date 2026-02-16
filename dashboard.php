<?php
require_once 'config/database.php';
require_once 'includes/session.php';
requireLogin(); // Wajib login

// Hitung statistik
$today = date('Y-m-d');

// Total transaksi hari ini
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transactions WHERE DATE(tanggal) = ?");
$stmt->execute([$today]);
$total_transaksi = $stmt->fetch()['total'];

// Total pendapatan hari ini
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_harga), 0) as total FROM transactions WHERE DATE(tanggal) = ?");
$stmt->execute([$today]);
$total_pendapatan = $stmt->fetch()['total'];

// Total menu
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM menus");
$stmt->execute();
$total_menu = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* MAROON THEME VARIABLES */
        :root {
            --maroon-primary: #800000;
            --maroon-dark: #5a0000;
            --maroon-light: #a33d3d;
            --maroon-gradient: linear-gradient(135deg, #800000 0%, #5a0000 100%);
            --gold-accent: #daa520;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --shadow-heavy: 0 10px 30px rgba(0, 0, 0, 0.3), 0 5px 15px rgba(0, 0, 0, 0.4);
            --shadow-medium: 0 6px 20px rgba(0, 0, 0, 0.2);
            --shadow-hover: 0 15px 40px rgba(0, 0, 0, 0.5), 0 8px 25px rgba(0, 0, 0, 0.6);
        }
        
        /* GLOBAL STYLES */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d1b1b 100%);
            min-height: 100vh;
            padding: 20px;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* DASHBOARD CONTAINER */
        .dashboard-container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* HEADER STYLES */
        .header {
            background: var(--maroon-gradient);
            padding: 25px 40px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.6s ease-out;
            border: 2px solid rgba(218, 165, 32, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent 30%, rgba(218, 165, 32, 0.1) 50%, transparent 70%);
            animation: shine 8s infinite linear;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .welcome h1 {
            color: var(--text-light);
            margin-bottom: 8px;
            font-size: 28px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .welcome p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 16px;
            letter-spacing: 0.5px;
        }
        
        .welcome-text {
            color: var(--gold-accent);
            font-weight: 700;
        }
        
        .logout-btn {
            background: rgba(0, 0, 0, 0.3);
            color: white;
            padding: 12px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 2px solid rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            backdrop-filter: blur(10px);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.1); }
            50% { box-shadow: 0 0 0 10px rgba(255, 255, 255, 0); }
        }
        
        .logout-btn:hover {
            background: rgba(0, 0, 0, 0.5);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            border-color: var(--gold-accent);
        }
        
        /* STATISTICS SECTION */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            text-align: center;
            transition: all 0.4s ease;
            border: 3px solid transparent;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out;
            animation-fill-mode: both;
        }
        
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--maroon-gradient);
        }
        
        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-hover);
            border-color: var(--maroon-primary);
        }
        
        .stat-icon {
            font-size: 50px;
            margin-bottom: 20px;
            color: var(--maroon-primary);
            filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.2));
            transition: transform 0.5s ease;
        }
        
        .stat-card:hover .stat-icon {
            transform: rotate(15deg) scale(1.1);
        }
        
        .stat-card h3 {
            color: var(--text-dark);
            font-size: 18px;
            margin-bottom: 15px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: 800;
            color: var(--maroon-primary);
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transition: color 0.3s ease;
        }
        
        .stat-card:hover .stat-number {
            color: var(--maroon-dark);
        }
        
        .currency {
            font-size: 24px;
            color: var(--maroon-light);
            font-weight: 600;
        }
        
        /* QUICK ACTIONS SECTION */
        .section-title {
            color: var(--text-light);
            font-size: 24px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            letter-spacing: 1px;
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--maroon-primary);
            border-radius: 2px;
            box-shadow: 0 2px 8px rgba(128, 0, 0, 0.4);
        }
        
        .actions-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .action-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 35px 25px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            text-align: center;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 3px solid transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            animation: fadeInUp 0.8s ease-out;
            animation-fill-mode: both;
        }
        
        .action-card:nth-child(1) { animation-delay: 0.4s; }
        .action-card:nth-child(2) { animation-delay: 0.5s; }
        .action-card:nth-child(3) { animation-delay: 0.6s; }
        
        .action-card:hover {
            transform: translateY(-15px) scale(1.05);
            box-shadow: var(--shadow-hover);
            background: white;
            border-color: var(--maroon-primary);
        }
        
        .action-icon {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--maroon-primary);
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
            transition: all 0.5s ease;
            height: 80px;
            width: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(128, 0, 0, 0.05);
        }
        
        .action-card:hover .action-icon {
            transform: rotateY(180deg) scale(1.1);
            background: var(--maroon-gradient);
            color: white;
        }
        
        .action-card h3 {
            margin-bottom: 15px;
            color: var(--maroon-dark);
            font-size: 22px;
            font-weight: 700;
            transition: color 0.3s ease;
        }
        
        .action-card:hover h3 {
            color: var(--maroon-primary);
        }
        
        .action-card p {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
            max-width: 90%;
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
                padding: 25px;
            }
            
            .welcome h1 {
                font-size: 24px;
            }
            
            .stats-container,
            .actions-container {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 40px;
            }
            
            .action-icon {
                font-size: 50px;
                height: 70px;
                width: 70px;
            }
        }
        
        /* SCROLLBAR STYLING */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--maroon-primary);
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--maroon-dark);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="header">
            <div class="welcome">
                <h1><i class="fas fa-coffee"></i> Selamat Datang, <span class="welcome-text"><?php echo htmlspecialchars($_SESSION['username']); ?></span>!</h1>
                <p><i class="fas fa-store"></i> Kasir rain's caffe management asek</p>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <!-- Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                <h3>Transaksi Hari Ini</h3>
                <div class="stat-number"><?php echo $total_transaksi; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <h3>Pendapatan Hari Ini</h3>
                <div class="stat-number"><span class="currency">Rp</span> <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-utensils"></i></div>
                <h3>Total Menu</h3>
                <div class="stat-number"><?php echo $total_menu; ?></div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <h2 class="section-title">Aksi Cepat</h2>
        <div class="actions-container">
            <a href="menu.php" class="action-card">
                <div class="action-icon"><i class="fas fa-clipboard-list"></i></div>
                <h3>Kelola Menu</h3>
            </a>
            
            <a href="transaction.php" class="action-card">
                <div class="action-icon"><i class="fas fa-shopping-cart"></i></div>
                <h3>Transaksi Baru</h3>
            </a>
            
            <a href="history.php" class="action-card">
                <div class="action-icon"><i class="fas fa-chart-line"></i></div>
                <h3>Riwayat Transaksi</h3>
            </a>
        </div>
    </div>

    <script>
        // Tambahkan efek interaktif tambahan
        document.addEventListener('DOMContentLoaded', function() {
            // Efek hover statistik
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
            
            // Efek ketikan untuk angka statistik (opsional, jika ingin animasi hitung)
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const originalText = stat.textContent;
                const hasCurrency = stat.querySelector('.currency');
                
                if (!hasCurrency && !isNaN(originalText.replace(/[.,]/g, ''))) {
                    // Animate counting if it's a number
                    const targetNumber = parseInt(originalText.replace(/[.,]/g, ''));
                    let currentNumber = 0;
                    const increment = targetNumber / 50;
                    const timer = setInterval(() => {
                        currentNumber += increment;
                        if (currentNumber >= targetNumber) {
                            currentNumber = targetNumber;
                            clearInterval(timer);
                        }
                        stat.textContent = Math.floor(currentNumber).toLocaleString('id-ID');
                    }, 30);
                }
            });
            
            // Tambahkan efek suara klik (opsional)
            const actionCards = document.querySelectorAll('.action-card');
            actionCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    // Efek visual saat diklik
                    this.style.transform = 'translateY(-5px) scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = 'translateY(-15px) scale(1.05)';
                    }, 150);
                });
            });
        });
    </script>
</body>
</html>