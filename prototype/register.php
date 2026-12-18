<?php
/**
 * User registration (Member / Librarian).
 *
 * The form is validated in the browser (assets/js/validation.js) and again
 * here on the server. Registration only succeeds when the registration code
 * matches the selected role; the password is stored as a hash.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (Auth::check()) {
    redirect('dashboard.php');
}

$errors = [];
// E-mail carried over from a failed login (see login.php).
$old    = ['username' => '', 'email' => $_SESSION['register_email'] ?? '', 'role_id' => (string) ROLE_MEMBER];
unset($_SESSION['register_email']);

if (isPost()) {
    $v = new Validator($_POST);
    $old = ['username' => $v->value('username'), 'email' => $v->value('email'), 'role_id' => $v->value('role_id')];

    if (!Csrf::verify()) {
        flash('error', __('error.csrf'));
        redirect('register.php');
    }

    $v->required('username')->min('username', 3)->max('username', 30)
      ->pattern('username', Validator::USERNAME_PATTERN, 'val.username');
    $v->required('email')->max('email', 255)->email('email');
    $v->required('password')->min('password', 8)->max('password', 72)->strongPassword('password');
    $v->required('password_confirm')->matches('password_confirm', 'password');
    $v->required('role_id')->in('role_id', [ROLE_MEMBER, ROLE_LIBRARIAN]);
    $roleId = (int) $v->value('role_id');
    if (isset(REGISTRATION_CODES[$roleId])) {
        $v->required('code');
    }

    try {
        if (isset(REGISTRATION_CODES[$roleId]) && $v->value('code') !== ''
            && !Auth::isValidRegistrationCode($roleId, $v->value('code'))) {
            $v->addError('code', __('register.code_invalid'));
        }
        if ($v->value('username') !== '' && Auth::usernameExists($v->value('username'))) {
            $v->addError('username', __('register.username_taken'));
        }
        if ($v->value('email') !== '' && Auth::emailExists($v->value('email'))) {
            $v->addError('email', __('register.email_taken'));
        }

        if ($v->passes()) {
            Auth::register($v->value('username'), $v->value('email'), $_POST['password'], $roleId);
            flash('success', __('register.success', __(Auth::roleKey($roleId))));
            redirect('login.php');
        }
    } catch (PDOException $e) {
        logError($e);
        $v->addError('form', __('error.generic'));
    }

    $errors = $v->errors();
}

$pageTitle = __('register.title');
$bodyClass = 'page-register';
require __DIR__ . '/includes/views/header.php';
?>
<main id="main" class="form-page auth-page">
    <div class="container narrow">
    <section class="form-box">
        <h1><?= e(__('register.title')) ?></h1>
        <p class="muted small"><?= e(__('register.subtitle')) ?></p>

        <?= errorSummary($errors) ?>

        <form method="post" action="register.php" class="form" novalidate data-validate>
            <?= Csrf::field() ?>

            <div class="field">
                <label for="username"><?= e(__('field.username')) ?></label>
                <input id="username" name="username" type="text" autocomplete="username" maxlength="30"
                       value="<?= e($old['username']) ?>" aria-describedby="username-hint username-error"
                       data-rules="required|min:3|max:30|username" <?= fieldAttrs($errors, 'username') ?>>
                <p class="hint" id="username-hint"><?= e(__('hint.username')) ?></p>
                <?= fieldError($errors, 'username') ?>
            </div>

            <div class="field">
                <label for="email"><?= e(__('field.email')) ?></label>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="255"
                       value="<?= e($old['email']) ?>" aria-describedby="email-error"
                       data-rules="required|email|max:255" <?= fieldAttrs($errors, 'email') ?>>
                <?= fieldError($errors, 'email') ?>
            </div>

            <div class="field">
                <label for="password"><?= e(__('field.password')) ?></label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" autocomplete="new-password" maxlength="72"
                           aria-describedby="password-hint password-error"
                           data-rules="required|min:8|max:72|password" <?= fieldAttrs($errors, 'password') ?>>
                    <button type="button" class="pw-toggle" data-target="password" aria-controls="password"><?= e(__('pw.show')) ?></button>
                </div>
                <p class="hint" id="password-hint"><?= e(__('hint.password')) ?></p>
                <?= fieldError($errors, 'password') ?>
            </div>

            <div class="field">
                <label for="password_confirm"><?= e(__('field.password_confirm')) ?></label>
                <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72"
                       aria-describedby="password_confirm-error"
                       data-rules="required|match:password" <?= fieldAttrs($errors, 'password_confirm') ?>>
                <?= fieldError($errors, 'password_confirm') ?>
            </div>

            <div class="field">
                <label for="role_id"><?= e(__('field.role')) ?></label>
                <select id="role_id" name="role_id" aria-describedby="role_id-error" data-rules="required"
                        <?= fieldAttrs($errors, 'role_id') ?>>
                    <?php foreach ([ROLE_MEMBER => 'role.member', ROLE_LIBRARIAN => 'role.librarian'] as $id => $key): ?>
                        <option value="<?= $id ?>" <?= $old['role_id'] === (string) $id ? 'selected' : '' ?>><?= e(__($key)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fieldError($errors, 'role_id') ?>
            </div>

            <!-- main.js shows this block when the selected role needs a code -->
            <div class="field" data-show-when="role_id" data-show-values="<?= e(implode(',', array_keys(REGISTRATION_CODES))) ?>">
                <label for="code"><?= e(__('field.code')) ?></label>
                <input id="code" name="code" type="text" autocomplete="off" maxlength="8" spellcheck="false"
                       aria-describedby="code-hint code-error"
                       data-rules="required|code" <?= fieldAttrs($errors, 'code', 'code-input') ?>>
                <p class="hint" id="code-hint"><?= e(__('hint.code')) ?></p>
                <?= fieldError($errors, 'code') ?>
            </div>

            <button type="submit" class="btn btn-block"><?= e(__('register.submit')) ?></button>
        </form>

        <p class="form-links"><?= e(__('register.have_account')) ?> <a href="login.php"><?= e(__('nav.login')) ?></a></p>
    </section>
    <?php $photoIndex = 3; require __DIR__ . '/includes/views/auth_photo.php'; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/views/footer.php'; ?>
