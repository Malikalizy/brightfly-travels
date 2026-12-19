/* Australia Brightfly Travel — public site interactions */
(function () {
  'use strict';

  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------------------------------------------------------- sticky header */
  const header = $('#siteHeader');
  if (header) {
    let ticking = false;
    const onScroll = () => {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(() => {
        header.classList.toggle('is-stuck', window.scrollY > 12);
        ticking = false;
      });
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------------------------------------------------------- mobile nav */
  const toggle = $('#navToggle');
  const links = $('#navLinks');
  const scrim = $('#navScrim');

  const setNav = (open) => {
    if (!toggle || !links) return;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    links.classList.toggle('is-open', open);
    document.body.classList.toggle('nav-open', open);
    if (scrim) {
      scrim.hidden = false;
      requestAnimationFrame(() => scrim.classList.toggle('is-visible', open));
      if (!open) window.setTimeout(() => { scrim.hidden = true; }, 400);
    }
  };

  if (toggle && links) {
    toggle.addEventListener('click', () => setNav(toggle.getAttribute('aria-expanded') !== 'true'));
    if (scrim) scrim.addEventListener('click', () => setNav(false));
    $$('.nav-link', links).forEach((a) => a.addEventListener('click', () => setNav(false)));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') setNav(false);
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 880) setNav(false);
    });
  }

  /* ---------------------------------------------------------- scroll reveal */
  const revealEls = $$('.reveal');
  if (revealEls.length) {
    if (reduceMotion || !('IntersectionObserver' in window)) {
      revealEls.forEach((el) => el.classList.add('is-visible'));
    } else {
      const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
      revealEls.forEach((el) => io.observe(el));
    }
  }

  /* ---------------------------------------------------------- stat count-up */
  const stats = $$('.hero-stats dt');
  if (stats.length && !reduceMotion) {
    const animate = (el) => {
      const raw = el.textContent.trim();
      const match = raw.match(/^([\d,]+)/);
      if (!match) return;
      const target = parseInt(match[1].replace(/,/g, ''), 10);
      if (!target || target < 10) return;
      const suffix = raw.slice(match[1].length);
      const start = performance.now();
      const duration = 1100;
      const tick = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * eased).toLocaleString('en-AU') + suffix;
        if (p < 1) requestAnimationFrame(tick);
      };
      el.textContent = '0' + suffix;
      requestAnimationFrame(tick);
    };
    const statIo = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          animate(entry.target);
          statIo.unobserve(entry.target);
        }
      });
    }, { threshold: 0.6 });
    stats.forEach((el) => statIo.observe(el));
  }

  /* ---------------------------------------------------------- region filter */
  const filterButtons = $$('.chip[data-filter]');
  const filterItems = $$('.filter-item');
  if (filterButtons.length && filterItems.length) {
    filterButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        filterButtons.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        const filter = btn.dataset.filter;
        let shown = 0;
        filterItems.forEach((item) => {
          const match = filter === 'all' || item.dataset.region === filter;
          item.hidden = !match;
          if (match) shown++;
        });
        const empty = $('#emptyNote');
        if (empty) empty.hidden = shown !== 0;
      });
    });
  }

  /* ---------------------------------------------------------- toast */
  let toastTimer;
  const toast = (message) => {
    const el = $('#toast');
    if (!el) return;
    el.textContent = message;
    el.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('is-visible'), 4200);
  };

  /* ---------------------------------------------------------- lead form */
  const form = $('#leadForm');
  if (form) {
    const alertBox = $('[data-alert]', form);
    const submitBtn = $('[data-submit]', form);
    const original = submitBtn ? submitBtn.innerHTML : '';

    const showAlert = (message, kind) => {
      if (!alertBox) return;
      alertBox.textContent = message;
      alertBox.className = 'form-alert is-' + kind;
      alertBox.hidden = false;
      alertBox.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
    };

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }
      if (alertBox) alertBox.hidden = true;
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> Sending…';
      }

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin',
        });
        const data = await response.json().catch(() => ({}));
        if (response.ok && data.ok) {
          form.reset();
          showAlert(data.message || 'Thank you — your details are with our team.', 'success');
          if (data.redirect) {
            window.setTimeout(() => { window.location.href = data.redirect; }, 900);
          }
        } else {
          showAlert(data.error || 'Something went wrong. Please try again or call us.', 'error');
        }
      } catch (err) {
        showAlert('Network problem — please check your connection and try again.', 'error');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = original;
        }
      }
    });
  }

  /* ---------------------------------------------------------- smooth in-page links */
  $$('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (e) => {
      const id = link.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
    });
  });
})();
