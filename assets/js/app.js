/* Tech Phone — JS cho trang khách (vanilla, không phụ thuộc jQuery) */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const BASE = document.body.dataset.base || '';
  const CSRF = document.body.dataset.csrf || '';
  const money = n => new Intl.NumberFormat('vi-VN').format(Math.round(n)) + '₫';
  window.TP = { $, $$, BASE, CSRF, money };

  /* ---- Toast ---- */
  const stack = $('#toastStack');
  const icons = { success: 'fa-circle-check', danger: 'fa-circle-exclamation', error: 'fa-circle-exclamation', warning: 'fa-triangle-exclamation', info: 'fa-circle-info' };
  function bindToast(el) {
    const close = () => { el.style.transition = 'opacity .2s'; el.style.opacity = 0; setTimeout(() => el.remove(), 200); };
    $('.btn-close', el)?.addEventListener('click', close);
    setTimeout(close, 5500);
  }
  window.TP.toast = (type, message) => {
    if (!stack) return;
    const el = document.createElement('div');
    el.className = 'toast-tp ' + type; el.setAttribute('role', 'alert');
    el.innerHTML = `<i class="fa-solid ${icons[type] || icons.info}"></i><div></div><button type="button" class="btn-close" aria-label="Đóng"></button>`;
    el.children[1].textContent = message;
    stack.appendChild(el); bindToast(el);
  };
  $$('.toast-tp').forEach(bindToast);

  /* ---- Giao diện sáng/tối ---- */
  const themeBtn = $('#themeToggle');
  const syncThemeIcon = () => {
    const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const i = $('i', themeBtn); if (i) i.className = dark ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
  };
  if (themeBtn) {
    syncThemeIcon();
    themeBtn.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-bs-theme', next);
      localStorage.setItem('theme', next); syncThemeIcon();
    });
  }

  /* ---- Lên đầu trang ---- */
  const toTop = $('#toTop');
  if (toTop) {
    addEventListener('scroll', () => toTop.classList.toggle('show', scrollY > 400), { passive: true });
    toTop.addEventListener('click', () => scrollTo({ top: 0 }));
  }

  /* ---- Xác nhận trước khi thực hiện (data-confirm) ---- */
  document.addEventListener('submit', e => {
    const msg = e.target.dataset?.confirm || e.submitter?.dataset?.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
  });
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-confirm]');
    if (a && !confirm(a.dataset.confirm)) e.preventDefault();
  });

  /* ---- Thêm vào giỏ bằng AJAX (có fallback submit thường) ---- */
  function updateCartBadge(count) {
    const link = $('a[aria-label="Giỏ hàng"]'); if (!link) return;
    let b = $('.count', link);
    if (count > 0 && !b) { b = document.createElement('span'); b.className = 'count'; link.appendChild(b); }
    if (b) { if (count > 0) b.textContent = count; else b.remove(); }
  }
  document.addEventListener('submit', async e => {
    const form = e.target.closest('form.js-add-cart');
    if (!form || e.defaultPrevented) return;
    e.preventDefault();
    const btn = $('button[type=submit], button:not([type])', form);
    if (btn) btn.disabled = true;
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
      const data = await res.json();
      if (data.login) { location.href = BASE + '/login.php'; return; }
      if (data.redirect) { location.href = data.redirect; return; }
      TP.toast(data.ok ? 'success' : 'warning', data.message);
      if (data.ok) updateCartBadge(data.count);
    } catch { form.submit(); }
    finally { if (btn) btn.disabled = false; }
  });

  /* ---- Ô số lượng ---- */
  document.addEventListener('click', e => {
    const b = e.target.closest('.qty [data-step]'); if (!b) return;
    const input = $('input', b.closest('.qty'));
    const min = +(input.min || 1), max = +(input.max || 99);
    input.value = Math.min(max, Math.max(min, (+input.value || min) + (+b.dataset.step)));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---- Hiện/ẩn mật khẩu ---- */
  document.addEventListener('click', e => {
    const b = e.target.closest('.toggle-pass'); if (!b) return;
    const input = $('input', b.parentElement);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    $('i', b).className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
  });

  /* ---- Đếm ngược Flash Sale: kết thúc lúc 23:59:59 hôm nay ---- */
  const cd = $('#countdown');
  if (cd) {
    const pad = n => String(n).padStart(2, '0');
    const tick = () => {
      const end = new Date(); end.setHours(23, 59, 59, 999);
      const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
      const v = [Math.floor(s / 3600), Math.floor(s % 3600 / 60), s % 60];
      cd.innerHTML = [['Giờ', v[0]], ['Phút', v[1]], ['Giây', v[2]]]
        .map(([l, n]) => `<div class="unit">${pad(n)}<small>${l}</small></div>`).join('<span class="sep">:</span>');
    };
    tick(); setInterval(tick, 1000);
  }

  /* ---- Thư viện ảnh sản phẩm ---- */
  $$('.gallery-thumbs button').forEach(btn => btn.addEventListener('click', () => {
    $('#mainImage').src = btn.dataset.src;
    $$('.gallery-thumbs button').forEach(b => b.classList.toggle('active', b === btn));
  }));

  /* ---- Chọn biến thể (màu / dung lượng) → cập nhật giá ---- */
  const vData = $('#variantData');
  if (vData) {
    const variants = JSON.parse(vData.textContent);
    const priceEl = $('#priceNow'), oldEl = $('#priceOld');
    const colors = () => $$('input[name=color]'), storages = () => $$('input[name=storage]');
    const sel = n => $(`input[name=${n}]:checked`)?.value ?? '';
    const refresh = () => {
      const c = sel('color'), s = sel('storage');
      // vô hiệu hoá lựa chọn không có tổ hợp tương ứng
      colors().forEach(i => i.disabled = !!s && !variants.some(v => v.color === i.value && v.storage === s));
      storages().forEach(i => i.disabled = !!c && !variants.some(v => v.storage === i.value && v.color === c));
      const hit = variants.find(v => v.color === c && v.storage === s);
      if (hit && hit.price > 0) { priceEl.textContent = money(hit.price); if (oldEl) oldEl.style.display = 'none'; }
    };
    $$('input[name=color], input[name=storage]').forEach(i => i.addEventListener('change', refresh));
    refresh();
  }

  /* ---- Mua ngay: chuyển hướng đúng sang trang thanh toán ---- */
  $$('[data-buy-now]').forEach(btn => btn.addEventListener('click', () => {
    const form = btn.closest('form'); form.querySelector('[name=action]').value = 'buy_now';
  }));
})();
