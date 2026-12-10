<div id="asLogoutModal" class="as-logout-overlay" aria-hidden="true">
    <div class="as-logout-backdrop" data-logout-close></div>
    <div class="as-logout-dialog" role="dialog" aria-modal="true" aria-labelledby="asLogoutTitle" aria-describedby="asLogoutDesc">
        <div class="as-logout-icon-wrap" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" x2="9" y1="12" y2="12"/>
            </svg>
        </div>
        <h3 id="asLogoutTitle" class="as-logout-title">Yakin ingin keluar?</h3>
        <p id="asLogoutDesc" class="as-logout-desc">Kamu akan mengakhiri sesi akun ArenaSports. Kamu bisa masuk kembali kapan saja.</p>

        <form method="POST" action="{{ route('logout.perform') }}" id="asLogoutForm" class="as-logout-actions">
            @csrf
            <button type="button" class="as-logout-btn as-logout-btn-cancel" data-logout-close>
                Tetap di Sini
            </button>
            <button type="submit" class="as-logout-btn as-logout-btn-confirm" id="asLogoutSubmit">
                <span class="as-logout-btn-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                </span>
                <span class="as-logout-btn-label">Ya, Keluar</span>
            </button>
        </form>
    </div>
</div>

<style>
.as-logout-overlay{position:fixed;inset:0;z-index:12000;display:none;align-items:center;justify-content:center;padding:20px}
.as-logout-overlay.is-open{display:flex}
.as-logout-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.45);opacity:0;transition:opacity .22s ease}
.as-logout-overlay.is-open .as-logout-backdrop{opacity:1}
.as-logout-dialog{position:relative;width:min(100%,420px);background:#fff;border-radius:22px;box-shadow:0 20px 60px rgba(15,23,42,.18),0 4px 18px rgba(15,23,42,.08);padding:28px 28px 24px;text-align:center;transform:translateY(10px) scale(.98);opacity:0;transition:transform .22s ease,opacity .22s ease}
.as-logout-overlay.is-open .as-logout-dialog{transform:translateY(0) scale(1);opacity:1}
.as-logout-icon-wrap{width:58px;height:58px;margin:2px auto 16px;border-radius:999px;background:#FEEAEA;color:#DC2626;display:flex;align-items:center;justify-content:center}
.as-logout-title{margin:0 0 10px;font-size:22px;line-height:1.25;font-weight:800;color:#162A1D;letter-spacing:-.01em}
.as-logout-desc{margin:0 auto 22px;max-width:320px;font-size:14px;line-height:1.65;color:#6B7C72}
.as-logout-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0}
.as-logout-btn{min-height:46px;border-radius:12px;padding:10px 16px;font-size:14px;font-weight:700;font-family:inherit;display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer;transition:background .18s ease,border-color .18s ease,transform .18s ease,box-shadow .18s ease,opacity .18s ease}
.as-logout-btn:active{transform:translateY(1px)}
.as-logout-btn:focus-visible{outline:2px solid #86EFAC;outline-offset:2px}
.as-logout-btn-cancel{background:#fff;border:1px solid #B7D8C7;color:#166534}
.as-logout-btn-cancel:hover{background:#F3FAF6;border-color:#8FC5A8}
.as-logout-btn-confirm{background:#DC2626;border:1px solid #DC2626;color:#fff;box-shadow:0 8px 18px rgba(220,38,38,.18)}
.as-logout-btn-confirm:hover{background:#C81E1E;border-color:#C81E1E}
.as-logout-btn-confirm[disabled]{opacity:.75;cursor:not-allowed;transform:none}
.as-logout-btn-icon{display:inline-flex;align-items:center}
.as-logout-spinner{width:16px;height:16px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:asLogoutSpin .8s linear infinite}
@keyframes asLogoutSpin{to{transform:rotate(360deg)}}
@media (max-width:480px){
  .as-logout-overlay{padding:16px}
  .as-logout-dialog{padding:24px 20px 20px;border-radius:20px}
  .as-logout-title{font-size:20px}
  .as-logout-actions{grid-template-columns:1fr}
  .as-logout-btn-cancel{order:2}
  .as-logout-btn-confirm{order:1}
}
</style>

<script>
(function () {
  if (window.__asLogoutModalInit) return;
  window.__asLogoutModalInit = true;

  var modal = document.getElementById('asLogoutModal');
  var form = document.getElementById('asLogoutForm');
  var submitBtn = document.getElementById('asLogoutSubmit');
  if (!modal || !form || !submitBtn) return;

  var isOpen = false;
  var isSubmitting = false;
  var lastTrigger = null;

  function openModal(trigger) {
    if (isSubmitting) return;
    lastTrigger = trigger || document.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    isOpen = true;
    var cancel = modal.querySelector('.as-logout-btn-cancel');
    if (cancel) cancel.focus({ preventScroll: true });
  }

  function closeModal() {
    if (!isOpen || isSubmitting) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    isOpen = false;
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus({ preventScroll: true });
    }
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-logout-trigger]');
    if (trigger) {
      e.preventDefault();
      e.stopPropagation();
      openModal(trigger);
      return;
    }

    if (isOpen && e.target.closest('[data-logout-close]')) {
      e.preventDefault();
      closeModal();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (isOpen && e.key === 'Escape') {
      e.preventDefault();
      closeModal();
    }
  });

  form.addEventListener('submit', function (e) {
    if (isSubmitting) {
      e.preventDefault();
      return;
    }
    isSubmitting = true;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="as-logout-spinner" aria-hidden="true"></span><span class="as-logout-btn-label">Keluar...</span>';
  });
})();
</script>
