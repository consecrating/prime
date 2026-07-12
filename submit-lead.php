<?php
/**
 * Prime Symphony - Enquiry (Enquire Now) form handler
 * -----------------------------------------------------
 * Receives the home-page lead form and emails the details to help@sanctify.in.
 *
 * How it works:
 *  - Accepts POST only.
 *  - Validates name + phone (and email if provided).
 *  - Includes a honeypot field ("company") to trap spam bots.
 *  - Sends a formatted email to the address in $to below.
 *  - Returns JSON so the front-end fetch() can show a success/error state.
 *
 * NOTE: PHP mail() requires a configured mail server (MTA) on the host.
 *       Most shared hosts (cPanel, Hostinger, etc.) have this ready.
 *       If your host requires SMTP auth, swap mail() for PHPMailer (see bottom).
 */

// ---------- Configuration ----------
$to        = 'help@sanctify.in';                 // <-- where enquiries are delivered
$subject_p = 'New Enquiry - Prime Symphony Website';
$site_name = 'Prime Symphony';
// -----------------------------------

header('Content-Type: application/json; charset=utf-8');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Helper: clean incoming text
function clean($v) {
    return trim(filter_var($v ?? '', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
}

// Honeypot: real users leave this hidden field empty. Bots usually fill it.
if (!empty($_POST['company'])) {
    // Pretend success so the bot moves on, but don't send anything.
    echo json_encode(['success' => true, 'message' => 'Thank you.']);
    exit;
}

// Collect + sanitize
$name    = clean($_POST['name']   ?? '');
$phoneR  = clean($_POST['phone']  ?? '');
$phone   = preg_replace('/\D/', '', $phoneR);      // digits only
$email   = trim($_POST['email']   ?? '');
$intent  = clean($_POST['intent'] ?? 'General enquiry');
$message = clean($_POST['message'] ?? '');

// Validate
$errors = [];
if (mb_strlen($name) < 2) {
    $errors[] = 'Please enter your name.';
}
if (!preg_match('/^\d{10}$/', $phone)) {
    $errors[] = 'Please enter a valid 10-digit phone number.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// Metadata
$ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$time = date('d M Y, h:i A');
$page = clean($_POST['page'] ?? 'Home Page');

// Build email body (plain text)
$body  = "You have received a new enquiry from the $site_name website.\n\n";
$body .= "-----------------------------------------\n";
$body .= "Name        : $name\n";
$body .= "Phone       : $phone\n";
$body .= "Email       : " . ($email !== '' ? $email : 'Not provided') . "\n";
$body .= "Interested  : $intent\n";
if ($message !== '') {
    $body .= "Message     : $message\n";
}
$body .= "-----------------------------------------\n";
$body .= "Submitted   : $time\n";
$body .= "Source page : $page\n";
$body .= "IP address  : $ip\n";

// Headers
$fromDomain = $_SERVER['SERVER_NAME'] ?? 'primesymphony.local';
$headers    = [];
$headers[]  = 'From: ' . $site_name . ' Website <no-reply@' . $fromDomain . '>';
$headers[]  = 'X-Mailer: PHP/' . phpversion();
$headers[]  = 'Content-Type: text/plain; charset=UTF-8';
if ($email !== '') {
    // Lets the team hit "Reply" to respond straight to the lead.
    $headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
}

// Send
$sent = @mail($to, $subject_p, $body, implode("\r\n", $headers));

if ($sent) {
    echo json_encode([
        'success' => true,
        'message' => 'Thank you! Your enquiry has been received. Our team will contact you shortly.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Sorry, we could not send your enquiry right now. Please call us at 7756031710.'
    ]);
}

/*
 * ---------------------------------------------------------------------------
 * OPTIONAL: If your host blocks the built-in mail() function and requires SMTP,
 * install PHPMailer (composer require phpmailer/phpmailer) and replace the
 * mail() call above with something like:
 *
 *   use PHPMailer\PHPMailer\PHPMailer;
 *   require 'vendor/autoload.php';
 *   $m = new PHPMailer(true);
 *   $m->isSMTP();
 *   $m->Host = 'smtp.yourhost.com';
 *   $m->SMTPAuth = true;
 *   $m->Username = 'no-reply@yourdomain.com';
 *   $m->Password = 'YOUR_PASSWORD';
 *   $m->SMTPSecure = 'tls';
 *   $m->Port = 587;
 *   $m->setFrom('no-reply@yourdomain.com', 'Prime Symphony Website');
 *   $m->addAddress('help@sanctify.in');
 *   if ($email !== '') { $m->addReplyTo($email, $name); }
 *   $m->Subject = $subject_p;
 *   $m->Body = $body;
 *   $m->send();
 * ---------------------------------------------------------------------------
 */
