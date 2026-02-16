<?php
require_once 'config/database.php';
require_once 'includes/session.php';
requireLogin();

$success = '';
$error = '';

if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']);
    $harga = (int)$_POST['harga'];
    $gambar = '';
    
    if (empty($nama) || $harga <= 0) {
        $error = 'Nama dan harga harus diisi dengan benar!';
    } else {
        $upload_error = false;
        
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['gambar']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid() . '_' . time() . '.' . $ext;
                $upload_path = 'assets/uploads/' . $new_filename;
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                    $gambar = $new_filename;
                } else {
                    $error = 'Gagal mengupload gambar!';
                    $upload_error = true;
                }
            } else {
                $error = 'Format gambar tidak didukung! (hanya JPG, JPEG, PNG, GIF)';
                $upload_error = true;
            }
        }
        
        if (!$error || !$upload_error) {
            $stmt = $pdo->prepare("INSERT INTO menus (nama, harga, gambar) VALUES (?, ?, ?)");
            if ($stmt->execute([$nama, $harga, $gambar])) {
                $success = 'Menu berhasil ditambahkan!';
                $_POST = [];
            } else {
                $error = 'Gagal menambahkan menu!';
            }
        }
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    $stmt = $pdo->prepare("SELECT gambar FROM menus WHERE id = ?");
    $stmt->execute([$id]);
    $menu = $stmt->fetch();
    
    if ($menu) {
        if ($menu['gambar']) {
            $file_path = 'assets/uploads/' . $menu['gambar'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = 'Menu berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus menu!';
        }
    } else {
        $error = 'Menu tidak ditemukan!';
    }
    
    header('Location: menu.php');
    exit();
}

