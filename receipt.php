<?php
require_once 'config/database.php';
require_once 'includes/session.php';
requireLogin();

// Cek apakah ada ID transaksi
if (!isset($_GET['id'])) {
    header('Location: history.php');
    exit();
}

$transaction_id = (int)$_GET['id'];

// Ambil data transaksi
$stmt = $pdo->prepare("SELECT t.*, u.username 
                       FROM transactions t 
                       JOIN users u ON t.user_id = u.id 
                       WHERE t.id = ?");
$stmt->execute([$transaction_id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: history.php');
    exit();
}

// Ambil detail transaksi
$stmt = $pdo->prepare("SELECT td.*, m.nama as menu_nama, m.harga as menu_harga 
                       FROM transaction_details td 
                       JOIN menus m ON td.menu_id = m.id 
                       WHERE td.transaction_id = ?");
$stmt->execute([$transaction_id]);
$details = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi #<?php echo $transaction_id; ?> - rain's caffe bills</title>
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
            --shadow-heavy: 0 20px 50px rgba(0, 0, 0, 0.7), 0 12px 35px rgba(0, 0, 0, 0.8);
            --shadow-medium: 0 10px 30px rgba(0, 0, 0, 0.4);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.1);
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
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* RECEIPT CONTAINER - LEBAR DIPERBESAR */
        .receipt-container {
            width: 100%;
            max-width: 550px; /* DIPERBESAR dari 450px */
            min-width: 500px; /* MINIMAL WIDTH */
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 45px; /* DIPERBESAR dari 40px */
            border-radius: 25px;
            box-shadow: var(--shadow-heavy);
            border: 5px solid var(--maroon-primary);
            position: relative;
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
        }
        
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .receipt-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 30%, rgba(128, 0, 0, 0.03) 50%, transparent 70%);
            animation: shine 3s infinite linear;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* RECEIPT HEADER */
        .receipt-header {
            text-align: center;
            margin-bottom: 40px; /* DIPERBESAR */
            border-bottom: 3px dashed var(--maroon-light);
            padding-bottom: 30px; /* DIPERBESAR */
            position: relative;
        }
        
        .receipt-header::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 150px; /* DIPERBESAR */
            height: 4px;
            background: var(--gold-accent);
            border-radius: 2px;
        }
        
        .receipt-header h1 {
            color: var(--maroon-dark);
            font-size: 36px; /* DIPERBESAR dari 32px */
            font-weight: 900;
            margin-bottom: 15px; /* DIPERBESAR */
            text-transform: uppercase;
            letter-spacing: 3px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .receipt-header h2 {
            background: var(--maroon-gradient);
            color: var(--text-light);
            font-size: 26px; /* DIPERBESAR dari 22px */
            margin-bottom: 25px; /* DIPERBESAR */
            padding: 15px 35px; /* DIPERBESAR */
            border-radius: 15px;
            display: inline-block;
            box-shadow: 0 10px 25px rgba(128, 0, 0, 0.3);
            letter-spacing: 2px;
        }
        
        .receipt-header p {
            color: #666;
            font-size: 16px; /* DIPERBESAR dari 15px */
            margin-bottom: 10px; /* DIPERBESAR */
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px; /* DIPERBESAR */
        }
        
        /* TRANSACTION INFO */
        .transaction-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 30px; /* DIPERBESAR dari 25px */
            border-radius: 20px;
            margin-bottom: 40px; /* DIPERBESAR */
            border: 3px solid var(--maroon-primary);
            box-shadow: var(--shadow-light);
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 18px; /* DIPERBESAR dari 15px */
            padding-bottom: 15px; /* DIPERBESAR */
            border-bottom: 2px dotted #dee2e6;
            font-size: 18px; /* DIPERBESAR dari 16px */
        }
        
        .info-row:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 700;
            color: var(--maroon-dark);
            display: flex;
            align-items: center;
            gap: 12px; /* DIPERBESAR */
            min-width: 180px; /* TAMBAH MIN WIDTH */
        }
        
        .info-label i {
            color: var(--gold-accent);
            font-size: 20px; /* DIPERBESAR */
        }
        
        .info-value {
            color: #333;
            font-weight: 700; /* DIPERBESAR dari 600 */
            background: white;
            padding: 8px 20px; /* DIPERBESAR */
            border-radius: 12px; /* DIPERBESAR */
            border: 2px solid #dee2e6;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); /* DIPERBESAR */
            min-width: 250px; /* TAMBAH MIN WIDTH */
            text-align: right; /* TEXT DIKANAN */
            font-size: 20px; /* DIPERBESAR */
        }
        
        /* ITEMS TABLE - LEBAR DIPERBESAR */
        .items-table {
            width: 100%;
            margin-bottom: 40px; /* DIPERBESAR */
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: var(--shadow-light);
            animation: fadeInUp 0.6s ease-out 0.3s both;
        }
        
        .items-table th {
            background: var(--maroon-gradient);
            padding: 22px 20px; /* DIPERBESAR */
            text-align: left;
            color: var(--text-light);
            font-size: 18px; /* DIPERBESAR */
            font-weight: 800; /* DIPERBESAR */
            text-transform: uppercase;
            letter-spacing: 1px;
            border-right: 2px solid rgba(255, 255, 255, 0.2); /* DIPERBESAR */
        }
        
        .items-table th:last-child {
            border-right: none;
        }
        
        .items-table td {
            padding: 22px 20px; /* DIPERBESAR */
            border-bottom: 2px solid #f1f3f5;
            background: white;
            transition: all 0.3s ease;
            font-size: 18px; /* DIPERBESAR */
        }
        
        .items-table tr:hover td {
            background: #fff8e1;
            transform: translateX(5px);
        }
        
        .items-table tr:last-child td {
            border-bottom: none;
        }
        
        .item-name {
            width: 45%; /* DIKURANGI SEDIKIT */
            color: var(--maroon-dark);
            font-weight: 700; /* DIPERBESAR */
            font-size: 18px;
            line-height: 1.5;
        }
        
        .item-name strong {
            display: block;
            margin-bottom: 8px; /* DIPERBESAR */
        }
        
        .item-name small {
            color: #666;
            font-size: 16px; /* DIPERBESAR */
            font-weight: 500;
            display: block;
        }
        
        .item-qty {
            width: 15%; /* DIKURANGI SEDIKIT */
            text-align: center;
            font-weight: 800; /* DIPERBESAR */
            color: var(--maroon-primary);
            font-size: 22px; /* DIPERBESAR */
            padding: 0 15px; /* TAMBAH PADDING SAMPING */
        }
        
        .item-price {
            width: 40%; /* DIPERBESAR */
            text-align: right;
            font-weight: 900; /* DIPERBESAR */
            color: var(--maroon-dark);
            font-size: 22px; /* DIPERBESAR */
            padding-right: 15px; /* TAMBAH PADDING KANAN */
        }
        
        /* TOTAL SECTION */
        .total-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 35px; /* DIPERBESAR */
            border-radius: 20px;
            margin-bottom: 40px; /* DIPERBESAR */
            border: 3px solid var(--maroon-primary);
            box-shadow: var(--shadow-light);
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px; /* DIPERBESAR */
            font-size: 22px; /* DIPERBESAR dari 18px */
            padding-bottom: 20px; /* DIPERBESAR */
            border-bottom: 2px dashed #dee2e6;
            align-items: center;
        }
        
        .total-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .total-row span:first-child {
            display: flex;
            align-items: center;
            gap: 15px; /* DIPERBESAR */
            font-weight: 700;
            color: var(--maroon-dark);
        }
        
        .total-row span:last-child {
            font-weight: 900;
            color: var(--maroon-primary);
            background: white;
            padding: 12px 25px; /* DIPERBESAR */
            border-radius: 15px; /* DIPERBESAR */
            border: 2px solid #dee2e6;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            min-width: 220px; /* TAMBAH MIN WIDTH */
            text-align: right;
            font-size: 24px; /* DIPERBESAR */
        }
        
        .grand-total {
            font-size: 32px; /* DIPERBESAR dari 28px */
            font-weight: 900;
            color: var(--maroon-primary);
            border-top: 3px solid var(--maroon-light);
            padding-top: 30px; /* DIPERBESAR */
            margin-top: 25px; /* DIPERBESAR */
            text-transform: uppercase;
            letter-spacing: 1px;
            text-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
        }
        
        .grand-total span:first-child {
            font-size: 28px;
        }
        
        .grand-total span:last-child {
            font-size: 32px; /* DIPERBESAR */
            color: var(--maroon-dark);
            background: linear-gradient(135deg, #fff8e1 0%, #ffeaa7 100%);
            border-color: var(--gold-accent);
            padding: 15px 30px; /* DIPERBESAR */
        }
        
        /* FOOTER */
        .footer {
            text-align: center;
            color: #666;
            font-size: 16px; /* DIPERBESAR */
            padding-top: 35px; /* DIPERBESAR */
            border-top: 3px dashed var(--maroon-light);
            position: relative;
            animation: fadeInUp 0.6s ease-out 0.5s both;
            line-height: 1.8;
        }
        
        .footer::before {
            content: '✦ ✦ ✦';
            position: absolute;
            top: -20px; /* DIPERBESAR */
            left: 50%;
            transform: translateX(-50%);
            background: white;
            padding: 0 25px; /* DIPERBESAR */
            color: var(--gold-accent);
            font-size: 24px; /* DIPERBESAR */
            letter-spacing: 15px; /* DIPERBESAR */
        }
        
        .footer p {
            margin-bottom: 15px; /* DIPERBESAR */
            line-height: 1.8;
        }
        
        .footer p:last-child {
            color: var(--maroon-primary);
            font-weight: 800; /* DIPERBESAR */
            font-size: 18px; /* DIPERBESAR */
            margin-top: 20px; /* DIPERBESAR */
            animation: pulse 2s infinite;
            padding: 15px; /* TAMBAH PADDING */
            background: linear-gradient(135deg, rgba(128, 0, 0, 0.05) 0%, rgba(128, 0, 0, 0.1) 100%);
            border-radius: 12px;
            border: 2px solid rgba(128, 0, 0, 0.2);
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
        
        /* ACTION BUTTONS - LEBAR DIPERBESAR */
        .action-buttons {
            display: flex;
            gap: 20px; /* DIPERBESAR */
            margin-top: 45px; /* DIPERBESAR */
            animation: fadeInUp 0.6s ease-out 0.6s both;
        }
        
        .btn-print, .btn-back {
            flex: 1;
            padding: 22px 30px; /* DIPERBESAR */
            border-radius: 18px; /* DIPERBESAR */
            font-size: 20px; /* DIPERBESAR */
            font-weight: 800; /* DIPERBESAR */
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px; /* DIPERBESAR */
            text-decoration: none;
            border: 3px solid transparent;
            position: relative;
            overflow: hidden;
            min-height: 70px; /* TAMBAH MIN HEIGHT */
        }
        
        .btn-print::before, .btn-back::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
        }
        
        .btn-print:hover::before, .btn-back:hover::before {
            left: 100%;
        }
        
        .btn-print {
            background: var(--maroon-gradient);
            color: white;
            box-shadow: 0 12px 30px rgba(128, 0, 0, 0.4); /* DIPERBESAR */
            animation: pulsePrint 2s infinite;
        }
        
        @keyframes pulsePrint {
            0%, 100% { box-shadow: 0 12px 30px rgba(128, 0, 0, 0.4); }
            50% { box-shadow: 0 12px 40px rgba(128, 0, 0, 0.7); }
        }
        
        .btn-print:hover {
            transform: translateY(-8px) scale(1.05); /* DIPERBESAR */
            box-shadow: 0 20px 50px rgba(128, 0, 0, 0.6); /* DIPERBESAR */
            border-color: var(--gold-accent);
        }
        
        .btn-back {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            color: white;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3); /* DIPERBESAR */
        }
        
        .btn-back:hover {
            transform: translateY(-8px) scale(1.05); /* DIPERBESAR */
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5); /* DIPERBESAR */
            border-color: white;
        }
        
        /* PRINT STYLES - DIKEMBANGKAN */
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            
            .receipt-container {
                box-shadow: none !important;
                border: 3px solid #000 !important;
                max-width: 100% !important;
                min-width: auto !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 40px !important;
                border-radius: 0 !important;
                background: white !important;
                page-break-inside: avoid;
            }
            
            .action-buttons,
            .btn-print,
            .btn-back,
            .receipt-container::before,
            .footer::before {
                display: none !important;
            }
            
            .receipt-header h2 {
                background: #800000 !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            .transaction-info,
            .total-section,
            .items-table th {
                border: 2px solid #800000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            .items-table th {
                background: #800000 !important;
                color: white !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            /* MEMASTIKAN UKURAN FONT SAAT PRINT */
            .info-value,
            .item-price,
            .total-row span:last-child,
            .grand-total span:last-child {
                font-size: 20px !important;
                padding: 8px 15px !important;
            }
            
            .grand-total {
                font-size: 28px !important;
            }
        }
        
        /* RESPONSIVE DESIGN - DIUPDATE */
        @media (max-width: 768px) {
            body {
                padding: 20px 10px;
            }
            
            .receipt-container {
                padding: 30px 20px;
                max-width: 500px;
                min-width: auto;
            }
            
            .receipt-header h1 {
                font-size: 30px;
            }
            
            .receipt-header h2 {
                font-size: 22px;
                padding: 12px 25px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-print, .btn-back {
                width: 100%;
            }
            
            .info-value,
            .item-price,
            .total-row span:last-child {
                min-width: 200px;
                font-size: 18px;
            }
        }
        
        @media (max-width: 600px) {
            .receipt-container {
                max-width: 95%;
                padding: 25px 15px;
            }
            
            .receipt-header h1 {
                font-size: 26px;
            }
            
            .receipt-header h2 {
                font-size: 20px;
                padding: 10px 20px;
            }
            
            .info-row, .total-row {
                flex-direction: column;
                gap: 8px;
                text-align: left;
            }
            
            .info-label,
            .info-value,
            .total-row span:first-child,
            .total-row span:last-child {
                min-width: 100% !important;
                width: 100% !important;
                text-align: left !important;
            }
            
            .info-value,
            .total-row span:last-child {
                text-align: right !important;
            }
            
            .items-table {
                font-size: 14px;
            }
            
            .items-table th, 
            .items-table td {
                padding: 15px 10px;
                font-size: 14px;
            }
            
            .item-name {
                width: 50%;
            }
            
            .item-qty {
                width: 20%;
            }
            
            .item-price {
                width: 30%;
            }
        }
        
        /* SCROLLBAR STYLING */
        ::-webkit-scrollbar {
            width: 12px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 6px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--maroon-gradient);
            border-radius: 6px;
            border: 2px solid #1a1a1a;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--maroon-dark);
        }
        
        /* ANIMASI TAMBAHAN */
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 5px rgba(128, 0, 0, 0.3); }
            50% { box-shadow: 0 0 20px rgba(128, 0, 0, 0.6); }
        }
        
        .receipt-container {
            animation: glow 3s infinite alternate;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Header -->
        <div class="receipt-header">
            <h1><i class="fas fa-mug-hot"></i> rain's caffe bills</h1>
            <h2><i class="fas fa-receipt"></i> STRUK PEMBAYARAN</h2>
            <p><i class="fas fa-map-marker-alt"></i> sumur batu </p>
            <p><i class="fas fa-phone"></i> Telp: (021) 1234-5678</p>
        </div>
        
        <!-- Transaction Info -->
        <div class="transaction-info">
            <div class="info-row">
                <span class="info-label"><i class="fas fa-hashtag"></i> ID Transaksi:</span>
                <span class="info-value">#<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="far fa-calendar-alt"></i> Tanggal:</span>
                <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($transaction['tanggal'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fas fa-user-tie"></i> Kasir:</span>
                <span class="info-value"><?php echo htmlspecialchars($transaction['username']); ?></span>
            </div>
        </div>
        
        <!-- Items -->
        <table class="items-table">
            <thead>
                <tr>
                    <th class="item-name"><i class="fas fa-utensils"></i> ITEM</th>
                    <th class="item-qty"><i class="fas fa-list-ol"></i> QTY</th>
                    <th class="item-price"><i class="fas fa-money-bill-wave"></i> SUBTOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $item): ?>
                <tr>
                    <td class="item-name">
                        <strong><?php echo htmlspecialchars($item['menu_nama']); ?></strong>
                        <small>@ Rp <?php echo number_format($item['menu_harga'], 0, ',', '.'); ?></small>
                    </td>
                    <td class="item-qty"><?php echo $item['jumlah']; ?></td>
                    <td class="item-price">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Total -->
        <div class="total-section">
            <div class="total-row">
                <span><i class="fas fa-shopping-cart"></i> Total Harga:</span>
                <span>Rp <?php echo number_format($transaction['total_harga'], 0, ',', '.'); ?></span>
            </div>
            <div class="total-row">
                <span><i class="fas fa-money-bill"></i> Uang Dibayar:</span>
                <span>Rp <?php echo number_format($transaction['uang_dibayar'], 0, ',', '.'); ?></span>
            </div>
            <div class="total-row grand-total">
                <span><i class="fas fa-exchange-alt"></i> KEMBALIAN:</span>
                <span>Rp <?php echo number_format($transaction['kembalian'], 0, ',', '.'); ?></span>
            </div>
        </div>
        
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <button onclick="window.print()" class="btn-print">
                <i class="fas fa-print"></i> Cetak Struk
            </button>
            <a href="history.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    <script>
        // Auto print jika diakses dari checkout
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('auto_print')) {
            // Delay sedikit untuk memastikan halaman selesai load
            setTimeout(() => {
                window.print();
            }, 800);
        }
        
        // Efek animasi tambahan
        document.addEventListener('DOMContentLoaded', function() {
            // Animasi baris tabel dengan delay bertahap
            const tableRows = document.querySelectorAll('.items-table tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.08}s`;
                row.style.animation = 'fadeInUp 0.4s ease-out';
                row.style.animationFillMode = 'both';
            });
            
            // Efek hover untuk total section
            const totalSection = document.querySelector('.total-section');
            totalSection.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
                this.style.boxShadow = '0 20px 40px rgba(128, 0, 0, 0.25)';
            });
            
            totalSection.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.style.boxShadow = 'var(--shadow-light)';
            });
            
            // Animasi saat print button ditekan
            const printBtn = document.querySelector('.btn-print');
            printBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Animasi loading
                const originalHTML = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mencetak...';
                this.style.pointerEvents = 'none';
                
                // Simpan waktu mulai
                const startTime = Date.now();
                
                // Trigger print setelah animasi
                setTimeout(() => {
                    window.print();
                    
                    // Tunggu proses print selesai (estimated 2 seconds)
                    setTimeout(() => {
                        // Restore button setelah print selesai
                        const elapsedTime = Date.now() - startTime;
                        const remainingTime = Math.max(0, 2000 - elapsedTime);
                        
                        setTimeout(() => {
                            this.innerHTML = originalHTML;
                            this.style.pointerEvents = 'auto';
                        }, remainingTime);
                    }, 100);
                }, 300);
            });
            
            // Tambahkan glow effect pada container
            const container = document.querySelector('.receipt-container');
            container.addEventListener('mouseenter', function() {
                this.style.animation = 'glow 1s infinite alternate';
            });
            
            container.addEventListener('mouseleave', function() {
                this.style.animation = 'glow 3s infinite alternate';
            });
            
            // Auto focus untuk aksesibilitas
            printBtn.focus();
        });
        
        // Handle keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + P untuk print
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                document.querySelector('.btn-print').click();
            }
            
            // Escape untuk back
            if (e.key === 'Escape') {
                window.location.href = 'history.php';
            }
        });
    </script>
</body>
</html>