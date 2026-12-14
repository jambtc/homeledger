<!-- PWA Update Overlay (obbligatorio, non chiudibile) -->
<div id="pwa-update-overlay" class="d-none" style="position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.72);display:flex;align-items:center;justify-content:center;padding:1rem;" aria-modal="true" role="dialog" aria-labelledby="pwa-update-title">
    <div style="background:#0b2035;border:1px solid rgba(47,162,77,.35);border-radius:.75rem;padding:2rem 1.75rem;max-width:380px;width:100%;text-align:center;box-shadow:0 8px 40px rgba(0,0,0,.6);">
        <div style="font-size:2rem;margin-bottom:.75rem;">&#x27F3;</div>
        <h5 id="pwa-update-title" style="color:#2fa24d;font-size:1rem;font-weight:700;margin:0 0 .6rem;"><?= Yii::t('app', 'Update available') ?></h5>
        <p style="color:#94a3b8;font-size:.85rem;margin:0 0 1.25rem;line-height:1.5;">
            <?= Yii::t('app', 'A new version of HomeLedger is available. Reload to continue.') ?>
        </p>
        <button id="pwa-reload-btn" type="button" style="background:linear-gradient(135deg,#279746,#42bb63);color:#fff;border:0;border-radius:.375rem;padding:.5rem 1.5rem;font-size:.875rem;font-weight:700;cursor:pointer;width:100%;">
            <?= Yii::t('app', 'Reload now') ?>
        </button>
    </div>
</div>

<!-- Offline indicator -->
<div id="pwa-offline-banner" class="d-none" style="position:fixed;bottom:0;left:0;right:0;z-index:9999;background:rgba(239,68,68,.12);border-top:1px solid rgba(239,68,68,.3);padding:.4rem 1rem;text-align:center;font-size:.8rem;color:#fca5a5;" aria-live="polite">
    <?= Yii::t('app', 'No connection. Some features may not be available.') ?>
</div>
