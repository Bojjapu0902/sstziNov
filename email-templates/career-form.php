
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

function respond($type, $message) {
    echo json_encode([
        'alert' => $type,
        'message' => $message
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond('alert-danger', 'Invalid request method.');
}

require __DIR__ . '/phpmailer/Exception.php';
require __DIR__ . '/phpmailer/PHPMailer.php';
require __DIR__ . '/phpmailer/SMTP.php';

$configFile = __DIR__ . '/../config/mail.php';

if (!is_file($configFile)) {
    respond('alert-danger', 'Mail configuration unavailable.');
}

$config = require $configFile;

foreach (['host', 'username', 'password', 'encryption', 'port'] as $key) {
    if (empty($config[$key])) {
        respond('alert-danger', 'Mail configuration incomplete.');
    }
}

$firstname = trim($_POST['firstname'] ?? '');
$lastname  = trim($_POST['lastname'] ?? '');
$email     = trim($_POST['email'] ?? '');
$phone     = trim($_POST['phoneno'] ?? '');

if (!$firstname || !$lastname || !$phone ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond('alert-danger', 'Please enter valid details.');
}

if (!isset($_FILES['resume']) ||
    $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    respond('alert-danger', 'Please upload your resume.');
}

$file = $_FILES['resume'];

if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
    respond('alert-danger', 'Maximum resume size is 5 MB.');
}

$extension = strtolower(
    pathinfo($file['name'], PATHINFO_EXTENSION)
);

$allowed = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

if (!isset($allowed[$extension]) ||
    !is_uploaded_file($file['tmp_name'])) {
    respond('alert-danger', 'Invalid resume file.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$validMimes = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/x-ole-storage'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip'
    ]
];

if (!in_array($mime, $validMimes[$extension], true)) {
    respond('alert-danger', 'Unsupported resume format.');
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = $config['encryption'];
    $mail->Port = $config['port'];
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($config['username'], 'SS Tzigane Careers');

    $mail->addAddress(
        'shabari@sstziganeindia.com',
        'SS Tzigane HR'
    );

    $mail->addReplyTo($email, $firstname . ' ' . $lastname);

    $mail->isHTML(true);
    $mail->Subject = 'New Career Application - SS Tzigane';

    $safeName = htmlspecialchars(
        $firstname . ' ' . $lastname,
        ENT_QUOTES,
        'UTF-8'
    );
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safePhone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');

    $mail->Body = "
        <h2>New Career Application</h2>
        <p><b>Name:</b> {$safeName}</p>
        <p><b>Email:</b> {$safeEmail}</p>
        <p><b>Phone:</b> {$safePhone}</p>
        <p>Resume is attached.</p>
    ";

    $mail->AltBody =
        "New Career Application\n" .
        "Name: {$firstname} {$lastname}\n" .
        "Email: {$email}\n" .
        "Phone: {$phone}\n" .
        "Resume attached.";

    $mail->addAttachment(
        $file['tmp_name'],
        'Resume.' . $extension
    );

    $mail->send();

    respond(
        'alert-success',
        'Your application has been submitted successfully!'
    );

} catch (Exception $e) {
    error_log('Career mail error: ' . $mail->ErrorInfo);

    respond(
        'alert-danger',
        'Unable to submit application. Please try again.'
    );
}
 