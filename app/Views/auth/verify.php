<div class="row justify-content-center"><div class="col-lg-6"><div class="card"><div class="card-body">
<h2 class="card-title">E-posta adresini doğrula</h2>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></div><?php endif; ?>
<?php if (!empty($validShape)): ?><p class="text-secondary">Doğrulama bağlantısını kullanmak için devam edin.</p><form method="post" action="/verify"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="token" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>"><button class="btn btn-primary" type="submit">E-posta adresini doğrula</button></form><?php else: ?><p class="text-secondary">Doğrulama bağlantısı eksik veya hatalı. E-postanızdaki bağlantıyı yeniden açın.</p><?php endif; ?>
</div></div></div></div>
