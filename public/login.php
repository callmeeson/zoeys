<!-- file: login.html -->


  <?php
session_start();

require_once __DIR__ . '/../src/utils/csrf.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/utils/Password.php';
require_once __DIR__ . '/../src/utils/helpers.php';

// Prevent caching to ensure the "Back" button re-runs this script
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'super_admin') {
        header('Location: ' . base_url('public/admin/dashboard.php'));
        exit;
    } elseif ($_SESSION['role'] === 'staff') {
        header('Location: ' . base_url('public/staff/dashboard.php'));
        exit;
    }
    // Fallback if role is undefined or weird
    session_destroy();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Zoey's Login</title>
  <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>


  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              dark: '#0f3d1e',
              base: '#166534',
              light: '#22c55e'
            }
          }
        }
      }
    }
  </script>

  <style>
    .ball {
      position: absolute;
      border-radius: 9999px;
      pointer-events: none;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      color: #111;
      transition: transform 0.15s ease-out;
      opacity: 0.35;
    }

    .ball::before {
      content: '';
      position: absolute;
      width: 45%;
      height: 45%;
      background: white;
      border-radius: 9999px;
    }

    .ball span {
      position: relative;
      z-index: 1;
      font-size: 0.9rem;
    }
  </style>
</head>

<body class="min-h-screen overflow-hidden bg-gradient-to-br from-brand-dark via-brand-base to-brand-dark">

    <div id="toast"
     class="fixed top-5 right-5 hidden px-5 py-3 rounded-lg shadow-lg
            text-sm font-medium z-50">
</div>

  <!-- Background -->
  <div id="balls" class="absolute inset-0 -z-10"></div>

  <!-- Login -->
  <div class="relative z-10 flex items-center justify-center min-h-screen px-4">
    <div class="w-full max-w-md bg-white/5 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/10">
      <div class="p-8 space-y-6">

        <div class="flex justify-center">
          <img src="<?= base_url('logo.jpg') ?>" class="w-28 h-28 rounded-full border border-white/20 shadow-lg" />
        </div>

        <div class="text-center">
          <h1 class="text-3xl font-bold text-white">Zoey’s Billiard House</h1>
          <p class="text-green-200 text-sm">Management System</p>
        </div>

        <?php 
        require_once __DIR__ . '/../src/utils/Settings.php';
        if (Settings::get('maintenance_mode') === '1'): 
        ?>
        <div class="bg-red-500/20 border border-red-500/50 rounded-lg p-3 text-center animate-pulse">
            <h3 class="text-red-300 font-bold text-sm">⚠️ MAINTENANCE MODE ACTIVE</h3>
            <p class="text-red-200/80 text-xs mt-1">Only Super Admins can log in.</p>
        </div>
        <?php endif; ?>
        <form method="POST" action="<?= base_url('public/api/login.php') ?>" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>" />

          <div>
            <label for="username" class="block text-sm font-medium text-white">Username</label>
            <input type="text" name="username" id="username" required
              class="mt-1 w-full px-3 py-2 bg-white/10 border border-white/20 rounded-md text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-brand-light focus:border-brand-light" />
          </div>

          <div>
            <label for="password" class="block text-sm font-medium text-white">Password</label>
            <div class="relative mt-1">
              <input type="password" name="password" id="password" required
                class="w-full px-3 py-2 pr-10 bg-white/10 border border-white/20 rounded-md text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-brand-light focus:border-brand-light" />
              <button type="button" id="togglePassword"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-white/60 hover:text-white focus:outline-none">
                <!-- Eye Icon (Show) -->
                <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <!-- Eye Slash Icon (Hide) -->
                <svg id="eyeSlashIcon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
              </button>
            </div>
          </div>
<div class="flex items-center gap-2 text-sm text-white">
  <input type="checkbox" id="rememberUsername"
         class="rounded border-white/20 bg-white/10">
  <label for="rememberUsername">Remember username</label>
</div>

          <div>
           <button type="submit"
        id="loginBtn"
        class="w-full px-4 py-2 bg-brand-base hover:bg-brand-light
               text-white font-semibold rounded-md shadow-md
               focus:outline-none focus:ring-2 focus:ring-brand-light
               flex items-center justify-center gap-2">

  <svg id="spinner"
       class="hidden w-5 h-5 animate-spin text-white"
       xmlns="http://www.w3.org/2000/svg"
       fill="none" viewBox="0 0 24 24">
    <circle class="opacity-25" cx="12" cy="12" r="10"
            stroke="currentColor" stroke-width="4"></circle>
    <path class="opacity-75" fill="currentColor"
          d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z">
    </path>
  </svg>

  <span id="btnText">Log In</span>
