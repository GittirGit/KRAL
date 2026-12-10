<div class="row justify-content-center"><div class="col-sm-10 col-md-7 col-lg-5"><div class="card card-md"><div class="card-body">
<h2 class="h2 text-center mb-4">KRAL hesabına giriş</h2>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></div><?php endif; ?>
<form method="post" action="/login" autocomplete="on">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8') ?>">
<div class="mb-3"><label class="form-label" for="email">E-posta</label><input class="form-control" id="email" name="email" type="email" autocomplete="username" maxlength="254" required></div>
<div class="mb-3"><label class="form-label" for="password">Parola</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div>
<button class="btn btn-primary w-100" type="submit">Giriş yap</button>
</form><div class="text-center text-secondary mt-3">Hesabınız yok mu? <a href="/register">Kayıt olun</a></div>
</div></div></div></div>
