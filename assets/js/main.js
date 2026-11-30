document.addEventListener('DOMContentLoaded', () => {

  // ===== Animasi muncul setiap kali di-scroll (turun maupun naik) =====
  const items = document.querySelectorAll('.reveal, .reveal-band');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (en.isIntersecting) {
          en.target.classList.add('show');
        } else {
          // Keluar dari layar -> disembunyikan lagi, supaya animasi diputar ulang saat terlihat kembali
          en.target.classList.remove('show');
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    items.forEach(el => io.observe(el));
  } else {
    items.forEach(el => el.classList.add('show'));
  }
  window.lokerinReady = true; // penanda: JS berhasil jalan

  // ===== Efek saat scroll: garis progres, navbar mengecil, parallax hero =====
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const bar = document.createElement('div');
  bar.className = 'scroll-progress';
  document.body.appendChild(bar);
  const hero = document.querySelector('.hero');
  let ticking = false;
  const onScroll = () => {
    const y = window.scrollY;
    const max = document.documentElement.scrollHeight - window.innerHeight;
    bar.style.transform = 'scaleX(' + (max > 0 ? y / max : 0) + ')';
    document.body.classList.toggle('scrolled', y > 40);
    if (hero && !reduce && y < window.innerHeight * 1.2) hero.style.setProperty('--sy', y);
    ticking = false;
  };
  window.addEventListener('scroll', () => {
    if (!ticking) { requestAnimationFrame(onScroll); ticking = true; }
  }, { passive: true });
  onScroll();

  // ===== Menu mobile =====
  const navToggle = document.getElementById('navToggle');
  const navMenu = document.getElementById('navMenu');
  if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => navMenu.classList.toggle('open'));
    navMenu.querySelectorAll('a').forEach(a => {
      a.addEventListener('click', () => navMenu.classList.remove('open'));
    });
  }

  // ===== Konfirmasi sebelum submit form (atribut data-confirm) =====
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => {
      if (!confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  // ===== Ikon mata: lihat / sembunyikan password =====
  document.querySelectorAll('.pw-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.querySelector('input[name="' + btn.dataset.target + '"]');
      if (!input) return;
      const tampil = input.type === 'password';
      input.type = tampil ? 'text' : 'password';
      btn.classList.toggle('on', tampil);
      btn.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Lihat password');
    });
  });

  // ===== Notifikasi hilang otomatis, atau klik untuk menutup =====
  document.querySelectorAll('.flash-wrap .alert').forEach(a => {
    a.addEventListener('click', () => { a.style.display = 'none'; });
    setTimeout(() => { a.style.display = 'none'; }, 5000);
  });

  // ===== Tandai menu aktif sesuai bagian yang sedang terlihat =====
  const sections = document.querySelectorAll('section[id]');
  const links = document.querySelectorAll('.nav-link[href*="#"]');
  if (sections.length && links.length && 'IntersectionObserver' in window) {
    const navObs = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (en.isIntersecting) {
          links.forEach(l => {
            l.classList.toggle('active', l.getAttribute('href').endsWith('#' + en.target.id));
          });
        }
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    sections.forEach(s => navObs.observe(s));
  }
});