</button>

          </div>


      </div>
    </div>
  </div>

  <!-- JS -->
  <script>
    const BALL_COLORS = {
      1: '#facc15', 2: '#2563eb', 3: '#dc2626', 4: '#7c3aed',
      5: '#f97316', 6: '#16a34a', 7: '#7c2d12', 8: '#000000',
      9: '#facc15', 10: '#2563eb', 11: '#dc2626', 12: '#7c3aed',
      13: '#f97316', 14: '#16a34a', 15: '#7c2d12'
    }

    const container = document.getElementById('balls')
    const balls = []

    for (let i = 1; i <= 15; i++) {
      const ball = document.createElement('div')
      const size = Math.random() * 50 + 45

      ball.className = 'ball'
      ball.style.width = ball.style.height = `${size}px`
      ball.style.left = `${Math.random() * 100}%`
      ball.style.top = `${Math.random() * 100}%`
      ball.style.background = BALL_COLORS[i]

      ball.innerHTML = `<span>${i}</span>`
      container.appendChild(ball)

      balls.push(ball)
    }

    window.addEventListener('mousemove', e => {
      balls.forEach(ball => {
        const r = ball.getBoundingClientRect()
        const dx = r.left + r.width / 2 - e.clientX
        const dy = r.top + r.height / 2 - e.clientY
        const dist = Math.sqrt(dx * dx + dy * dy)

        if (dist < 160) {
          ball.style.transform = `translate(${dx / dist * 30}px, ${dy / dist * 30}px)`
        } else {
          ball.style.transform = 'translate(0,0)'
        }
      })
    })
  </script>

<script>
  const params = new URLSearchParams(window.location.search)
  const error = params.get('error')

  const messages = {
    missing: 'Please enter username and password.',
    invalid: 'Invalid username or password.',
    inactive: 'Your account is inactive.',
    csrf: 'Security check failed. Please try again.'
  }

  if (error) {
    const toast = document.getElementById('toast')
    // Use predefined message or raw error text (decoded)
    toast.textContent = messages[error] || decodeURIComponent(error.replace(/\+/g, ' '))
    toast.classList.remove('hidden')

    toast.classList.add(
      'bg-red-500/90',
      'text-white'
    )

    setTimeout(() => {
      toast.classList.add('opacity-0')
    }, 3000)

    setTimeout(() => {
      toast.remove()
    }, 3500)
    
  }


  if (params.get('logged_out') === '1') {
    const toast = document.getElementById('toast')

    toast.textContent = 'Logged out successfully'
    toast.classList.remove('hidden')
    toast.classList.add(
      'bg-green-500/90',
      'text-white'
    )

    // Fade out
    setTimeout(() => {
      toast.classList.add('opacity-0')
    }, 2500)

    // Remove + clean URL
    setTimeout(() => {
      toast.remove()
      window.history.replaceState({}, document.title, window.location.pathname)
    }, 3000)
  }

/* =========================
   DISABLE BUTTON + SPINNER
========================= */
const form = document.querySelector('form')
const btn  = document.getElementById('loginBtn')
const spinner = document.getElementById('spinner')
const btnText = document.getElementById('btnText')

form.addEventListener('submit', () => {
  btn.disabled = true
  btn.classList.add('opacity-70','cursor-not-allowed')
  spinner.classList.remove('hidden')
  btnText.textContent = 'Logging in...'
})

/* =========================
   REMEMBER USERNAME
========================= */
const usernameInput = document.getElementById('username')
const rememberBox   = document.getElementById('rememberUsername')

// Load saved username
const savedUsername = localStorage.getItem('remembered_username')
if (savedUsername) {
  usernameInput.value = savedUsername
  rememberBox.checked = true
}

// Save / remove on submit
form.addEventListener('submit', () => {
  if (rememberBox.checked) {
    localStorage.setItem('remembered_username', usernameInput.value)
  } else {
    localStorage.removeItem('remembered_username')
  }
})

/* =========================
   SHOW/HIDE PASSWORD
========================= */
const passwordInput = document.getElementById('password')
const toggleBtn = document.getElementById('togglePassword')
const eyeIcon = document.getElementById('eyeIcon')
const eyeSlashIcon = document.getElementById('eyeSlashIcon')

toggleBtn.addEventListener('click', () => {
  const isPassword = passwordInput.type === 'password'
  
  // Toggle input type
  passwordInput.type = isPassword ? 'text' : 'password'
  
  // Toggle icons
  eyeIcon.classList.toggle('hidden')
  eyeSlashIcon.classList.toggle('hidden')
})
</script>



</body>
</html>
