<?php
/**
 * Login with e-mail and password.
 * On success a session is created with user_id, username and role_id and
 * the user is sent to the common dashboard.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (Auth::check()) {
    redirect('dashboard.php');
}

$errors = [];
$email  = '';

if (isPost()) {
    $v = new Validator($_POST);
    $email = $v->value('email');

    if (!Csrf::verify()) {
        flash('error', __('error.csrf'));
        redirect('login.php');
    }

    $v->required('email')->max('email', 255)->email('email');

    try {
        // No account with this e-mail: send the user to registration with the e-mail filled in.
        if ($v->passes() && !Auth::emailExists($email)) {
            $_SESSION['register_email'] = $email;
            flash('info', __('login.no_such_account'));
            redirect('register.php');
        }
    } catch (PDOException $e) {
        logError($e);
        $v->addError('form', __('error.generic'));
    }

    $v->required('password')->max('password', 72);

    if ($v->passes()) {
        try {
            if (Auth::attempt($email, $_POST['password'])) {
                flash('success', __('login.welcome', Auth::username()));
                redirect(Auth::pullIntendedUrl('dashboard.php'));
            }
            $wait = Auth::lockedSeconds($email);
            $v->addError('password', $wait > 0 ? __('login.locked', $wait) : __('login.failed'));
        } catch (PDOException $e) {
            logError($e);
            $v->addError('form', __('error.generic'));
        }
    }

    $errors = $v->errors();
}

$pageTitle = __('login.title');
$bodyClass = 'page-login';
require __DIR__ . '/includes/views/header.php';
?>
<main id="main" class="form-page auth-page">
    <div class="container narrow">
    <section class="form-box">
        <h1><?= e(__('login.title')) ?></h1>
        <p class="muted small"><?= e(__('login.subtitle')) ?></p>

        <?= errorSummary($errors) ?>

        <form method="post" action="login.php" class="form" novalidate data-validate>
            <?= Csrf::field() ?>

            <div class="field">
                <label for="email"><?= e(__('field.email')) ?></label>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="255"
                       value="<?= e($email) ?>" aria-describedby="email-error"
                       data-rules="required|email|max:255" <?= fieldAttrs($errors, 'email') ?>>
                <?= fieldError($errors, 'email') ?>
            </div>

            <div class="field">
                <label for="password"><?= e(__('field.password')) ?></label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72"
                           aria-describedby="password-error"
                           data-rules="required" <?= fieldAttrs($errors, 'password') ?>>
                    <button type="button" class="pw-toggle" data-target="password" aria-controls="password"><?= e(__('pw.show')) ?></button>
                </div>
                <?= fieldError($errors, 'password') ?>
            </div>

            <button type="submit" class="btn btn-block"><?= e(__('login.submit')) ?></button>
        </form>

        <p class="form-links"><?= e(__('login.no_account')) ?> <a href="register.php"><?= e(__('nav.register')) ?></a></p>
    </section>
    <?php $photoIndex = 0; require __DIR__ . '/includes/views/auth_photo.php'; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/views/footer.php'; ?>
