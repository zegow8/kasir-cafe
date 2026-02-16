<?php
require_once 'config/database.php';
require_once 'includes/session.php';
requireLogin();

// Filter tanggal
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Query dengan filter
$query = "SELECT t.*, u.username 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE DATE(t.tanggal) BETWEEN ? AND ? 
          ORDER BY t.tanggal DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$transactions = $stmt->fetchAll();

// Hitung total
$total_query = "SELECT COUNT(*) as total_transaksi, 
                       COALESCE(SUM(total_harga), 0) as total_pendapatan 
                FROM transactions 
                WHERE DATE(tanggal) BETWEEN ? AND ?";
$total_stmt = $pdo->prepare($total_query);
$total_stmt->execute([$start_date, $end_date]);
$totals = $total_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Kasir Cafe NTV</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --shadow-heavy: 0 15px 35px rgba(0, 0, 0, 0.6), 0 8px 25px rgba(0, 0, 0, 0.7);
            --shadow-medium: 0 8px 25px rgba(0, 0, 0, 0.4);
            --shadow-hover: 0 20px 50px rgba(0, 0, 0, 0.8), 0 12px 35px rgba(0, 0, 0, 0.9);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.1);
            --card-bg: rgba(255, 255, 255, 0.98);
        }
        
        /* GLOBAL STYLES */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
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
        
        /* CONTAINER */
        .container {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* PAGE HEADER */
        .page-header {
            background: var(--maroon-gradient);
            padding: 25px 40px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.6s ease-out;
            border: 3px solid rgba(218, 165, 32, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent 30%, rgba(218, 165, 32, 0.1) 50%, transparent 70%);
            animation: shine 3s infinite linear;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        .page-header h1 {
            color: var(--text-light);
            font-size: 34px;
            font-weight: 800;
            text-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        /* NAVIGATION BUTTONS */
        .nav-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            padding: 14px 28px;
            border-radius: 15px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-align: center;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
            z-index: 1;
            font-size: 15px;
        }
        
        .nav-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.7s;
            z-index: -1;
        }
        
        .nav-btn:hover::before {
            left: 100%;
        }
        
        .nav-btn-dashboard {
            background: rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.2);
        }
        
        .nav-btn-transaction {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
        }
        
        .nav-btn-menu {
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
        }
        
        .nav-btn:hover {
            transform: translateY(-5px) scale(1.08);
            box-shadow: var(--shadow-hover);
            border-color: var(--gold-accent);
        }
        
        /* FILTER CONTAINER */
        .filter-container {
            background: var(--card-bg);
            padding: 35px;
            border-radius: 25px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 40px;
            border: 4px solid var(--maroon-primary);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out 0.3s both;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .filter-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--maroon-gradient);
        }
        
        .filter-container h2 {
            color: var(--maroon-dark);
            margin-bottom: 30px;
            font-size: 28px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* FILTER FORM */
        .filter-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 25px;
            align-items: end;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: var(--maroon-dark);
            font-size: 17px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-group label i {
            color: var(--gold-accent);
        }
        
        .filter-group input {
            width: 100%;
            padding: 18px 20px;
            border: 3px solid #dee2e6;
            border-radius: 15px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
            color: var(--maroon-dark);
        }
        
        .filter-group input:focus {
            outline: none;
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 4px rgba(128, 0, 0, 0.2);
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: var(--maroon-gradient);
            color: white;
            border: none;
            padding: 18px 35px;
            border-radius: 15px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            height: 60px;
            box-shadow: 0 8px 25px rgba(128, 0, 0, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 35px rgba(128, 0, 0, 0.6);
            background: linear-gradient(135deg, #5a0000 0%, #800000 100%);
        }
        
        /* SUMMARY CONTAINER */
        .summary-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }
        
        .summary-card {
            background: var(--card-bg);
            padding: 35px;
            border-radius: 25px;
            box-shadow: var(--shadow-heavy);
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 4px solid var(--maroon-primary);
            transition: all 0.4s ease;
        }
        
        .summary-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }
        
        .summary-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--maroon-gradient);
        }
        
        .summary-card h3 {
            color: #666;
            font-size: 18px;
            margin-bottom: 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .summary-number {
            font-size: 48px;
            font-weight: 900;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .summary-card:hover .summary-number {
            transform: scale(1.1);
        }
        
        .total-transaction {
            color: var(--maroon-primary);
        }
        
        .total-income {
            color: var(--gold-accent);
        }
        
        /* TABLE CONTAINER */
        .table-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 25px;
            box-shadow: var(--shadow-heavy);
            border: 4px solid var(--maroon-primary);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out 0.5s both;
        }
        
        .table-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--maroon-gradient);
        }
        
        .table-container h2 {
            color: var(--maroon-dark);
            margin-bottom: 30px;
            font-size: 28px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* TABLE */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        thead {
            background: var(--maroon-gradient);
        }
        
        th {
            padding: 22px 20px;
            text-align: left;
            color: white;
            font-weight: 700;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        th:last-child {
            border-right: none;
        }
        
        tbody tr {
            background: white;
            transition: all 0.3s ease;
            animation: fadeInRow 0.5s ease-out;
            animation-fill-mode: both;
        }
        
        @keyframes fadeInRow {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        tbody tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        tbody tr:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        td {
            padding: 22px 20px;
            border-bottom: 2px solid #e9ecef;
            color: #495057;
            font-size: 15px;
        }
        
        .transaction-id {
            font-weight: 800;
            color: var(--maroon-dark);
            font-size: 16px;
        }
        
        .amount {
            font-weight: 800;
            color: var(--maroon-primary);
            font-size: 17px;
        }
        
        /* VIEW BUTTON */
        .view-btn {
            background: var(--maroon-gradient);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .view-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(128, 0, 0, 0.4);
            border-color: white;
            background: linear-gradient(135deg, #5a0000 0%, #800000 100%);
        }
        
        /* NO DATA */
        .no-data {
            text-align: center;
            padding: 80px 30px;
            color: #6c757d;
            animation: fadeIn 1s ease-out;
        }
        
        .no-data i {
            font-size: 80px;
            margin-bottom: 30px;
            color: var(--maroon-light);
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        .no-data p {
            font-size: 22px;
            font-weight: 600;
            color: var(--maroon-dark);
            margin-bottom: 15px;
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 1200px) {
            .filter-form {
                grid-template-columns: 1fr 1fr;
            }
            
            .btn-primary {
                grid-column: span 2;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .page-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
                padding: 25px;
            }
            
            .nav-buttons {
                width: 100%;
                justify-content: center;
            }
            
            .nav-btn {
                padding: 12px 20px;
                font-size: 14px;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .btn-primary {
                grid-column: span 1;
                width: 100%;
            }
            
            .filter-container,
            .summary-card,
            .table-container {
                padding: 25px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .summary-number {
                font-size: 40px;
            }
        }
        
        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 24px;
            }
            
            .summary-container {
                grid-template-columns: 1fr;
            }
            
            .filter-container h2,
            .table-container h2 {
                font-size: 22px;
            }
            
            th, td {
                padding: 15px 12px;
                font-size: 14px;
            }
            
            .view-btn {
                padding: 10px 15px;
                font-size: 14px;
            }
        }
        
        /* SCROLLBAR STYLING */
        ::-webkit-scrollbar {
            width: 12px;
            height: 12px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--maroon-gradient);
            border-radius: 10px;
            border: 3px solid #1a1a1a;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--maroon-dark);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1><i class="fas fa-chart-line fa-bounce"></i> Riwayat Transaksi</h1>
            <div class="nav-buttons">
                <a href="dashboard.php" class="nav-btn nav-btn-dashboard">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="transaction.php" class="nav-btn nav-btn-transaction">
                    <i class="fas fa-shopping-cart"></i> Transaksi
                </a>
                <a href="menu.php" class="nav-btn nav-btn-menu">
                    <i class="fas fa-utensils"></i> Menu
                </a>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-container">
            <h2><i class="fas fa-filter"></i> Filter Tanggal</h2>
            <form method="GET" action="" class="filter-form">
                <div class="filter-group">
                    <label><i class="far fa-calendar-alt"></i> Dari Tanggal</label>
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" required>
                </div>
                
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Sampai Tanggal</label>
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" required>
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-search"></i> Filter Data
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Summary -->
        <div class="summary-container">
            <div class="summary-card">
                <h3><i class="fas fa-receipt"></i> Total Transaksi</h3>
                <div class="summary-number total-transaction"><?php echo $totals['total_transaksi']; ?></div>
            </div>
            
            <div class="summary-card">
                <h3><i class="fas fa-money-bill-wave"></i> Total Pendapatan</h3>
                <div class="summary-number total-income">Rp <?php echo number_format($totals['total_pendapatan'], 0, ',', '.'); ?></div>
            </div>
        </div>
        
        <!-- Table -->
        <div class="table-container">
            <h2><i class="fas fa-list-alt"></i> Daftar Transaksi</h2>
            
            <?php if (empty($transactions)): ?>
                <div class="no-data">
                    <i class="fas fa-inbox"></i>
                    <p>Tidak ada transaksi pada periode ini</p>
                    <p style="color: #6c757d; font-size: 16px; font-weight: normal;">Coba filter tanggal yang berbeda</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-hashtag"></i> ID Transaksi</th>
                            <th><i class="far fa-calendar-alt"></i> Tanggal</th>
                            <th><i class="fas fa-user-tie"></i> Kasir</th>
                            <th><i class="fas fa-tags"></i> Total Harga</th>
                            <th><i class="fas fa-money-bill"></i> Uang Dibayar</th>
                            <th><i class="fas fa-exchange-alt"></i> Kembalian</th>
                            <th><i class="fas fa-eye"></i> Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $index => $transaction): ?>
                        <tr style="animation-delay: <?php echo $index * 0.05; ?>s;">
                            <td class="transaction-id">#<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td><i class="far fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($transaction['tanggal'])); ?></td>
                            <td><i class="fas fa-user"></i> <?php echo htmlspecialchars($transaction['username']); ?></td>
                            <td class="amount"><i class="fas fa-tag"></i> Rp <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?></td>
                            <td><i class="fas fa-hand-holding-usd"></i> Rp <?php echo number_format($transaction['uang_dibayar'], 0, ',', '.'); ?></td>
                            <td><i class="fas fa-coins"></i> Rp <?php echo number_format($transaction['kembalian'], 0, ',', '.'); ?></td>
                            <td>
                                <a href="receipt.php?id=<?php echo $transaction['id']; ?>" class="view-btn" target="_blank">
                                    <i class="fas fa-receipt"></i> Lihat Struk
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Efek animasi saat load
        document.addEventListener('DOMContentLoaded', function() {
            // Animasi untuk summary cards
            const summaryCards = document.querySelectorAll('.summary-card');
            summaryCards.forEach((card, index) => {
                card.style.animationDelay = `${0.3 + (index * 0.1)}s`;
            });
            
            // Efek hover untuk filter container
            const filterContainer = document.querySelector('.filter-container');
            filterContainer.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            filterContainer.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
            
            // Auto focus pada input pertama
            const firstInput = document.querySelector('input[name="start_date"]');
            if (firstInput) {
                firstInput.focus();
            }
            
            // Validasi tanggal
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            const form = document.querySelector('form');
            
            if (startDateInput && endDateInput && form) {
                form.addEventListener('submit', function(e) {
                    const startDate = new Date(startDateInput.value);
                    const endDate = new Date(endDateInput.value);
                    
                    if (startDate > endDate) {
                        e.preventDefault();
                        alert('Tanggal mulai tidak boleh lebih besar dari tanggal akhir!');
                        startDateInput.focus();
                        return false;
                    }
                    
                    // Validasi range maksimal (1 tahun)
                    const oneYearMs = 365 * 24 * 60 * 60 * 1000;
                    if (endDate - startDate > oneYearMs) {
                        e.preventDefault();
                        alert('Rentang tanggal maksimal 1 tahun!');
                        return false;
                    }
                });
            }
            
            // Efek saat hover row tabel
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                // Ctrl + F untuk focus filter
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    document.querySelector('input[name="start_date"]').focus();
                }
                
                // Escape untuk reset
                if (e.key === 'Escape') {
                    window.location.href = window.location.pathname;
                }
            });
            
            // Add loading effect saat filter
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memuat...';
                submitBtn.disabled = true;
                
                // Restore after 5 seconds jika masih stuck
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 5000);
            });
            
            // Smooth scroll ke table jika ada data
            if (tableRows.length > 0) {
                const tableContainer = document.querySelector('.table-container');
                tableContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>