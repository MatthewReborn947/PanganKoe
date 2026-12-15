<?php
// Halaman utama (landing). Tamu melihat landing; user login diarahkan ke dashboard.
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { redirect('dashboard.php'); }
$title = 'Makan Sehat, Hemat, Terencana';
$css = ['home.css'];
include __DIR__ . '/includes/header.php';
?>
    
      <section class="hero-section-1 container">
        <div class="hero-copy">
          <h1 class="hero-title">
            <span class="header1">Penuhi Kebutuhan Harianmu</span>
            <span class="header2">Dengan Mudah!</span>
          </h1>

          <p class="subheader1">
            PanganKoe membantu anda untuk menentukan jadwal menu harian, bahkan
            sampai mingguan sesuai dengan budget yang telah Anda sesuaikan. Juga
            membantu menyesuaikan kebutuhan makan yang anda butuhkan, sesuai
            dengan kebutuhan badan Anda.
          </p>

          <a class="signup-button" href="<?= url('register.php') ?>">Sign Up</a>

          <div class="hero-stats">
            <div class="stat-item">
              <span class="stat-number">1000+</span>
              <span class="stat-label">Pengguna</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">500+</span>
              <span class="stat-label">Menu Sehat</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">100+</span>
              <span class="stat-label">UMKM Lokal</span>
            </div>
          </div>
        </div>

        <div class="hero-art mascot-stage">
          <img class="hero-image-1"
           src="<?= url('assets/img/mascot.png') ?>"
           alt="Maskot PanganKoe, anak bertopi daun yang memegang ponsel"
           width="1254" height="1254">
        </div>
      </section>

      <section class="card-container-1 container">
        <div class="inside-container-1">
          <article class="card card1">
            <span class="card-image" aria-hidden="true">
              <svg viewBox="0 0 48 48" width="34" height="34" fill="none">
                <circle cx="24" cy="24" r="19" stroke="currentColor" stroke-width="3.5"/>
                <text x="24" y="29.5" text-anchor="middle" font-family="Poppins, system-ui, sans-serif"
                  font-size="17" font-weight="700" fill="currentColor">Rp</text>
              </svg>
            </span>
            <h2 class="card-text">Makan Sesuai Budget</h2>
            <p class="card-desc">Atur menu harian sampai mingguan sesuai anggaran belanjamu.</p>
          </article>

          <article class="card card2">
            <span class="card-image" aria-hidden="true">
              <svg viewBox="0 0 48 48" width="34" height="34" fill="none"
                stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 39C8 19 20 8 40 8C41 28 31 41 9 39Z"/>
                <path d="M9 39L28 20"/>
              </svg>
            </span>
            <h2 class="card-text">Sehat dan Bergizi</h2>
            <p class="card-desc">Menu disesuaikan dengan kebutuhan makan tubuhmu.</p>
          </article>
        </div>
      </section>

      <section class="how-it-works container" id="how">
        <h2 class="how-title">Bagaimana Caranya?</h2>
        <div class="steps-container">
          <article class="step">
            <span class="step-number">1</span>
            <span class="step-icon" aria-hidden="true">
              <svg viewBox="0 0 48 48" width="34" height="34" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="24" cy="16" r="8"/>
                <path d="M8 42c0-9 7-16 16-16s16 7 16 16"/>
              </svg>
            </span>
            <h3 class="step-title">Daftar Akun</h3>
            <p class="step-desc">Buat akun gratis dalam hitungan detik.</p>
          </article>
          <div class="step-connector" aria-hidden="true"></div>
          <article class="step">
            <span class="step-number">2</span>
            <span class="step-icon" aria-hidden="true">
              <svg viewBox="0 0 48 48" width="34" height="34" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <rect x="6" y="8" width="36" height="32" rx="4"/>
                <line x1="6" y1="18" x2="42" y2="18"/>
                <line x1="18" y1="8" x2="18" y2="18"/>
                <line x1="30" y1="8" x2="30" y2="18"/>
              </svg>
            </span>
            <h3 class="step-title">Atur Menu</h3>
            <p class="step-desc">Rencanakan menu harian sesuai kebutuhan gizi dan budgetmu.</p>
          </article>
          <div class="step-connector" aria-hidden="true"></div>
          <article class="step">
            <span class="step-number">3</span>
            <span class="step-icon" aria-hidden="true">
              <svg viewBox="0 0 48 48" width="34" height="34" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 44l-4-4H8a4 4 0 01-4-4V10a4 4 0 014-4h32a4 4 0 014 4v26a4 4 0 01-4 4h-2l-4 4"/>
                <circle cx="16" cy="24" r="3"/>
                <circle cx="32" cy="24" r="3"/>
                <path d="M18 32c2 3 10 3 12 0"/>
              </svg>
            </span>
            <h3 class="step-title">Belanja Hemat</h3>
            <p class="step-desc">Dapatkan daftar belanja hemat dan temukan UMKM lokal terdekat.</p>
          </article>
        </div>
      </section>

      <section class="aboutus-container container" id="about">
        <div class="aboutus-container-1">
          <div class="aboutus-description">
            <h2 class="aboutus-header">About Us</h2>

            <p class="aboutus-desc-1">
              PanganKoe hadir sebagai solusi digital untuk membantu masyarakat merencanakan
              makanan yang lebih bergizi, mengelola anggaran belanja dengan lebih bijak, dan
              menemukan UMKM pangan lokal dengan mudah.
            </p>

            <p class="aboutus-desc-1">
              Melalui fitur Smart Meal Planner, Grocery Calculator, dan UMKM Connector, kami
              mengintegrasikan perencanaan menu, pengelolaan kebutuhan bahan makanan, serta
              akses ke usaha kuliner lokal dalam satu platform yang praktis dan mudah digunakan.
            </p>

            <ul class="feature-chips" aria-label="Fitur PanganKoe">
              <li>Smart Meal Planner</li>
              <li>Grocery Calculator</li>
              <li>UMKM Connector</li>
            </ul>

            <p class="aboutus-desc-1">
              Kami percaya bahwa makanan bergizi seharusnya dapat diakses oleh semua orang
              tanpa harus mengorbankan anggaran. Karena itu, PanganKoe berkomitmen untuk
              mendukung kebiasaan makan yang lebih baik, mengurangi pemborosan makanan, dan
              membuka peluang bagi UMKM lokal untuk berkembang melalui teknologi digital.
            </p>
          </div>

          <figure class="aboutus-img">
            <img class="aboutus-image"
             src="<?= url('assets/img/family-meal.png') ?>"
             alt="Keluarga tersenyum menikmati makan bersama dengan menu yang sudah direncanakan"
             width="1536" height="1024" loading="lazy">
          </figure>
        </div>
      </section>
    
