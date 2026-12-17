<div id="asConfirmModal" class="as-confirm-overlay" aria-hidden="true">
    <div class="as-confirm-backdrop" data-confirm-cancel></div>
    <div class="as-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="asConfirmTitle" aria-describedby="asConfirmMessage" data-variant="danger">
        <div class="as-confirm-icon-wrap" aria-hidden="true">
            <i class="fa-solid fa-triangle-exclamation" id="asConfirmIcon"></i>
        </div>
        <h3 id="asConfirmTitle" class="as-confirm-title">Konfirmasi</h3>
        <p id="asConfirmMessage" class="as-confirm-message">Apakah kamu yakin ingin melanjutkan?</p>
        <div class="as-confirm-actions">
            <button type="button" class="as-confirm-btn as-confirm-btn-cancel" data-confirm-cancel id="asConfirmCancel">
                Batal
            </button>
            <button type="button" class="as-confirm-btn as-confirm-btn-ok" id="asConfirmOk">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

<style>
.as-confirm-overlay{position:fixed;inset:0;z-index:13000;display:none;align-items:center;justify-content:center;padding:20px}
.as-confirm-overlay.is-open{display:flex}
.as-confirm-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.45);opacity:0;transition:opacity .22s ease}
.as-confirm-overlay.is-open .as-confirm-backdrop{opacity:1}
.as-confirm-dialog{position:relative;width:min(100%,430px);background:#fff;border-radius:22px;box-shadow:0 20px 60px rgba(15,23,42,.18),0 4px 18px rgba(15,23,42,.08);padding:28px 28px 24px;text-align:center;transform:translateY(10px) scale(.98);opacity:0;transition:transform .22s ease,opacity .22s ease}
.as-confirm-overlay.is-open .as-confirm-dialog{transform:translateY(0) scale(1);opacity:1}
.as-confirm-icon-wrap{width:58px;height:58px;margin:2px auto 16px;border-radius:999px;display:flex;align-items:center;justify-content:center;font-size:22px}
.as-confirm-dialog[data-variant="danger"] .as-confirm-icon-wrap{background:#FEEAEA;color:#DC2626}
.as-confirm-dialog[data-variant="success"] .as-confirm-icon-wrap{background:#E7F8EE;color:#0B8A43}
.as-confirm-dialog[data-variant="neutral"] .as-confirm-icon-wrap{background:#EEF2F6;color:#475569}
.as-confirm-title{margin:0 0 10px;font-size:21px;line-height:1.25;font-weight:800;color:#162A1D;letter-spacing:-.01em}
.as-confirm-message{margin:0 auto 22px;max-width:340px;font-size:14px;line-height:1.65;color:#6B7C72;white-space:pre-line}
.as-confirm-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0}
.as-confirm-btn{min-height:46px;border-radius:12px;padding:10px 16px;font-size:14px;font-weight:700;font-family:inherit;display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer;transition:background .18s ease,border-color .18s ease,transform .18s ease,box-shadow .18s ease,opacity .18s ease}
.as-confirm-btn:active{transform:translateY(1px)}
.as-confirm-btn:focus-visible{outline:2px solid #86EFAC;outline-offset:2px}
.as-confirm-btn-cancel{background:#fff;border:1px solid #B7D8C7;color:#166534}
.as-confirm-btn-cancel:hover{background:#F3FAF6;border-color:#8FC5A8}
.as-confirm-btn-ok{border:1px solid transparent;color:#fff}
.as-confirm-dialog[data-variant="danger"] .as-confirm-btn-ok{background:#DC2626;border-color:#DC2626;box-shadow:0 8px 18px rgba(220,38,38,.18)}
.as-confirm-dialog[data-variant="danger"] .as-confirm-btn-ok:hover{background:#C81E1E;border-color:#C81E1E}
.as-confirm-dialog[data-variant="success"] .as-confirm-btn-ok{background:linear-gradient(135deg,#0baa50,#07833c);border-color:#07833c;box-shadow:0 8px 18px rgba(8,145,63,.18)}
.as-confirm-dialog[data-variant="success"] .as-confirm-btn-ok:hover{background:linear-gradient(135deg,#099a48,#067335)}
.as-confirm-dialog[data-variant="neutral"] .as-confirm-btn-ok{background:#475569;border-color:#475569;box-shadow:0 8px 18px rgba(71,85,105,.18)}
.as-confirm-dialog[data-variant="neutral"] .as-confirm-btn-ok:hover{background:#334155;border-color:#334155}
@media (max-width:480px){
  .as-confirm-overlay{padding:16px}
  .as-confirm-dialog{padding:24px 20px 20px;border-radius:20px}
  .as-confirm-title{font-size:19px}
  .as-confirm-actions{grid-template-columns:1fr}
  .as-confirm-btn-cancel{order:2}
  .as-confirm-btn-ok{order:1}
}
</style>

<script>
(function () {
  if (window.__asConfirmModalInit) return;
  window.__asConfirmModalInit = true;

  var modal = document.getElementById('asConfirmModal');
  if (!modal) return;

  var dialog = modal.querySelector('.as-confirm-dialog');
  var iconEl = document.getElementById('asConfirmIcon');
  var titleEl = document.getElementById('asConfirmTitle');
  var messageEl = document.getElementById('asConfirmMessage');
  var okBtn = document.getElementById('asConfirmOk');
  var cancelBtn = document.getElementById('asConfirmCancel');
  var resolver = null;
  var lastFocus = null;
  var defaults = {
    danger: { title: 'Konfirmasi Hapus', icon: 'fa-solid fa-triangle-exclamation', ok: 'Ya, Hapus' },
    success: { title: 'Konfirmasi', icon: 'fa-solid fa-circle-check', ok: 'Ya, Lanjutkan' },
    neutral: { title: 'Konfirmasi', icon: 'fa-solid fa-circle-question', ok: 'Ya, Lanjutkan' }
  };

  function closeModal() {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (lastFocus && typeof lastFocus.focus === 'function') {
      lastFocus.focus({ preventScroll: true });
    }
  }

  function resolve(value) {
    if (!resolver) return;
    var fn = resolver;
    resolver = null;
    closeModal();
    fn(value);
  }

  window.asConfirm = function (options) {
    options = (typeof options === 'string') ? { message: options } : (options || {});
    var variant = ['danger', 'success', 'neutral'].indexOf(options.variant) !== -1 ? options.variant : 'danger';
    var preset = defaults[variant];
    dialog.setAttribute('data-variant', variant);
    if (iconEl) iconEl.className = options.icon || preset.icon;
    if (titleEl) titleEl.textContent = options.title || preset.title;
    if (messageEl) messageEl.textContent = options.message || 'Apakah kamu yakin ingin melanjutkan?';
    if (okBtn) okBtn.textContent = options.confirmText || preset.ok;
    if (cancelBtn) cancelBtn.textContent = options.cancelText || 'Batal';

    lastFocus = document.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    if (cancelBtn) cancelBtn.focus({ preventScroll: true });

    return new Promise(function (resolveFn) {
      resolver = resolveFn;
    });
  };

  function readOptions(el) {
    return {
      message: el.getAttribute('data-confirm') || '',
      title: el.getAttribute('data-confirm-title') || '',
      confirmText: el.getAttribute('data-confirm-button') || '',
      cancelText: el.getAttribute('data-confirm-cancel-text') || '',
      variant: el.getAttribute('data-confirm-variant') || 'danger',
      icon: el.getAttribute('data-confirm-icon') || ''
    };
  }

  okBtn && okBtn.addEventListener('click', function () { resolve(true); });
  cancelBtn && cancelBtn.addEventListener('click', function () { resolve(false); });
  modal.addEventListener('click', function (e) {
    if (e.target.closest('[data-confirm-cancel]')) {
      e.preventDefault();
      resolve(false);
    }
  });
  document.addEventListener('keydown', function (e) {
    if (resolver && e.key === 'Escape') {
      e.preventDefault();
      resolve(false);
    }
  });

  // Form dengan atribut data-confirm.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
    if (form.dataset.asConfirmBypass === '1') {
      delete form.dataset.asConfirmBypass;
      return;
    }
    if (e.defaultPrevented) return;
    e.preventDefault();
    var submitter = e.submitter || null;
    window.asConfirm(readOptions(form)).then(function (ok) {
      if (!ok || !form.isConnected) return;
      form.dataset.asConfirmBypass = '1';
      if (typeof form.requestSubmit === 'function') {
        if (submitter && submitter.form === form) {
          form.requestSubmit(submitter);
        } else {
          form.requestSubmit();
        }
      } else {
        form.submit();
      }
    });
  });

  // Tombol / link dengan atribut data-confirm (mis. tombol submit bernama).
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]:not(form)');
    if (!el) return;
    if (el.dataset.asConfirmBypass === '1') {
      delete el.dataset.asConfirmBypass;
      return;
    }
    if (el.disabled) return;
    e.preventDefault();
    e.stopPropagation();
    window.asConfirm(readOptions(el)).then(function (ok) {
      if (!ok) return;
      el.dataset.asConfirmBypass = '1';
      el.click();
    });
  });
})();
</script>
