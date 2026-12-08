<?php
declare(strict_types=1);

const CONTACT_RECIPIENT = 'info@chestnut-it.com';

function respond(int $status, string $title, string $message, bool $sent = false): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#252b49">
      <link rel="stylesheet" href="styles.css">
      <title><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — OpenPlanner</title>
    </head>
    <body class="form-response-page">
      <main class="form-response">
        <p class="eyebrow">OpenPlanner</p>
        <h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <a class="button button-primary" href="./#contact">Back to OpenPlanner <span aria-hidden="true">→</span></a>
        <?php if (!$sent): ?>
          <p class="fallback">You can also email <a href="mailto:<?= CONTACT_RECIPIENT ?>"><?= CONTACT_RECIPIENT ?></a>.</p>
        <?php endif; ?>
      </main>
    </body>
    </html>
    <?php
    exit;
}

function postField(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, 'Use the contact form', 'Please use the OpenPlanner contact form to send your inquiry.');
}

if (postField('website') !== '') {
    respond(400, 'We could not accept that submission', 'Please return to the form and try again.');
}

$name = postField('name');
$email = postField('email');
$organization = postField('organization');
$message = postField('message');

$validName = $name !== ''
    && strlen($name) <= 480
    && preg_match('/[\x00-\x1F\x7F]/', $name) !== 1;
$validEmail = strlen($email) <= 254
    && preg_match('/[\r\n\x00]/', $email) !== 1
    && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
$validOrganization = strlen($organization) <= 480
    && preg_match('/[\x00-\x1F\x7F]/', $organization) !== 1;
$validMessage = $message !== ''
    && strlen($message) <= 8000
    && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $message) !== 1;

if (!$validName || !$validEmail || !$validOrganization || !$validMessage) {
    respond(400, 'Please check your message', 'Your name, a valid email address, and a message are required. Please return to the form and try again.');
}

$senderAddress = getenv('OPENPLANNER_CONTACT_FROM');
if (!is_string($senderAddress)
    || filter_var(trim($senderAddress), FILTER_VALIDATE_EMAIL) === false
    || preg_match('/[\r\n\x00]/', $senderAddress) === 1
) {
    error_log('OpenPlanner contact form sender is not configured.');
    respond(503, 'The contact form is not ready yet', 'Please try again later or email us directly.');
}

$senderAddress = trim($senderAddress);
$subject = 'OpenPlanner website inquiry';
$body = implode("\n", [
    'New inquiry from the OpenPlanner website.',
    '',
    'Name: ' . $name,
    'Email: ' . $email,
    'Organization: ' . ($organization !== '' ? $organization : 'Not provided'),
    '',
    'Message:',
    $message,
    '',
]);
$headers = [
    'From: OpenPlanner website <' . $senderAddress . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
];

if (!mail(CONTACT_RECIPIENT, $subject, $body, implode("\r\n", $headers))) {
    error_log('OpenPlanner contact form email could not be sent.');
    respond(503, 'We could not send your message', 'Please try again later or email us directly.');
}

respond(200, 'Thanks for getting in touch', 'Your inquiry has been sent to our team. We’ll reply to the email address you provided.', true);