</main>
    <footer class="site-footer">
      <div class="footer-inner container">
        <div class="footer-brand">
          <div class="footer-logo-row">
            <p class="text-footer-1">Pangan</p>
            <p class="text-footer-2">Koe</p>
          </div>
          <p class="footer-tagline">Solusi digital untuk makan sehat dan hemat.</p>
        </div>
        <div class="footer-links">
          <h3 class="footer-heading">Menu</h3>
          <a href="<?= url('index.php') ?>" class="footer-link">Home</a>
          <a href="<?= url('register.php') ?>" class="footer-link">Registration</a>
          <a href="<?= url('login.php') ?>" class="footer-link">Sign In</a>
          <a href="#about" class="footer-link">About Us</a>
        </div>
        <div class="footer-social">
          <h3 class="footer-heading">Ikuti Kami</h3>
          <div class="social-icons">
            <a href="#" class="social-link" aria-label="Instagram">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="2" width="20" height="20" rx="5"/>
                <circle cx="12" cy="12" r="5"/>
                <circle cx="17.5" cy="6.5" r="1.5" fill="currentColor" stroke="none"/>
              </svg>
            </a>
            <a href="#" class="social-link" aria-label="Twitter/X">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
              </svg>
            </a>
            <a href="#" class="social-link" aria-label="Email">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="4" width="20" height="16" rx="3"/>
                <polyline points="22,7 12,13 2,7"/>
              </svg>
            </a>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <p class="text-footer-3">© 2024 PanganKoe. All Rights Reserved</p>
      </div>
    </footer>
<script src="<?= url('assets/js/home.js') ?>"></script>
</body>
</html>
