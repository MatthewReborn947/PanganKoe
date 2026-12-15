/* PanganKoe — app.js: interaksi UI ringan (tanpa mengubah logika aplikasi). */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Efek elevasi header saat scroll
  const header = document.querySelector('.site-header');
  if (header) {
    const syncHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
  }

  // 2. Toggle menu navigasi di layar kecil
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.querySelector('.navbar1');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // 3. Tombol tutup untuk pesan flash
  document.querySelectorAll('.flash').forEach((el) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'flash-close';
    btn.setAttribute('aria-label', 'Tutup notifikasi');
    btn.innerHTML = '&times;';
    btn.addEventListener('click', () => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(-6px)';
      el.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
      setTimeout(() => el.remove(), 220);
    });
    el.appendChild(btn);
  });
});
