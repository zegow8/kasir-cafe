<?php
require_once 'config/database.php';
require_once 'includes/session.php';
redirectIfLoggedIn(); // Jika sudah login, redirect ke dashboard

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi password tidak sama!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Cek username sudah ada
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'Username sudah digunakan!';
        } else {
            // Hash password dan simpan
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            
            if ($stmt->execute([$username, $hashed_password])) {
                $success = 'Registrasi berhasil! Silakan login.';
                // Kosongkan form
                $username = '';
            } else {
                $error = 'Terjadi kesalahan. Coba lagi!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Kasir Cafe NTV</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            animation: fadeIn 1s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* BACKGROUND ANIMATION */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 30%, rgba(128, 0, 0, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(218, 165, 32, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(90, 0, 0, 0.1) 0%, transparent 50%);
            animation: float 20s infinite alternate ease-in-out;
            z-index: -1;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(-30px, -20px) scale(1.1); }
            66% { transform: translate(20px, -30px) scale(0.9); }
            100% { transform: translate(-20px, 10px) scale(1.05); }
        }
        
        /* AUTH CONTAINER */
        .auth-container {
            width: 100%;
            max-width: 550px;
            animation: slideUp 0.8s ease-out 0.3s both;
        }
        
        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* AUTH BOX */
        .auth-box {
            background: var(--card-bg);
            padding: 50px 45px;
            border-radius: 30px;
            box-shadow: var(--shadow-heavy);
            border: 5px solid var(--maroon-primary);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            z-index: 1;
        }
        
        .auth-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: var(--maroon-gradient);
            z-index: 2;
        }
        
        .auth-box::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent 30%, rgba(218, 165, 32, 0.1) 50%, transparent 70%);
            animation: shine 8s infinite linear;
            z-index: -1;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }
        
        /* HEADER */
        .auth-box h1 {
            text-align: center;
            color: var(--maroon-dark);
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 40px;
            text-transform: uppercase;
            letter-spacing: 2px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            position: relative;
        }
        
        .auth-box h1::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--gold-accent);
            border-radius: 2px;
            box-shadow: 0 2px 8px rgba(218, 165, 32, 0.4);
        }
        
        /* ALERT MESSAGES */
        .alert {
            padding: 22px 30px;
            border-radius: 18px;
            margin-bottom: 35px;
            font-weight: 500;
            animation: shake 0.5s ease-out;
            box-shadow: var(--shadow-medium);
            display: flex;
            align-items: center;
            gap: 18px;
            border-left: 6px solid;
            backdrop-filter: blur(5px);
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        .alert-error {
            background: linear-gradient(135deg, rgba(248, 215, 218, 0.95) 0%, rgba(245, 198, 203, 0.95) 100%);
            color: #721c24;
            border-left-color: #dc3545;
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(212, 237, 218, 0.95) 0%, rgba(195, 230, 203, 0.95) 100%);
            color: #155724;
            border-left-color: #28a745;
        }
        
        .alert i {
            font-size: 26px;
            flex-shrink: 0;
        }
        
        /* PASSWORD STRENGTH INDICATOR */
        .password-strength {
            margin-top: 10px;
            display: none;
        }
        
        .strength-bar {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 8px;
        }
        
        .strength-fill {
            height: 100%;
            width: 0%;
            border-radius: 4px;
            transition: width 0.3s ease, background 0.3s ease;
        }
        
        .strength-text {
            font-size: 13px;
            font-weight: 500;
            color: #6c757d;
        }
        
        /* FORM GROUPS */
        .form-group {
            margin-bottom: 30px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 15px;
            font-weight: 600;
            color: var(--maroon-dark);
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .form-group label i {
            color: var(--gold-accent);
            font-size: 20px;
        }
        
        .form-group input {
            width: 100%;
            padding: 20px 25px;
            border: 3px solid #dee2e6;
            border-radius: 18px;
            font-size: 18px;
            font-weight: 500;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: white;
            color: var(--maroon-dark);
            box-shadow: var(--shadow-light);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 5px rgba(128, 0, 0, 0.2), var(--shadow-light);
            transform: translateY(-5px) scale(1.02);
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        }
        
        .form-group input::placeholder {
            color: #adb5bd;
            font-weight: 400;
        }
        
        /* PASSWORD TOGGLE */
        .password-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--maroon-light);
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 5px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }
        
        .toggle-password:hover {
            color: var(--maroon-primary);
            background: rgba(128, 0, 0, 0.1);
            transform: translateY(-50%) scale(1.1);
        }
        
        /* REGISTER BUTTON */
        .btn-primary {
            width: 100%;
            padding: 22px;
            background: var(--maroon-gradient);
            color: white;
            border: none;
            border-radius: 18px;
            font-size: 22px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(128, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.8s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-8px) scale(1.03);
            box-shadow: 0 20px 50px rgba(128, 0, 0, 0.6);
            background: var(--maroon-gradient-reverse);
            border: 3px solid var(--gold-accent);
        }
        
        .btn-primary:active {
            transform: translateY(-2px) scale(1.01);
        }
        
        .btn-primary i {
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        /* AUTH LINK */
        .auth-link {
            text-align: center;
            color: #6c757d;
            font-size: 16px;
            font-weight: 500;
            padding-top: 30px;
            border-top: 2px dashed #dee2e6;
            animation: fadeIn 1s ease-out 0.8s both;
        }
        
        .auth-link a {
            color: var(--maroon-primary);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            position: relative;
            padding: 2px 5px;
            border-radius: 4px;
        }
        
        .auth-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--gold-accent);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .auth-link a:hover {
            color: var(--maroon-dark);
        }
        
        .auth-link a:hover::after {
            transform: scaleX(1);
        }
        
        /* REQUIREMENTS LIST */
        .requirements-list {
            margin-top: 20px;
            padding: 15px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            border-left: 4px solid var(--gold-accent);
        }
        
        .requirements-list h4 {
            color: var(--maroon-dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .requirements-list ul {
            list-style: none;
            padding-left: 5px;
        }
        
        .requirements-list li {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #495057;
            font-size: 14px;
        }
        
        .requirements-list li i {
            color: var(--gold-accent);
            font-size: 12px;
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            .auth-box {
                padding: 40px 30px;
                border-radius: 25px;
            }
            
            .auth-box h1 {
                font-size: 30px;
                gap: 15px;
            }
            
            .form-group input {
                padding: 18px 20px;
                font-size: 16px;
            }
            
            .btn-primary {
                padding: 20px;
                font-size: 20px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .auth-box {
                padding: 35px 25px;
                border-radius: 20px;
            }
            
            .auth-box h1 {
                font-size: 26px;
                flex-direction: column;
                gap: 10px;
            }
            
            .auth-box h1::after {
                bottom: -10px;
            }
            
            .form-group label {
                font-size: 16px;
            }
            
            .alert {
                padding: 18px 20px;
                font-size: 14px;
            }
            
            .auth-link {
                font-size: 14px;
            }
        }
        
        /* LOADING EFFECT */
        .btn-primary.loading {
            pointer-events: none;
        }
        
        .btn-primary.loading i {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* PULSE ANIMATION FOR ATTENTION */
        @keyframes pulse {
            0%, 100% { box-shadow: 0 10px 30px rgba(128, 0, 0, 0.4); }
            50% { box-shadow: 0 10px 40px rgba(128, 0, 0, 0.7); }
        }
        
        .auth-box {
            animation: pulse 3s infinite alternate;
        }
        
        /* FLOATING PARTICLES */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -2;
        }
        
        .particle {
            position: absolute;
            background: var(--gold-accent);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
            opacity: 0.3;
        }
        
        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.3;
            }
            90% {
                opacity: 0.3;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }
        
        /* SCROLLBAR STYLING (if needed) */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--maroon-gradient);
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--maroon-dark);
        }
    </style>
