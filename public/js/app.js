// تفاعلات بسيطة بدون مكتبات
(() => {
  // فتح النوافذ: <button data-open="payDialog" data-fill='{"name":"..."}'>
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (opener) {
      const dialog = document.getElementById(opener.dataset.open);
      if (!dialog) return;
      fill(dialog, opener.dataset.fill ? JSON.parse(opener.dataset.fill) : {});
      dialog.showModal();
      return;
    }

    const closer = e.target.closest('[data-close]');
    if (closer) closer.closest('dialog')?.close();
  });

  // إغلاق النافذة عند الضغط خارجها
  document.querySelectorAll('dialog').forEach((d) => {
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
  });

  // تعبئة بيانات النافذة
  function fill(dialog, data) {
    if (data.action) dialog.querySelector('form')?.setAttribute('action', data.action);
    dialog.querySelectorAll('[data-text]').forEach((el) => {
      if (data[el.dataset.text] !== undefined) el.textContent = data[el.dataset.text];
    });
    dialog.querySelectorAll('[data-value]').forEach((el) => {
      if (data[el.dataset.value] !== undefined) el.value = data[el.dataset.value];
    });
    dialog.querySelectorAll('[data-max]').forEach((el) => {
      if (data[el.dataset.max] !== undefined) el.max = data[el.dataset.max];
    });
    dialog.dispatchEvent(new CustomEvent('fill', { detail: data }));
  }

  // بحث فوري في القوائم: <input data-filter="#members">
  document.querySelectorAll('[data-filter]').forEach((input) => {
    const list = document.querySelector(input.dataset.filter);
    input.addEventListener('input', () => {
      const q = input.value.trim().toLowerCase();
      list.querySelectorAll('[data-search]').forEach((row) => {
        row.hidden = q && !row.dataset.search.toLowerCase().includes(q);
      });
    });
  });

  // زر «تصفية» يفتح ويغلق لوحة الفلاتر في الهاتف
  document.querySelectorAll('.filter-toggle').forEach((btn) => {
    const wrap = btn.closest('.filter-wrap');
    btn.addEventListener('click', () => {
      const open = wrap.classList.toggle('open');
      btn.setAttribute('aria-expanded', open);
    });
  });

  // إرسال النموذج تلقائياً عند تغيير القائمة
  document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.form.submit());
  });

  // تأكيد قبل الإرسال
  // نافذة تأكيد بتصميم المنظومة بدل نافذة المتصفح
  // الرسالة تقبل أسماء الحقول بين {} مثل {paid_amount} فتُستبدل بقيمتها
  const askBox = document.createElement('dialog');
  askBox.className = 'ask';
  askBox.innerHTML =
    '<div class="ask-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg></div>' +
    '<h3 class="ask-title"></h3><p class="ask-text"></p>' +
    '<div class="ask-acts"><button type="button" class="btn btn-ghost" value="no">إلغاء</button><button type="button" class="btn btn-primary" value="yes">نعم، متأكد</button></div>';
  document.body.appendChild(askBox);
  let askResolve = null;
  askBox.querySelectorAll('button').forEach((b) => b.addEventListener('click', () => {
    askBox.close();
    if (askResolve) askResolve(b.value === 'yes');
    askResolve = null;
  }));
  askBox.addEventListener('cancel', () => { if (askResolve) askResolve(false); askResolve = null; });
  askBox.addEventListener('click', (e) => { if (e.target === askBox) askBox.querySelector('[value=no]').click(); });

  const ask = (title, text) => new Promise((resolve) => {
    askBox.querySelector('.ask-title').textContent = title;
    askBox.querySelector('.ask-text').textContent = text || '';
    askBox.querySelector('.ask-text').hidden = !text;
    askResolve = resolve;
    askBox.showModal();
    askBox.querySelector('[value=yes]').focus();
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (form.dataset.confirmed) { delete form.dataset.confirmed; return; }
      e.preventDefault();
      const fill = (t) => (t || '').replace(/\{(\w+)\}/g, (_, n) => (form.elements[n] ? form.elements[n].value : ''));
      ask(fill(form.dataset.confirm), fill(form.dataset.confirmText)).then((ok) => {
        if (!ok) return;
        form.dataset.confirmed = '1';
        form.requestSubmit();
      });
    });
  });

  // منع الإرسال المزدوج
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      setTimeout(() => form.querySelectorAll('button[type=submit]').forEach((b) => (b.disabled = true)), 0);
    });
  });

  // مشاركة: قائمة مشاركة الهاتف إن وجدت، وإلا واتساب
  window.shareLink = (url, text) => {
    if (navigator.share) {
      const data = { text };
      if (url) data.url = url;
      navigator.share(data).catch(() => {});
    } else {
      window.open('https://wa.me/?text=' + encodeURIComponent(url ? text + '\n' + url : text), '_blank');
    }
  };
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-share]');
    if (btn) window.shareLink(btn.dataset.share, btn.dataset.text || '');
  });


  // ===== القائمة المتفتحة =====
  const fab = document.getElementById('fab');
  const bloom = document.getElementById('bloom');
  if (fab && bloom) {
    const setMenu = (open) => {
      document.body.classList.toggle('menu-open', open);
      fab.setAttribute('aria-expanded', String(open));
      bloom.setAttribute('aria-hidden', String(!open));
      bloom.inert = !open;
    };
    bloom.inert = true;
    fab.addEventListener('click', () => setMenu(!document.body.classList.contains('menu-open')));
    bloom.addEventListener('click', (e) => { if (e.target === bloom) setMenu(false); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && document.body.classList.contains('menu-open')) { setMenu(false); fab.focus(); }
    });
  }

  // ===== عارض ألبوم العائلة =====
  const lightbox = document.getElementById('lightbox');
  if (lightbox) {
    const photos = JSON.parse(lightbox.dataset.photos || '[]');
    const img = lightbox.querySelector('img');
    const count = lightbox.querySelector('[data-lb-count]');
    let at = 0;
    const show = (n) => {
      if (!photos.length) return;
      at = (n + photos.length) % photos.length;
      img.src = photos[at];
      if (count) count.textContent = (at + 1) + ' / ' + photos.length;
    };
    document.addEventListener('click', (e) => {
      const opener = e.target.closest('[data-gallery]');
      if (opener) { show(+opener.dataset.gallery || 0); lightbox.showModal(); return; }
      const nav = e.target.closest('[data-lb]');
      if (nav) show(at + (+nav.dataset.lb));
    });
    lightbox.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') show(at + 1);
      if (e.key === 'ArrowRight') show(at - 1);
    });
    let x0 = null;
    lightbox.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    lightbox.addEventListener('touchend', (e) => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) show(at + (dx > 0 ? 1 : -1));
      x0 = null;
    });
  }

  // فتح نافذة من الرابط: ?open=memberDialog
  const openId = new URLSearchParams(location.search).get('open');
  if (openId) {
    const opener = document.querySelector('[data-open="' + CSS.escape(openId) + '"]');
    if (opener) opener.click();
    else document.getElementById(openId)?.showModal?.();
  }

  // إخفاء رسائل النجاح تلقائياً
  setTimeout(() => document.querySelectorAll('.flash.ok').forEach((f) => f.remove()), 5000);
})();
