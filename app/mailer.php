<?php
/** Gửi email qua PHPMailer. Nếu chưa cấu hình SMTP => ghi nội dung vào storage/logs/mail.log (tiện khi dev). */
declare(strict_types=1);

function mail_layout(string $title, string $contentHtml): string
{
    $name = e(cfg('app.name'));
    return '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1f2937;max-width:600px;margin:20px auto;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden">'
        . '<div style="background:#0d6efd;color:#fff;padding:18px 24px;font-size:20px;font-weight:bold">' . $name . '</div>'
        . '<div style="padding:28px 24px"><h2 style="margin-top:0;color:#0d6efd">' . e($title) . '</h2>' . $contentHtml . '</div>'
        . '<div style="background:#111827;color:#9ca3af;text-align:center;padding:14px;font-size:12px">&copy; ' . date('Y') . ' ' . $name . '. Tất cả quyền được bảo lưu.</div></div>';
}

/** @return array{ok:bool,logged:bool,error:?string} */
function mail_send(string $toEmail, string $toName, string $subject, string $html, string $alt = ''): array
{
    $m = cfg('mail');
    if (empty($m['enabled']) || empty($m['username']) || empty($m['password'])) {
        $entry = '[' . date('Y-m-d H:i:s') . "] TO: $toEmail | SUBJECT: $subject\n" . ($alt ?: strip_tags($html)) . "\n" . str_repeat('-', 60) . "\n";
        @file_put_contents(ROOT_PATH . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
        return ['ok' => true, 'logged' => true, 'error' => null];
    }

    require_once ROOT_PATH . '/vendor/autoload.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $m['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $m['username'];
        $mail->Password = $m['password'];
        $mail->SMTPSecure = $m['secure'] === 'tls' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = (int) $m['port'];
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($m['from_email'] ?: $m['username'], $m['from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $alt ?: strip_tags($html);
        $mail->send();
        return ['ok' => true, 'logged' => false, 'error' => null];
    } catch (Throwable $ex) {
        error_log('Mailer: ' . $ex->getMessage());
        return ['ok' => false, 'logged' => false, 'error' => $ex->getMessage()];
    }
}
