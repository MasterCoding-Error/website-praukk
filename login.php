<?php 
if ($_POST) {
  $conn = mysqli_connect("localhost", "root", "", "zidni");
  if (!$conn) { die("Koneksi gagal: " . mysqli_connect_error()); }
  $username = mysqli_real_escape_string($conn, $_POST['username']);
  $password = mysqli_real_escape_string($conn, $_POST['password']);
  $login = mysqli_query($conn, "SELECT * FROM user WHERE username = '$username' AND password = '$password'");
  
  if ($login && mysqli_num_rows($login) > 0) {
    $data_id = mysqli_fetch_assoc($login);
    session_start();
    $_SESSION['status'] = 'login';
    $_SESSION['role'] = $data_id['status'];
    $_SESSION['id'] = $data_id['id_user'];
    $_SESSION['username'] = $data_id['username'];
    $_SESSION['level'] = $data_id['status'];     
    
    if($data_id['status'] == 'pelapor') {
      $uid = $data_id['id_user'];
      $cek_p = mysqli_query($conn, "SELECT id_pelapor FROM pelapor WHERE id_user = '$uid'");
      $rp = mysqli_fetch_assoc($cek_p);
      $_SESSION['id_pelapor'] = ($rp) ? $rp['id_pelapor'] : $data_id['id_user'];
    } else {
      $_SESSION['id_pelapor'] = $data_id['id_user'];
    }
    echo "<script>alert('Login Berhasil! Selamat Datang " . $data_id['username'] . "'); window.location='index.php';</script>";
  } else {
    header("location:login.php?pesan=gagal");
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Desa Digital | Premium Access</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap');
    
    :root {
      --sky-top: #0ea5e9;
      --sky-mid: #38bdf8;
      --sky-bottom: #e0f2fe;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      margin: 0; min-height: 100vh; overflow: hidden;
      background: var(--sky-bottom);
    }

    /* --- BACKGROUND ATMOSPHERE --- */
    .viewport {
      position: fixed; inset: 0; z-index: 0;
      background: linear-gradient(to bottom, var(--sky-top), var(--sky-mid) 40%, var(--sky-bottom) 100%);
    }

    /* Sun & Ray Animation */
    .sun-container {
      position: absolute; top: 5%; left: 8%; z-index: 1;
    }
    .sun {
      width: 80px; height: 80px; background: #fbbf24; border-radius: 50%;
      box-shadow: 0 0 60px #fbbf24, 0 0 100px #fff7ed;
      animation: pulseSun 4s ease-in-out infinite alternate;
    }

    /* Moving Clouds */
    .cloud {
      position: absolute; background: white; border-radius: 50px;
      opacity: 0.8; filter: blur(10px);
      animation: drift linear infinite;
    }

    /* Birds Animation */
    .bird {
      position: absolute; color: #0c4a6e; font-size: 10px;
      animation: fly 15s linear infinite; opacity: 0.5;
    }

    /* Ground & Terrain */
    .ground {
      position: absolute; bottom: 0; width: 100%; height: 25vh;
      background: linear-gradient(to bottom, #166534, #064e3b);
      z-index: 10;
      box-shadow: inset 0 20px 40px rgba(0,0,0,0.2);
    }

    .paddy-field {
      position: absolute; inset: 0;
      background-image: radial-gradient(#ffffff22 1px, transparent 1px);
      background-size: 30px 30px;
    }

    /* Rice Swaying */
    .rice {
      position: absolute; width: 2px; height: 15px; background: #4ade80;
      transform-origin: bottom; animation: sway 3s ease-in-out infinite alternate;
    }

    /* Keyframes */
    @keyframes drift {
      from { transform: translateX(-200px); }
      to { transform: translateX(100vw); }
    }
    @keyframes fly {
      0% { left: -50px; top: 20%; transform: scale(1); }
      50% { top: 15%; }
      100% { left: 110vw; top: 25%; transform: scale(1.2); }
    }
    @keyframes pulseSun {
      from { transform: scale(1); opacity: 0.9; }
      to { transform: scale(1.1); opacity: 1; }
    }
    @keyframes sway {
      from { transform: rotate(-5deg); }
      to { transform: rotate(10deg); }
    }

    /* UI Card */
    .glass-login {
      background: rgba(255, 255, 255, 0.5);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.4);
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
      z-index: 100;
      border-radius: 40px;
    }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">

  <div class="viewport">
    <div class="sun-container"><div class="sun"></div></div>

    <div class="cloud" style="width:150px; height:40px; top:15%; animation-duration: 35s;"></div>
    <div class="cloud" style="width:200px; height:50px; top:25%; animation-duration: 50s; animation-delay: -10s;"></div>

    <div class="bird"><i class="fas fa-dove"></i></div>
    <div class="bird" style="animation-delay: 5s; animation-duration: 18s;"><i class="fas fa-dove"></i></div>

    <svg class="absolute bottom-[20%] w-full" viewBox="0 0 1440 320" style="opacity: 0.4; fill: #059669;">
      <path d="M0,224L120,202.7C240,181,480,139,720,160C960,181,1200,267,1320,309.3L1440,352L1440,320L1320,320C1200,320,960,320,720,320C480,320,240,320,120,320L0,320Z"></path>
    </svg>

    <div class="ground">
      <div class="paddy-field"></div>
      <div id="rice-container"></div>
      
      <div class="absolute -top-12 right-[20%] text-orange-900/90 z-20">
        <i class="fas fa-home text-7xl drop-shadow-lg"></i>
      </div>
      <div class="absolute -top-10 left-[15%] text-emerald-900/80 z-20">
        <i class="fas fa-tree text-6xl drop-shadow-md"></i>
      </div>
    </div>
  </div>

  <div class="glass-login w-full max-w-md p-10 relative">
    <div class="text-center mb-8">
      <div class="bg-emerald-600 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
        <i class="fas fa-leaf text-white text-2xl"></i>
      </div>
      <h2 class="text-3xl font-extrabold text-emerald-950">Desa <span class="text-emerald-600">Digital</span></h2>
      <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mt-1">Sistem Akses Terpadu</p>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
      <div class="mb-6 p-4 rounded-2xl text-xs font-bold bg-red-100 text-red-600 border border-red-200 flex items-center">
        <i class="fas fa-exclamation-circle mr-2"></i>
        <span>Login Gagal: Periksa kembali data Anda.</span>
      </div>
    <?php endif; ?>

    <form action="" method="POST" class="space-y-5">
      <div>
        <label class="text-[10px] font-bold uppercase text-emerald-900 ml-2 tracking-widest">Username</label>
        <input type="text" name="username" required class="w-full bg-white/60 border border-emerald-100 rounded-2xl py-4 px-6 outline-none focus:ring-2 focus:ring-emerald-500 transition-all font-semibold" placeholder="Nama pengguna">
      </div>

      <div>
        <label class="text-[10px] font-bold uppercase text-emerald-900 ml-2 tracking-widest">Password</label>
        <div class="relative">
          <input type="password" id="passwordInput" name="password" required class="w-full bg-white/60 border border-emerald-100 rounded-2xl py-4 px-6 outline-none focus:ring-2 focus:ring-emerald-500 transition-all font-semibold" placeholder="••••••••">
          <button type="button" id="togglePassword" class="absolute right-5 top-1/2 -translate-y-1/2 text-emerald-400">
            <i class="fas fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-4 rounded-2xl shadow-xl transition-all active:scale-95">
        MASUK KE SISTEM
      </button>
    </form>
  </div>

  <script>
    // Toggle Password
    const passwordInput = document.getElementById('passwordInput');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', () => {
      const isPass = passwordInput.type === 'password';
      passwordInput.type = isPass ? 'text' : 'password';
      eyeIcon.className = isPass ? 'fas fa-eye-slash' : 'fas fa-eye';
    });

    // Plant Rice Dynamically
    const container = document.getElementById('rice-container');
    for(let i=0; i<60; i++) {
      const rice = document.createElement('div');
      rice.className = 'rice';
      rice.style.left = Math.random() * 100 + '%';
      rice.style.bottom = Math.random() * 30 + 'px';
      rice.style.animationDelay = Math.random() * 3 + 's';
      rice.style.opacity = (Math.random() * 0.5) + 0.5;
      container.appendChild(rice);
    }
  </script>
</body>
</html>