<div id="topbar" d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-light d-md-none" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="page-title"><?= e($pageTitle ?? '') ?></span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <div style="width:34px;height:34px;border-radius:50%;
                    background:linear-gradient(135deg,var(--primary),var(--accent));
                    display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:.85rem">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        <span class="small fw-700" style="color:var(--text)"><?= e($user['name']) ?></span>
    </div>
</div>