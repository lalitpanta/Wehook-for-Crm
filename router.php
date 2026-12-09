<?php
$path = (string) parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
for ($i = 0; $i < 3; $i++) {
  $decodedPath = rawurldecode($path);
  if ($decodedPath === $path) {
    break;
  }
  $path = $decodedPath;
}
$path = str_replace("\\", "/", $path);

if (preg_match('~(?:^|/)\.[^/]*~', $path)) {
  http_response_code(404);
  exit;
}

return false;
