<?php if ($models === []): ?>
<div class="empty"><p class="empty-title">Henüz model manifesti yok</p><p class="empty-subtitle text-secondary">Yeni model, katalog manifesti ve onaylı teklif üzerinden eklenir.</p></div>
<?php else: ?>
<div class="alert alert-info">Katalog JSON manifestlerinden dinamik yüklenir. Etkinleştirilmiş sağlayıcı ve doğrulanmış fiyat olmadan üretim açılamaz.</div>
<div class="row row-cards">
<?php foreach ($models as $model): ?>
<div class="col-sm-6 col-xl-4"><div class="card h-100"><div class="card-body"><div class="d-flex align-items-center justify-content-between mb-3"><span class="avatar bg-dark-lt"><?= htmlspecialchars(mb_substr((string) $model['title_tr'],0,1), ENT_QUOTES, 'UTF-8') ?></span><span class="badge <?= $model['enabled'] ? 'bg-success-lt' : 'bg-secondary-lt' ?>"><?= $model['enabled'] ? 'Etkin' : 'Pasif / test' ?></span></div><h3 class="card-title"><?= htmlspecialchars((string) $model['title_tr'], ENT_QUOTES, 'UTF-8') ?></h3><div class="text-secondary small mb-2"><?= htmlspecialchars((string) $model['family'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $model['version'], ENT_QUOTES, 'UTF-8') ?></div><p class="mb-2"><?= htmlspecialchars((string) $model['task_kind'], ENT_QUOTES, 'UTF-8') ?></p><div class="text-secondary small"><?= count($model['offers']) ?> sağlayıcı teklifi</div></div></div></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card mt-3"><div class="card-body"><h3 class="card-title">Entegrasyon adayları</h3><p class="text-secondary mb-0">Seedance · Wan · LTX · Kling · Veo · Hailuo · Vidu · PixVerse. Bu isimler aktif bağlantı veya doğrulanmış fiyat anlamına gelmez.</p></div></div>
