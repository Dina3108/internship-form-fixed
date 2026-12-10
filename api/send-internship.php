<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $clean = static function (string $key) use ($data): string {
        $val = $data[$key] ?? '';
        return is_string($val) ? trim($val) : '';
    };

    $fullName      = $clean('fullName');
    $email         = $clean('email');
    $phone         = $clean('phone');
    $college       = $clean('college');
    $track         = $clean('track');
    $duration      = $clean('duration');
    $portfolioLink = $clean('portfolioLink');
    $intro         = $clean('intro');

    $missing = [];
    if ($fullName === '') $missing[] = 'Full Name';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $missing[] = 'Valid Email Address';
    if ($phone === '') $missing[] = 'Phone / WhatsApp';
    if ($college === '') $missing[] = 'College & Degree';
    if ($track === '') $missing[] = 'Internship Track';

    if ($missing !== []) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'Please provide: ' . implode(', ', $missing) . '.'
        ]);
        exit;
    }

    if ($portfolioLink !== '' && !filter_var($portfolioLink, FILTER_VALIDATE_URL)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'GitHub / Portfolio / Resume Link must be a valid URL.'
        ]);
        exit;
    }

    $record = [
        'id'            => bin2hex(random_bytes(8)),
        'submittedAt'   => gmdate('c'),
        'fullName'      => $fullName,
        'email'         => $email,
        'phone'         => $phone,
        'college'       => $college,
        'track'         => $track,
        'duration'      => $duration,
        'portfolioLink' => $portfolioLink,
        'intro'         => $intro,
    ];

    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir) && !mkdir($dataDir, 0755, true) && !is_dir($dataDir)) {
        throw new RuntimeException('Unable to initialize storage directory.');
    }

    $logFile = $dataDir . '/applications.jsonl';
    $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    if (file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Unable to write application record.');
    }

    // Optional mail notification: never fail the submission if local MTA is not configured
    $mailSent = false;
    if (function_exists('mail')) {
        $to = 'hr@adhocsoftwares.com';
        $subject = "Internship Application: {$fullName} ({$track})";
        $body = "Name: {$fullName}\nEmail: {$email}\nPhone: {$phone}\nCollege: {$college}\n"
              . "Track: {$track}\nDuration: {$duration}\nLink: {$portfolioLink}\n\nIntro:\n{$intro}\n";
        $headers = "From: no-reply@adhocsoftwares.com\r\nReply-To: {$email}\r\n";
        $mailSent = @mail($to, $subject, $body, $headers);
    }

    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'id' => $record['id'],
        'mailSent' => $mailSent,
        'message' => 'Application submitted successfully!'
    ]);
} catch (Throwable $e) {
    error_log('[send-internship.php] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Server error while saving application. Please try again later.'
    ]);
}

