<?php
/**
 * API / PostalController — 郵便番号 → 住所検索(zipcloud プロキシ)
 *
 *   GET /api/postal?zipcode=1000001
 *
 * ブラウザから直接 zipcloud を呼ぶと CORS / ネットワーク制限で失敗する環境が
 * あるため、サーバ経由で取得することで安定化する。
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;

class PostalController extends Controller
{
    public function lookup(): void
    {
        Auth::requireLogin();

        $zip = preg_replace('/[^0-9]/', '', (string) Request::get('zipcode', ''));
        if (strlen((string) $zip) !== 7) {
            $this->jsonError('郵便番号は7桁の数字で指定してください。');
        }

        $url = 'https://zipcloud.ibsnet.co.jp/api/search?zipcode=' . urlencode($zip);
        $ctx = stream_context_create([
            'http' => [
                'timeout'    => 5,
                'user_agent' => 'ScaffoldingRental/1.0',
            ],
            'ssl'  => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            $this->jsonError('住所検索サービスへの接続に失敗しました。', 502);
        }

        $json = json_decode($body, true);
        if (!is_array($json) || ($json['status'] ?? 0) !== 200) {
            $this->json(['success' => false, 'message' => (string) ($json['message'] ?? '住所検索に失敗しました')], 200);
        }
        if (empty($json['results'])) {
            $this->json(['success' => false, 'message' => '該当する住所が見つかりませんでした']);
        }

        $r = $json['results'][0];
        $this->json([
            'success' => true,
            'zipcode' => $zip,
            'address' => ($r['address1'] ?? '') . ($r['address2'] ?? '') . ($r['address3'] ?? ''),
        ]);
    }
}
