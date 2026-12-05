/* Tech Phone — JS khu quản trị */
(() => {
  'use strict';
  const { $, $$, BASE, CSRF } = window.TP;

  /* Menu bên (mobile) */
  $('#sideToggle')?.addEventListener('click', () => $('#adminSide').classList.toggle('open'));
  document.addEventListener('click', e => {
    if (!e.target.closest('#adminSide, #sideToggle')) $('#adminSide')?.classList.remove('open');
  });

  /* Cập nhật nhanh tồn kho / flash sale bằng AJAX (trang danh sách sản phẩm) */
  async function quick(action, id, extra) {
    const body = new FormData();
    body.append('action', action); body.append('product_id', id); body.append('csrf_token', CSRF);
    Object.entries(extra).forEach(([k, v]) => body.append(k, v));
    const res = await fetch(BASE + '/actions/admin/product.php', { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } });
    return res.json();
  }
  $$('.js-stock').forEach(input => {
    input.dataset.orig = input.value;
    const save = async () => {
      if (input.value === input.dataset.orig) return;
      const data = await quick('quick_stock', input.dataset.id, { stock: input.value });
      TP.toast(data.ok ? 'success' : 'danger', data.message);
      if (data.ok) input.dataset.orig = input.value; else input.value = input.dataset.orig;
    };
    input.addEventListener('change', save);
  });

  /* Trình soạn thông số kỹ thuật: nhóm → cặp (tên, giá trị) → JSON */
  const specRoot = $('#specEditor');
  if (specRoot) {
    const out = $('#specJson');
    const kvRow = (k = '', v = '') => {
      const r = document.createElement('div'); r.className = 'kv-row';
      r.innerHTML = '<input class="form-control form-control-sm kv-k" placeholder="Thuộc tính (vd: RAM)"><input class="form-control form-control-sm kv-v" placeholder="Giá trị"><button type="button" class="btn btn-sm btn-outline-danger" aria-label="Xoá dòng"><i class="fa-solid fa-xmark"></i></button>';
      r.children[0].value = k; r.children[1].value = v;
      r.lastChild.addEventListener('click', () => r.remove());
      return r;
    };
    const block = (title = '', items = {}) => {
      const b = document.createElement('div'); b.className = 'spec-block';
      b.innerHTML = '<div class="d-flex gap-2 mb-2"><input class="form-control form-control-sm fw-semibold grp" placeholder="Tên nhóm (vd: Màn hình)"><button type="button" class="btn btn-sm btn-outline-danger rm-grp" aria-label="Xoá nhóm"><i class="fa-regular fa-trash-can"></i></button></div><div class="rows"></div><button type="button" class="btn btn-sm btn-light add-row"><i class="fa-solid fa-plus me-1"></i>Thêm thuộc tính</button>';
      $('.grp', b).value = title;
      const rows = $('.rows', b);
      Object.entries(items).forEach(([k, v]) => rows.appendChild(kvRow(k, Array.isArray(v) ? v.join(', ') : v)));
      if (!Object.keys(items).length) rows.appendChild(kvRow());
      $('.add-row', b).addEventListener('click', () => rows.appendChild(kvRow()));
      $('.rm-grp', b).addEventListener('click', () => b.remove());
      return b;
    };
    let init = {}; try { init = JSON.parse(out.value || '{}') || {}; } catch { init = {}; }
    const holder = $('#specBlocks');
    Object.entries(init).forEach(([g, items]) => holder.appendChild(block(g, items)));
    $('#addSpecGroup').addEventListener('click', () => holder.appendChild(block()));
    $('#productForm').addEventListener('submit', () => {
      const data = {};
      $$('.spec-block', holder).forEach(b => {
        const g = $('.grp', b).value.trim(); if (!g) return;
        $$('.kv-row', b).forEach(r => {
          const k = $('.kv-k', r).value.trim(), v = $('.kv-v', r).value.trim();
          if (k) (data[g] ??= {})[k] = v;
        });
      });
      out.value = JSON.stringify(data);
    });
  }

  /* Trình soạn biến thể: màu / dung lượng / giá */
  const varRoot = $('#variantRows');
  if (varRoot) {
    const out = $('#variantJson');
    const row = (v = {}) => {
      const r = document.createElement('div'); r.className = 'variant-row';
      r.innerHTML = '<input class="form-control form-control-sm v-color" placeholder="Màu sắc"><input class="form-control form-control-sm v-storage" placeholder="Dung lượng (vd: 256GB)"><input class="form-control form-control-sm v-price" type="number" min="0" step="1000" placeholder="Giá bán (₫)"><button type="button" class="btn btn-sm btn-outline-danger" aria-label="Xoá"><i class="fa-solid fa-xmark"></i></button>';
      $('.v-color', r).value = v.color || ''; $('.v-storage', r).value = v.storage || ''; $('.v-price', r).value = v.price || '';
      r.lastChild.addEventListener('click', () => r.remove());
      return r;
    };
    let init = []; try { init = JSON.parse(out.value || '[]') || []; } catch { init = []; }
    init.forEach(v => varRoot.appendChild(row(v)));
    $('#addVariant').addEventListener('click', () => varRoot.appendChild(row()));
    $('#productForm').addEventListener('submit', () => {
      out.value = JSON.stringify($$('.variant-row', varRoot).map(r => ({
        color: $('.v-color', r).value.trim(), storage: $('.v-storage', r).value.trim(), price: +$('.v-price', r).value || 0,
      })).filter(v => v.color || v.storage));
    });
  }

  /* Ảnh sản phẩm: xoá ảnh cũ, xem trước ảnh mới */
  $$('.img-tile .rm').forEach(btn => btn.addEventListener('click', () => {
    const tile = btn.closest('.img-tile');
    $('#removedImages').value = [...new Set([...($('#removedImages').value ? $('#removedImages').value.split('|') : []), tile.dataset.path])].join('|');
    tile.remove();
  }));
  $('#newImages')?.addEventListener('change', e => {
    const box = $('#newPreview'); box.innerHTML = '';
    [...e.target.files].forEach(f => {
      const t = document.createElement('div'); t.className = 'img-tile'; const i = document.createElement('img'); i.src = URL.createObjectURL(f); t.appendChild(i); box.appendChild(t);
    });
  });

  /* Tự tính giá flash sale khi nhập % giảm */
  const fs = $('#flashToggle');
  if (fs) {
    const sync = () => $('#flashPct').closest('.col-md-4').style.display = fs.checked ? '' : 'none';
    fs.addEventListener('change', sync); sync();
  }
})();
