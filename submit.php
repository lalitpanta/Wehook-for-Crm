<?php
header("Content-Type: application/json");

$envFile = __DIR__ . "/.env";
if (is_file($envFile) && is_readable($envFile)) {
  foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = ltrim($line, "\xEF\xBB\xBF \t");
    if ($line === "" || $line[0] === "#" || strpos($line, "=") === false) {
      continue;
    }

    if (stripos($line, "export ") === 0) {
      $line = substr($line, 7);
    }
    [$name, $value] = explode("=", $line, 2);
    $name = trim($name);
    $value = trim($value);
    if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
      $value = substr($value, 1, -1);
    }

    $normalizedName = strtolower(preg_replace("/[^a-z0-9]/i", "", $name));
    $aliases = [
      "email" => "SMTP_USERNAME",
      "username" => "SMTP_USERNAME",
      "password" => "SMTP_PASSWORD",
      "apikey" => "CRM_API_KEY",
    ];
    if (isset($aliases[$normalizedName])) {
      $name = $aliases[$normalizedName];
    } elseif (!preg_match("/^[A-Za-z_][A-Za-z0-9_]*$/", $name)) {
      continue;
    }

    $existingValue = getenv($name);
    if ($existingValue === false || $existingValue === "") {
      putenv($name . "=" . $value);
    }
  }
}

$autoload = __DIR__ . "/vendor/autoload.php";
if (is_file($autoload)) {
  require_once $autoload;
}

$API_KEY = getenv("CRM_API_KEY");
$ENDPOINT = "https://crm.megaweblink.com.np/api/public/lead-intake";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  http_response_code(405);
  echo json_encode(["ok" => false, "error" => "Method not allowed"]);
  exit;
}

if (!$API_KEY) {
  error_log("Lead intake is not configured: CRM_API_KEY is missing");
  http_response_code(500);
  echo json_encode(["ok" => false, "error" => "Lead intake is not configured"]);
  exit;
}

$in = json_decode(file_get_contents("php://input"), true) ?: [];

// Honeypot: pretend success for bots
if (!empty($in["website"])) { echo json_encode(["ok" => true]); exit; }

$clean = fn($k, $max) => mb_substr(trim((string)($in[$k] ?? "")), 0, $max);
$lead = [
  "name"    => $clean("name", 120),
  "email"   => $clean("email", 160),
  "phone"   => $clean("phone", 40),
  "company" => $clean("company", 160),
  "message" => $clean("message", 3000),
];

if ($lead["name"] === "" || !filter_var($lead["email"], FILTER_VALIDATE_EMAIL) || $lead["message"] === "") {
  http_response_code(422);
  echo json_encode(["ok" => false, "error" => "Missing or invalid fields"]);
  exit;
}

$ch = curl_init($ENDPOINT);
curl_setopt_array($ch, [
  CURLOPT_POST           => true,
  CURLOPT_HTTPHEADER     => ["Content-Type: application/json", "X-Api-Key: $API_KEY"],
  CURLOPT_POSTFIELDS     => json_encode($lead),
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT        => 15,
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($body === false || $code < 200 || $code >= 300) {
  error_log("Lead intake failed ($code): $err");
  http_response_code(502);
  echo json_encode(["ok" => false, "error" => "CRM request failed"]);
  exit;
}

$smtpUsername = getenv("SMTP_USERNAME") ?: "cadetlalit311@gmail.com";
$smtpPassword = trim((string) getenv("SMTP_PASSWORD"));
$smtpPassword = str_replace(" ", "", $smtpPassword);
$smtpRecipient = getenv("SMTP_TO") ?: $smtpUsername;
$smtpFrom = getenv("SMTP_FROM") ?: $smtpUsername;

if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
  error_log("Lead notification failed: PHPMailer is not installed; run composer install");
} elseif ($smtpPassword === "") {
  error_log("Lead notification is not configured: SMTP_PASSWORD is missing");
} else {
  try {
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = getenv("SMTP_HOST") ?: "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUsername;
    $mail->Password = $smtpPassword;
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) (getenv("SMTP_PORT") ?: 587);
    $mail->Timeout = 15;
    $mail->CharSet = \PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    $mail->setFrom($smtpFrom, "MegaWebLink Website");
    $mail->addAddress($smtpRecipient);
    $mail->addReplyTo($lead["email"], $lead["name"]);
    $mail->Subject = "New website lead";
    $mail->Body = implode("\n", [
      "A new lead was submitted through the website.",
      "",
      "Name: " . $lead["name"],
      "Email: " . $lead["email"],
      "Phone: " . $lead["phone"],
      "Company: " . $lead["company"],
      "",
      "Message:",
      $lead["message"],
    ]);
    $mail->send();
  } catch (\Throwable $e) {
    error_log("Lead notification failed: " . $e->getMessage());
  }
}

echo json_encode(["ok" => true]);
