<?php
declare(strict_types=1);
// Change these to your own addresses before using this form
#const CONTACT_TO   = 'you@example.com';          // where messages are sent
#const CONTACT_FROM = 'noreply@example.com';      // the sender shown on them
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GAL Assembly Language Contact Form</title>
<link rel="stylesheet" href="css/styles.css?v=1">
<meta name="description" content="Contact form for GAL Assembly Language">
<link rel="canonical" href="https://www.compassion-in-business.co.uk/learning/contact.php">
<meta property="og:title" content="GAL Assembly Language Contact Form">
<meta property="og:description" content="Contact form for GAL Assembly Language">
<meta property="og:type" content="website">
<meta property="og:url" content="https://www.compassion-in-business.co.uk/learning/contact.php">
<meta property="og:site_name" content="Learn Assembly Language Programming Online">
<meta property="og:image" content="https://www.compassion-in-business.co.uk/learning/images/gal-og2.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="GAL logo: a wizard cat consulting a book of spells">
<meta property="og:locale" content="en_GB">
<meta name="twitter:card" content="summary_large_image">
</head>
<body>
<div class="container">
  <?php include 'inc/header.inc.php'; ?>
  <main>
    <h1>GAL: GAL Assembly Language</h1>
    <h2>Contact</h2>

    <?php
    $sent = false;
    $error = '';
    $name = $email = $message = '';
    $t = time();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $field   = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
      $name    = $field('name');
      $email   = $field('email');
      $message = $field('message');
      $t       = (int) $field('t') ?: time();   // keep the original timestamp across a failed attempt

      if ($field('website') !== '' || time() - $t < 5) {
        $sent = true;                           // bots get a fake "thanks" and learn nothing
      } elseif ($name === '' || $message === '' || mb_strlen($message) > 5000
                || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please fill in every field, with a valid email address.';
      } else {
        $subject = 'GAL contact: ' . str_replace(["\r", "\n"], ' ', mb_substr($name, 0, 60));
        $sent = mail(
          CONTACT_TO,
          mb_encode_mimeheader($subject),
          "From: $name <$email>\n\n$message",
          [
            'From'         => 'GAL site <' . CONTACT_FROM . '>',
            'Reply-To'     => $email,
            'Content-Type' => 'text/plain; charset=UTF-8',
          ]
        );
        if (!$sent) {
          $error = 'Sorry, the message could not be sent.';
        }
      }
    }

    $h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <?php if ($sent): ?>
      <p>Thank you, your message has been sent.</p>
    <?php else: ?>
      <p>If you have any queries or suggestions, just complete the contact form:</p>
      <?php if ($error !== ''): ?>
        <p role="alert"><?= $h($error) ?></p>
      <?php endif; ?>
      <form method="post">
        <div>
          <label for="name">Your name</label>
          <input type="text" id="name" name="name" value="<?= $h($name) ?>"
                autocomplete="name" maxlength="60" required>
        </div>
        <div>
          <label for="email">Your email address</label>
          <input type="email" id="email" name="email" value="<?= $h($email) ?>"
                autocomplete="email" required>
        </div>
        <div>
          <label for="message">Message</label>
          <textarea id="message" name="message" rows="8" maxlength="5000" required><?= $h($message) ?></textarea>
        </div>
        <div class="hp" aria-hidden="true">
          <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <input type="hidden" name="t" value="<?= $t ?>">
        <div>
          <button type="submit">Send</button>
        </div>
      </form>
    <?php endif; ?>

  </main>
  <?php include 'inc/footer.inc.php'; ?>
</div>
</body>
</html>