$stmt = $pdo->query("SELECT * FROM menus ORDER BY id DESC");
$menus = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* MAROON THEME VARIABLES */
        :root {
            --maroon-primary: #800000;
            --maroon-dark: #5a0000;
            --maroon-light: #a33d3d;
            --maroon-gradient: linear-gradient(135deg, #800000 0%, #5a0000 100%);
            --maroon-gradient-reverse: linear-gradient(135deg, #5a0000 0%, #800000 100%);
            --gold-accent: #daa520;
            --gold-light: #ffd700;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --shadow-heavy: 0 20px 50px rgba(0, 0, 0, 0.7), 0 12px 35px rgba(0, 0, 0, 0.8);
            --shadow-medium: 0 15px 35px rgba(0, 0, 0, 0.5);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.2);
            --card-bg: rgba(255, 255, 255, 0.98);
            --success-bg: #d4edda;
            --error-bg: #f8d7da;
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
        
        /* MAIN CONTAINER */
        .main-container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* HEADER */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--maroon-gradient);
            padding: 25px 40px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 40px;
            border: 2px solid rgba(218, 165, 32, 0.2);
            position: relative;
            overflow: hidden;
            animation: slideDown 0.6s ease-out;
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
            animation: shine 8s infinite linear;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        .page-header h1 {
            color: var(--text-light);
            font-size: 28px;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .back-btn {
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
        }
        
        .back-btn:hover {
            background: rgba(0, 0, 0, 0.5);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            border-color: var(--gold-accent);
        }
        
        /* ALERT MESSAGES */
        .alert {
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            font-weight: 500;
            border-left: 5px solid;
            animation: slideInDown 0.5s ease-out;
            box-shadow: var(--shadow-medium);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        @keyframes slideInDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .alert-success {
            background: var(--success-bg);
            color: #155724;
            border-left-color: #28a745;
        }
        
        .alert-error {
            background: var(--error-bg);
            color: #721c24;
            border-left-color: #dc3545;
        }
        
        /* FORM CONTAINER */
        .form-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 40px;
            border: 3px solid var(--maroon-primary);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out 0.2s both;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--maroon-gradient);
        }
        
        .form-container h2 {
            color: var(--maroon-dark);
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            align-items: end;
        }
        
        @media (max-width: 1200px) {
            .form-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--maroon-dark);
            font-size: 16px;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 3px rgba(128, 0, 0, 0.2);
        }
        
        .submit-btn {
            background: var(--maroon-gradient);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 52px;
            width: 100%;
        }
        
        .submit-btn:hover {
            background: var(--maroon-gradient-reverse);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(128, 0, 0, 0.4);
        }
        
        /* TABLE CONTAINER */
        .table-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            border: 3px solid var(--maroon-primary);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out 0.4s both;
        }
        
        .table-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--maroon-gradient);
        }
        
        .table-container h2 {
            color: var(--maroon-dark);
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .table-wrapper {
            overflow-x: auto;
            border-radius: 15px;
            box-shadow: var(--shadow-light);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        
        thead {
            background: var(--maroon-gradient);
        }
        
        th {
            color: white;
            padding: 20px;
            text-align: left;
            font-weight: 600;
            font-size: 16px;
        }
        
        th:first-child {
            border-top-left-radius: 15px;
        }
        
        th:last-child {
            border-top-right-radius: 15px;
        }
        
        td {
            padding: 20px;
            border-bottom: 1px solid #eee;
            color: var(--text-dark);
            font-size: 15px;
        }
        
        tr:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            transform: translateY(-2px);
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .menu-img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid var(--maroon-light);
            transition: transform 0.3s ease;
        }
        
        .menu-img:hover {
            transform: scale(1.1);
        }
        
        .no-image {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            font-size: 12px;
            border: 2px dashed #dee2e6;
        }
        
        .harga {
            font-weight: bold;
            color: var(--maroon-dark);
            font-size: 18px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-edit {
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(66, 153, 225, 0.3);
        }
        
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(245, 101, 101, 0.3);
        }
        
        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 60px 40px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 60px;
            color: #ced4da;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 22px;
            margin-bottom: 15px;
            color: var(--maroon-light);
        }
        
        .empty-state p {
            font-size: 16px;
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
                padding: 25px;
            }
            
            .page-header h1 {
                font-size: 24px;
            }
            
            .form-container,
            .table-container {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header -->
        <div class="page-header">
            <h1><i class="fas fa-utensils"></i> Kelola menu rain's caffe</h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
        
        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Form Tambah Menu -->
        <div class="form-container">
            <h2><i class="fas fa-plus-circle"></i> Tambah Menu Baru</h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Menu</label>
                        <input type="text" 
                               name="nama" 
                               value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>" 
                               required
                               placeholder="Masukkan nama menu">
                    </div>
                    
                    <div class="form-group">
                        <label>Harga (Rp)</label>
                        <input type="number" 
                               name="harga" 
                               min="1000" 
                               step="500" 
                               value="<?php echo isset($_POST['harga']) ? $_POST['harga'] : ''; ?>" 
                               required
                               placeholder="Contoh: 25000">
                    </div>
                    
                    <div class="form-group">
                        <label>Gambar (Opsional)</label>
                        <input type="file" name="gambar" accept="image/*">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="tambah" class="submit-btn">
                            <i class="fas fa-plus"></i> Tambah Menu
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Daftar Menu -->
        <div class="table-container">
            <h2><i class="fas fa-list"></i> Daftar Menu</h2>
            
            <?php if (empty($menus)): ?>
                <div class="empty-state">
                    <i class="fas fa-utensils"></i>
                    <h3>Belum Ada Menu</h3>
                    <p>Mulai dengan menambahkan menu pertama Anda menggunakan form di atas.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Gambar</th>
                                <th>Nama Menu</th>
                                <th>Harga</th>
                                <th>Tanggal Ditambah</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menus as $index => $menu): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <?php if (!empty($menu['gambar'])): ?>
                                        <img src="assets/uploads/<?php echo htmlspecialchars($menu['gambar']); ?>" 
                                             alt="<?php echo htmlspecialchars($menu['nama']); ?>" 
                                             class="menu-img">
                                    <?php else: ?>
                                        <div class="no-image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($menu['nama']); ?></strong></td>
                                <td class="harga">Rp <?php echo number_format($menu['harga'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php 
                                    if (isset($menu['created_at']) && !empty($menu['created_at'])) {
                                        echo date('d/m/Y H:i', strtotime($menu['created_at']));
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if (file_exists('edit_menu.php')): ?>
                                        <a href="edit_menu.php?id=<?php echo $menu['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <?php endif; ?>
                                        <a href="menu.php?hapus=<?php echo $menu['id']; ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('Yakin hapus menu <?php echo htmlspecialchars($menu['nama']); ?>?')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Efek hover pada tombol
            const buttons = document.querySelectorAll('.btn-edit, .btn-delete, .submit-btn, .back-btn');
            buttons.forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Efek hover pada table row
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.1)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });
            
            // Auto focus input pertama
            const firstInput = document.querySelector('input[name="nama"]');
            if (firstInput) {
                setTimeout(() => {
                    firstInput.focus();
                }, 500);
            }
            
            // Hapus alert setelah 5 detik
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                });
            }, 5000);
            
            // Validasi harga minimal
            const hargaInput = document.querySelector('input[name="harga"]');
            if (hargaInput) {
                hargaInput.addEventListener('blur', function() {
                    if (this.value < 1000 && this.value !== '') {
                        this.value = 1000;
                    }
                });
            }
        });
    </script>
</body>
</html>