<div class="row justify-content-center"><div class="col-sm-10 col-md-7 col-lg-5"><div class="card card-md"><div class="card-body">
<h2 class="h2 text-center mb-4">KRAL hesabını oluştur</h2>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error,ENT_QUOTES,'UTF-8') ?></div><?php endif; ?>
<form method="post" action="/register" autocomplete="on">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8') ?>">
<div class="mb-3"><label class="form-label" for="email">E-posta</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= htmlspecialchars($email ?? '',ENT_QUOTES,'UTF-8') ?>"></div>
<div class="mb-3"><label class="form-label" for="password">Parola</label><input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><div class="form-hint">En az 12 karakter.</div></div>
<div class="mb-3"><label class="form-label" for="password_confirmation">Parola tekrarı</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
<button class="btn btn-primary w-100" type="submit">Hesap oluştur</button>
</form><div class="text-center text-secondary mt-3">Zaten hesabınız var mı? <a href="/login">Giriş yapın</a></div>
</div></div></div></div>
