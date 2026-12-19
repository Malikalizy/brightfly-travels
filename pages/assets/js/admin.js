/* BrightFly admin — small interactions */
(function () {
  'use strict';
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

  /* ---------------------------------------------------------- sidebar */
  const menuBtn = $('#adminMenuBtn');
  const side = $('#adminSide');
  const scrim = $('#adminScrim');
  const setSide = (open) => {
    if (!side || !menuBtn) return;
    side.classList.toggle('is-open', open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.body.style.overflow = open ? 'hidden' : '';
    if (scrim) {
      scrim.hidden = false;
      requestAnimationFrame(() => scrim.classList.toggle('is-visible', open));
      if (!open) setTimeout(() => { scrim.hidden = true; }, 350);
    }
  };
  if (menuBtn && side) {
    menuBtn.addEventListener('click', () => setSide(menuBtn.getAttribute('aria-expanded') !== 'true'));
    if (scrim) scrim.addEventListener('click', () => setSide(false));
    $$('.admin-nav-link', side).forEach((a) => a.addEventListener('click', () => setSide(false)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setSide(false); });
  }

  /* ---------------------------------------------------------- image preview */
  $$('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
      const target = $(input.dataset.preview);
      const file = input.files && input.files[0];
      if (!target || !file) return;
      const reader = new FileReader();
      reader.onload = () => { target.src = reader.result; };
      reader.readAsDataURL(file);
    });
  });

  $$('select[data-preview]').forEach((select) => {
    select.addEventListener('change', () => {
      const target = $(select.dataset.preview);
      const option = select.options[select.selectedIndex];
      const src = option && option.dataset.src;
      if (target && src) target.src = src;
    });
  });

  /* ---------------------------------------------------------- copy buttons */
  $$('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const el = $(btn.dataset.copy);
      if (!el) return;
      try {
        await navigator.clipboard.writeText(el.textContent);
        const old = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(() => { btn.textContent = old; }, 1600);
      } catch (e) {
        const range = document.createRange();
        range.selectNodeContents(el);
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
      }
    });
  });

  /* ---------------------------------------------------------- password visibility */
  $$('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = $(btn.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
    });
  });

  /* ---------------------------------------------------------- sheet mode panels */
  const modeInputs = $$('input[name="sheet_mode"]');
  const panels = $$('.mode-panel');
  const syncPanels = () => {
    const checked = $('input[name="sheet_mode"]:checked');
    const mode = checked ? checked.value : 'off';
    panels.forEach((p) => p.classList.toggle('is-visible', p.dataset.mode === mode));
  };
  if (modeInputs.length && panels.length) {
    modeInputs.forEach((i) => i.addEventListener('change', syncPanels));
    syncPanels();
  }

  /* ---------------------------------------------------------- unsaved hint */
  const editors = $$('.editor form');
  if (editors.length) {
    let dirty = false;
    editors.forEach((form) => {
      form.addEventListener('input', () => { dirty = true; });
      form.addEventListener('submit', () => { dirty = false; });
    });
    window.addEventListener('beforeunload', (e) => {
      if (dirty) {
        e.preventDefault();
        e.returnValue = '';
      }
    });
  }

  /* ---------------------------------------------------------- flash auto-hide */
  const flash = $('.admin-flash');
  if (flash) {
    setTimeout(() => {
      flash.style.transition = 'opacity .5s, transform .5s';
      flash.style.opacity = '0';
      flash.style.transform = 'translateY(-6px)';
      setTimeout(() => flash.remove(), 520);
    }, 6000);
  }
})();