</head>
<body>
    <!-- Floating Particles -->
    <div class="particles" id="particles"></div>
    
    <div class="auth-container">
        <div class="auth-box">
            <h1><i class="fas fa-user-plus fa-beat-fade"></i> RAIN'S CAFFE</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Username</label>
                    <input type="text" 
                           name="username" 
                           id="usernameInput"
                           value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" 
                           required 
                           placeholder="Masukkan username Anda"
                           autocomplete="username"
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Password</label>
                    <div class="password-wrapper">
                        <input type="password" 
                               name="password" 
                               id="passwordInput"
                               required 
                               placeholder="Masukkan password minimal 6 karakter"
                               autocomplete="new-password">
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <div class="strength-text" id="strengthText">Kekuatan password: lemah</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Konfirmasi Password</label>
                    <div class="password-wrapper">
                        <input type="password" 
                               name="confirm_password" 
                               id="confirmPasswordInput"
                               required 
                               placeholder="Ketik ulang password Anda"
                               autocomplete="new-password">
                        <button type="button" class="toggle-password" id="toggleConfirmPassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" style="margin-top: 10px; font-size: 14px;"></div>
                </div>
                
                
                <button type="submit" class="btn-primary" id="registerButton">
                    <i class="fas fa-user-plus"></i> REGISTER
                </button>
            </form>
            
            <p class="auth-link">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </p>
        </div>
    </div>

    <script>
        // Create floating particles
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 15;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // Random properties
                const size = Math.random() * 10 + 5;
                const posX = Math.random() * 100;
                const delay = Math.random() * 15;
                const duration = Math.random() * 10 + 10;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${posX}%`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.animationDuration = `${duration}s`;
                
                // Random color between maroon and gold
                const colors = ['#800000', '#5a0000', '#a33d3d', '#daa520', '#ffd700'];
                const color = colors[Math.floor(Math.random() * colors.length)];
                particle.style.background = color;
                particle.style.opacity = Math.random() * 0.2 + 0.1;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Toggle password visibility
        function setupPasswordToggle(passwordInputId, toggleButtonId) {
            const toggleBtn = document.getElementById(toggleButtonId);
            const passwordInput = document.getElementById(passwordInputId);
            
            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function() {
                    const icon = this.querySelector('i');
                    
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                        this.style.color = 'var(--maroon-primary)';
                    } else {
                        passwordInput.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                        this.style.color = 'var(--maroon-light)';
                    }
                    
                    // Animation feedback
                    this.style.transform = 'translateY(-50%) scale(1.2)';
                    setTimeout(() => {
                        this.style.transform = 'translateY(-50%) scale(1)';
                    }, 200);
                });
            }
        }
        
        // Check password strength
        function checkPasswordStrength(password) {
            let strength = 0;
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            const passwordStrength = document.getElementById('passwordStrength');
            
            if (password.length >= 6) strength += 25;
            if (password.length >= 8) strength += 15;
            if (/[A-Z]/.test(password)) strength += 20;
            if (/[0-9]/.test(password)) strength += 20;
            if (/[^A-Za-z0-9]/.test(password)) strength += 20;
            
            strength = Math.min(strength, 100);
            
            // Show/hide strength indicator
            if (password.length > 0) {
                passwordStrength.style.display = 'block';
            } else {
                passwordStrength.style.display = 'none';
                return;
            }
            
            // Update strength bar
            strengthFill.style.width = `${strength}%`;
            
            // Update colors and text based on strength
            if (strength < 40) {
                strengthFill.style.background = '#dc3545';
                strengthText.textContent = 'Kekuatan password: lemah';
                strengthText.style.color = '#dc3545';
            } else if (strength < 70) {
                strengthFill.style.background = '#ffc107';
                strengthText.textContent = 'Kekuatan password: cukup';
                strengthText.style.color = '#ffc107';
            } else {
                strengthFill.style.background = '#28a745';
                strengthText.textContent = 'Kekuatan password: kuat';
                strengthText.style.color = '#28a745';
            }
        }
        
        // Check if passwords match
        function checkPasswordMatch() {
            const password = document.getElementById('passwordInput').value;
            const confirmPassword = document.getElementById('confirmPasswordInput').value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (password === '' && confirmPassword === '') {
                matchDiv.textContent = '';
                matchDiv.style.color = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<i class="fas fa-check-circle"></i> Password cocok';
                matchDiv.style.color = '#28a745';
            } else {
                matchDiv.innerHTML = '<i class="fas fa-times-circle"></i> Password tidak cocok';
                matchDiv.style.color = '#dc3545';
            }
        }
        
        // Validate form before submission
        function validateForm() {
            const username = document.getElementById('usernameInput').value.trim();
            const password = document.getElementById('passwordInput').value;
            const confirmPassword = document.getElementById('confirmPasswordInput').value;
            
            if (username.length < 3) {
                alert('Username minimal 3 karakter!');
                return false;
            }
            
            if (password.length < 6) {
                alert('Password minimal 6 karakter!');
                return false;
            }
            
            if (password !== confirmPassword) {
                alert('Password dan konfirmasi password tidak sama!');
                return false;
            }
            
            return true;
        }
        
        // Form submission handling
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                return;
            }
            
            const submitButton = document.getElementById('registerButton');
            const originalHTML = submitButton.innerHTML;
            
            // Add loading state
            submitButton.classList.add('loading');
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses Pendaftaran...';
            submitButton.disabled = true;
            
            // Simulate loading for UX (will be overridden by actual form submission)
            setTimeout(() => {
                if (!this.checkValidity()) {
                    submitButton.classList.remove('loading');
                    submitButton.innerHTML = originalHTML;
                    submitButton.disabled = false;
                }
            }, 3000);
        });
        
        // Input focus effects
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-5px)';
                this.style.boxShadow = '0 0 0 5px rgba(128, 0, 0, 0.1), 0 5px 15px rgba(0, 0, 0, 0.1)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
                this.style.boxShadow = 'var(--shadow-light)';
            });
        });
        
        // Real-time password strength checking
        document.getElementById('passwordInput').addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });
        
        // Real-time password match checking
        document.getElementById('confirmPasswordInput').addEventListener('input', function() {
            checkPasswordMatch();
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + Enter to submit
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('registerForm').submit();
            }
        });
        
        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            setupPasswordToggle('passwordInput', 'togglePassword');
            setupPasswordToggle('confirmPasswordInput', 'toggleConfirmPassword');
            
            // Auto focus username if empty
            const usernameInput = document.getElementById('usernameInput');
            if (usernameInput && !usernameInput.value.trim()) {
                setTimeout(() => {
                    usernameInput.focus();
                }, 500);
            }
            
            // Add interactive effects
            const authBox = document.querySelector('.auth-box');
            authBox.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
                this.style.boxShadow = '0 30px 70px rgba(0, 0, 0, 0.9)';
            });
            
            authBox.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.style.boxShadow = 'var(--shadow-heavy)';
            });
            
            // Add ripple effect to button
            const registerBtn = document.getElementById('registerButton');
            registerBtn.addEventListener('click', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const ripple = document.createElement('span');
                ripple.style.position = 'absolute';
                ripple.style.background = 'rgba(255, 255, 255, 0.5)';
                ripple.style.borderRadius = '50%';
                ripple.style.transform = 'scale(0)';
                ripple.style.animation = 'ripple 0.6s linear';
                ripple.style.left = `${x}px`;
                ripple.style.top = `${y}px`;
                ripple.style.width = '100px';
                ripple.style.height = '100px';
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
            
            // Add CSS for ripple
            const style = document.createElement('style');
            style.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>