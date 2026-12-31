<?php
require __DIR__ . '/app/bootstrap.php';

header('Cache-Control: no-store');

$user = current_user($pdo);
$recipient = 'contactus@rishtaywaali.com';
$fields = ['name' => '', 'email' => $user['email'] ?? '', 'subject' => '', 'message' => ''];
$error = '';
$sent = !empty($_SESSION['contact_sent']);
unset($_SESSION['contact_sent']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    foreach ($fields as $field => $default) {
        $value = $_POST[$field] ?? '';
        $fields[$field] = is_string($value) ? trim($value) : '';
    }

    if (($_POST['website'] ?? '') !== '') {
        header('Location: contact.php', true, 303);
        exit;
    }

    if (in_array('', $fields, true)) {
        $error = 'Complete all four fields.';
    } elseif (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 254) {
        $error = 'Enter a valid email address.';
    } elseif (str_contains(implode('', $fields), "\0")) {
        $error = 'Remove unsupported characters and try again.';
    } elseif (strlen($fields['name']) > 120 || strlen($fields['subject']) > 160 || strlen($fields['message']) > 4000) {
        $error = 'Shorten your name, subject, or message and try again.';
    } elseif (time() - (int)($_SESSION['contact_last_attempt'] ?? 0) < 60) {
        $error = 'Wait one minute before sending another message.';
    } else {
        $_SESSION['contact_last_attempt'] = time();
        $body = "Name: {$fields['name']}\nEmail: {$fields['email']}\nSubject: {$fields['subject']}\n\n{$fields['message']}";
        if (send_transactional_email($recipient, 'Rishtaywaali contact form', $body, $fields['email'])) {
            $_SESSION['contact_sent'] = true;
            header('Location: contact.php', true, 303);
            exit;
        }

        $error = 'Your message could not be sent. Please try again or email us directly.';
    }
}

page_start('Contact Us', $user);
?>
<section class="form-card narrow">
  <h1>Contact Us</h1>
  <p class="muted">Send a message or email us at <a href="mailto:<?= e($recipient) ?>"><?= e($recipient) ?></a>.</p>
  <?php if ($error !== ''): ?><p class="alert" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php if ($sent): ?><p class="success" role="status">Your message was sent. Thank you for contacting us.</p><?php endif; ?>
  <form method="post" action="contact.php">
    <?= csrf_field() ?>
    <div hidden><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label>Name<input name="name" autocomplete="name" maxlength="120" required value="<?= e($fields['name']) ?>"></label>
    <label>Email<input name="email" type="email" autocomplete="email" maxlength="254" required value="<?= e($fields['email']) ?>"></label>
    <label>Subject<input name="subject" maxlength="160" required value="<?= e($fields['subject']) ?>"></label>
    <label>Message<textarea name="message" rows="6" maxlength="4000" required><?= e($fields['message']) ?></textarea></label>
    <button class="button" type="submit">Send message</button>
  </form>
</section>
<?php page_end(); ?>
