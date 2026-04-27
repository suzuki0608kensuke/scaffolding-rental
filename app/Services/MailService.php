<?php
declare(strict_types=1);

namespace App\Services;

/**
 * MailService — Amazon SES 経由のメール送信(Phase 3 で本実装)
 *
 * 現状: storage/logs/mail.log に内容を書き出すだけのスタブ。
 * Phase 2/3 で AWS SDK for PHP を導入して send() を実装する。
 *
 * 使用例:
 *   $mail = new MailService();
 *   $mail->send('to@example.com', '予約承認のお知らせ', $body);
 */
class MailService
{
    public function send(string $to, string $subject, string $body, ?string $from = null): bool
    {
        $from ??= 'no-reply@scaffolding-rental.local';
        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $entry = sprintf(
            "[%s] FROM=%s TO=%s\nSubject: %s\n%s\n---\n",
            date('Y-m-d H:i:s'),
            $from,
            $to,
            $subject,
            $body
        );
        @file_put_contents($logDir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
        return true;
    }

    public function sendApprovalMail(array $reservation, array $customer): bool
    {
        $body = sprintf(
            "%s 様\n\nご予約 %s が承認されました。\n貸出開始日: %s\n貸出終了日: %s\n\nよろしくお願いいたします。",
            $customer['company_name'] ?? '',
            $reservation['reservation_no'] ?? '',
            $reservation['start_date'] ?? '',
            $reservation['end_date'] ?? ''
        );
        return $this->send(
            (string) ($customer['email'] ?? ''),
            '【足場レンタル】予約承認のお知らせ',
            $body
        );
    }

    public function sendRejectionMail(array $reservation, array $customer, string $reason): bool
    {
        $body = sprintf(
            "%s 様\n\nご予約 %s について、以下の理由により承認できませんでした。\n\n[却下理由]\n%s\n\nお手数ですが、内容をご確認の上、再申請をご検討ください。",
            $customer['company_name'] ?? '',
            $reservation['reservation_no'] ?? '',
            $reason
        );
        return $this->send(
            (string) ($customer['email'] ?? ''),
            '【足場レンタル】予約のお知らせ',
            $body
        );
    }
}
