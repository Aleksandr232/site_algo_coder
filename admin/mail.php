<?php

declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'init.php';

quantlab_admin_require();

$error = '';
$sentTo = [];
$failed = [];
$sentIds = [];
$to = '';
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    quantlab_csrf_check();
    $to = trim((string) ($_POST['to'] ?? ''));
    $name = trim((string) ($_POST['name'] ?? ''));
    try {
        $result = quantlab_outreach_send($to, $name);
        $sentTo = $result['sent'];
        $failed = $result['failed'];
        $sentIds = is_array($result['ids'] ?? null) ? $result['ids'] : [];
        if (!$sentTo && $failed) {
            $error = implode(' ', $failed);
            $failed = [];
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$letter = quantlab_outreach_letter($name);
$mailReady = function_exists('quantlab_mail_enabled') && quantlab_mail_enabled();

quantlab_admin_start('Письмо — админка AM QuantLab');
?>
        <?= quantlab_render_crumbs([
            ['name' => 'Главная', 'path' => '/'],
            ['name' => 'Админка', 'path' => '/admin/'],
            ['name' => 'Письмо', 'path' => '/admin/mail.php'],
        ]) ?>
        <div class="admin-head">
          <div>
            <p class="eyebrow">Админка</p>
            <h1>Письмо о продуктах</h1>
            <p class="lead">Уходит с <?= quantlab_h(quantlab_env('SMTP_FROM', 'info@amquantlab.ru')) ?> на адреса, которые укажете. Приветствие ставится по Москве в момент отправки. Сейчас это «<?= quantlab_h($letter['greeting']) ?>».</p>
            <?= quantlab_admin_mail_note() ?>
          </div>
        </div>

        <?php if ($sentTo): ?>
          <p class="form-note form-note-ok" style="display:block">
            Письмо ушло: <?= quantlab_h(implode(', ', $sentTo)) ?>.
            Ответ придёт в <a href="/admin/leads.php<?= count($sentIds) === 1 ? '?open=' . (int) reset($sentIds) : '' ?>">заявки</a> — там же можно ответить.
          </p>
        <?php endif; ?>
        <?php if ($failed): ?>
          <p class="form-note form-note-err" style="display:block">Не ушло: <?= quantlab_h(implode(' ', $failed)) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
          <p class="form-note form-note-err" style="display:block"><?= quantlab_h($error) ?></p>
        <?php endif; ?>

        <div class="glass pad" style="margin-bottom:20px">
          <p class="eyebrow">Как уйдёт письмо</p>
          <p style="white-space:pre-wrap"><?= quantlab_h($letter['text']) ?></p>
        </div>

        <form class="glass pad form admin-form" method="post">
          <input type="hidden" name="csrf" value="<?= quantlab_h(quantlab_csrf_token()) ?>" />
          <label>
            Кому
            <textarea name="to" rows="4" required placeholder="name@mail.ru"><?= quantlab_h($to) ?></textarea>
            <span class="field-hint">Один адрес или несколько через запятую либо с новой строки. За раз не больше 20. Каждый получит отдельное письмо, а ответ откроется отдельным диалогом в заявках.</span>
          </label>
          <label>
            Имя в приветствии
            <input type="text" name="name" value="<?= quantlab_h($name) ?>" maxlength="80" placeholder="Мария" />
            <span class="field-hint">Необязательно. Если пусто, будет только «<?= quantlab_h(rtrim($letter['greeting'], '.')) ?>».</span>
          </label>
          <p class="hero-actions">
            <button class="btn" type="submit" <?= $mailReady ? '' : 'disabled' ?>>Отправить</button>
          </p>
          <?php if (!$mailReady): ?>
            <span class="field-hint">Сначала SMTP_PASSWORD в .env.</span>
          <?php endif; ?>
        </form>
<?php
quantlab_admin_end();
