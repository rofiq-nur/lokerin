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

  // ===== Konfirmasi sebelum submit form (modal tengah warna gradasi) =====
  const confirmForms = document.querySelectorAll('form[data-confirm]');
  if (confirmForms.length) {
    const confirmBackdrop = document.createElement('div');
    confirmBackdrop.className = 'confirm-backdrop';
    confirmBackdrop.innerHTML =
      '<div class="confirm-card" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">' +
        '<div class="confirm-icon" aria-hidden="true">' +
          '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>' +
        '</div>' +
        '<h3 class="confirm-title" id="confirmTitle">Konfirmasi</h3>' +
        '<p class="confirm-message" id="confirmMessage"></p>' +
        '<div class="confirm-actions">' +
          '<button type="button" class="confirm-btn confirm-btn-cancel" id="confirmCancel">Batalkan</button>' +
          '<button type="button" class="confirm-btn confirm-btn-ok" id="confirmOk">Ya</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(confirmBackdrop);

    const titleEl = document.getElementById('confirmTitle');
    const msgEl = document.getElementById('confirmMessage');
    const cancelBtn = document.getElementById('confirmCancel');
    const okBtn = document.getElementById('confirmOk');
    let pendingForm = null;

    const closeConfirm = () => {
      confirmBackdrop.classList.remove('open');
      pendingForm = null;
    };

    cancelBtn.addEventListener('click', closeConfirm);
    confirmBackdrop.addEventListener('click', e => { if (e.target === confirmBackdrop) closeConfirm(); });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && confirmBackdrop.classList.contains('open')) closeConfirm();
    });

    okBtn.addEventListener('click', () => {
      if (!pendingForm) return;
      const formToSubmit = pendingForm;
      pendingForm = null;
      confirmBackdrop.classList.remove('open');
      formToSubmit.dataset.confirmed = '1';
      formToSubmit.submit();
    });

    confirmForms.forEach(form => {
      form.addEventListener('submit', e => {
        if (form.dataset.confirmed === '1') {
          delete form.dataset.confirmed;
          return;
        }
        e.preventDefault();
        pendingForm = form;
        titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi';
        msgEl.textContent = form.dataset.confirm || 'Lanjutkan tindakan ini?';
        cancelBtn.textContent = form.dataset.confirmCancel || 'Batalkan';
        okBtn.textContent = form.dataset.confirmOk || 'Lanjutkan';
        confirmBackdrop.classList.add('open');
        okBtn.focus();
      });
    });
  }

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

  // ===== Notifikasi toast: animasi keluar halus, jeda saat hover, atau klik tombol tutup =====
  document.querySelectorAll('.flash-wrap .flash-toast').forEach(toast => {
    const closeToast = () => {
      if (toast.classList.contains('is-leaving')) return;
      toast.classList.add('is-leaving');
      setTimeout(() => {
        const wrap = toast.closest('.flash-wrap');
        if (wrap) wrap.remove();
        else toast.remove();
      }, 240);
    };

    const closeBtn = toast.querySelector('.flash-toast-close');
    if (closeBtn) closeBtn.addEventListener('click', closeToast);

    const barEl = toast.querySelector('.flash-toast-bar');
    if (barEl) {
      barEl.addEventListener('animationend', closeToast);
    } else {
      setTimeout(closeToast, 4800);
    }
  });

  document.querySelectorAll('.flash-wrap .alert').forEach(a => {
    a.addEventListener('click', () => { a.style.display = 'none'; });
    setTimeout(() => { a.style.display = 'none'; }, 5000);
  });

  // ===== Sidebar App Shell (collapse desktop & drawer mobile) =====
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');
  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
      if (window.innerWidth <= 800) {
        document.body.classList.toggle('sidebar-open');
      } else {
        document.body.classList.toggle('sidebar-collapsed');
      }
    });
  }
  if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
  }

  // ===== Modal Detail Loker =====
  const detailBtns = document.querySelectorAll('[data-loker-detail]');
  if (detailBtns.length) {
    const backdrop = document.createElement('div');
    backdrop.className = 'loker-modal-backdrop';
    backdrop.innerHTML =
      '<div class="loker-modal" role="dialog" aria-modal="true">' +
        '<div class="loker-modal-head">' +
          '<h3 id="modalLokerTitle">Detail Loker</h3>' +
          '<button type="button" class="loker-modal-close" aria-label="Tutup">&times;</button>' +
        '</div>' +
        '<div class="loker-modal-body">' +
          '<div class="loker-detail-row"><span class="muted">Nomor Loker</span><strong id="mNomor">-</strong></div>' +
          '<div class="loker-detail-row"><span class="muted">Status</span><strong id="mStatus">-</strong></div>' +
          '<div class="loker-detail-row" id="mPeminjamRow"><span class="muted">Peminjam</span><strong id="mPeminjam">-</strong></div>' +
          '<div class="loker-detail-row" id="mTanggalRow"><span class="muted">Tanggal Pinjam</span><strong id="mTanggal">-</strong></div>' +
          '<div class="loker-detail-row"><span class="muted">Keterangan</span><span id="mKet">-</span></div>' +
        '</div>' +
      '</div>';
    document.body.appendChild(backdrop);

    const closeModal = () => backdrop.classList.remove('open');
    backdrop.querySelector('.loker-modal-close').addEventListener('click', closeModal);
    backdrop.addEventListener('click', e => { if (e.target === backdrop) closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    detailBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        document.getElementById('modalLokerTitle').textContent = 'Detail Loker ' + (btn.dataset.nomor || '');
        document.getElementById('mNomor').textContent = btn.dataset.nomor || '-';
        document.getElementById('mStatus').textContent = btn.dataset.status || '-';
        const peminjam = btn.dataset.peminjam || '';
        const tanggal = btn.dataset.tanggal || '';
        document.getElementById('mPeminjamRow').style.display = peminjam ? 'flex' : 'none';
        document.getElementById('mTanggalRow').style.display = tanggal ? 'flex' : 'none';
        document.getElementById('mPeminjam').textContent = peminjam;
        document.getElementById('mTanggal').textContent = tanggal;
        document.getElementById('mKet').textContent = btn.dataset.ket || '-';
        backdrop.classList.add('open');
      });
    });
  }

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
