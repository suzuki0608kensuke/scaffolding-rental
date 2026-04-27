<?php
/**
 * 開発用シード: テスト仕入先 15 社を投入(冪等)
 *
 * 業種・地域に幅を持たせて UI 検証しやすい構成。
 * 既に同じ名前の仕入先が登録済みならスキップする。
 *
 * 実行: docker compose exec php php database/seeds/seed_suppliers.php
 */

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__, 2));
require ROOT_PATH . '/app/Core/App.php';
new App\Core\App();

use App\Core\Database;

$db = Database::getInstance();

$suppliers = [
    // ─── メイン仕入先(関東) ─────────────────────
    [
        'name'          => '足場部材商事 株式会社',
        'name_kana'     => 'アシバブザイショウジ カブシキガイシャ',
        'postal_code'   => '101-0001', 'address' => '東京都千代田区千代田1-1-1',
        'phone'         => '03-1111-2222', 'fax' => '03-1111-2223',
        'email'         => 'sales@ashiba-buzai.example.jp',
        'contact_name'  => '佐藤 太郎',
        'payment_terms' => '月末締め翌月末払い',
        'note'          => 'メイン仕入先。納期は通常 3 営業日。',
    ],
    [
        'name'          => '関東スチール販売 株式会社',
        'name_kana'     => 'カントウスチールハンバイ カブシキガイシャ',
        'postal_code'   => '210-0001', 'address' => '神奈川県川崎市川崎区本町2-2-2',
        'phone'         => '044-3333-4444', 'fax' => null,
        'email'         => 'order@kanto-steel.example.jp',
        'contact_name'  => '田中 花子',
        'payment_terms' => '月末締め翌々月10日払い',
        'note'          => 'クランプ・ジャッキ系の仕入に強み。',
    ],
    [
        'name'          => '東京安全資材 株式会社',
        'name_kana'     => 'トウキョウアンゼンシザイ カブシキガイシャ',
        'postal_code'   => '135-0061', 'address' => '東京都江東区豊洲3-3-3',
        'phone'         => '03-5555-6666', 'fax' => '03-5555-6667',
        'email'         => 'info@tokyo-anzen.example.jp',
        'contact_name'  => '高橋 健一',
        'payment_terms' => '月末締め翌月25日払い',
        'note'          => '簡易アサガオ・ガードフェンス等の安全用品専門。',
    ],
    [
        'name'          => '千葉スカフォード 株式会社',
        'name_kana'     => 'チバスカフォード カブシキガイシャ',
        'postal_code'   => '260-0013', 'address' => '千葉県千葉市中央区中央1-1-1',
        'phone'         => '043-7777-8888', 'fax' => null,
        'email'         => 'sales@chiba-scaffold.example.jp',
        'contact_name'  => '渡辺 由美',
        'payment_terms' => '月末締め翌月末払い(現金)',
        'note'          => '中古足場の買取・販売も対応可。',
    ],

    // ─── 関西 ──────────────────────────────────
    [
        'name'          => '大阪足場興業 株式会社',
        'name_kana'     => 'オオサカアシバコウギョウ カブシキガイシャ',
        'postal_code'   => '550-0001', 'address' => '大阪府大阪市西区土佐堀1-2-3',
        'phone'         => '06-2222-3333', 'fax' => '06-2222-3334',
        'email'         => 'osaka@ashiba-kogyo.example.jp',
        'contact_name'  => '山本 智也',
        'payment_terms' => '月末締め翌月末払い',
        'note'          => '関西の主仕入先。くさび式足場の品揃え豊富。',
    ],
    [
        'name'          => '関西安全用品工業 株式会社',
        'name_kana'     => 'カンサイアンゼンヨウヒンコウギョウ カブシキガイシャ',
        'postal_code'   => '530-0001', 'address' => '大阪府大阪市北区梅田4-4-4',
        'phone'         => '06-4444-5555', 'fax' => null,
        'email'         => 'kansai-anzen@example.jp',
        'contact_name'  => '中村 美咲',
        'payment_terms' => '20日締め翌月20日払い',
        'note'          => 'ヘルメット・ハーネス等の保護具も扱い。',
    ],

    // ─── 中部・東海 ────────────────────────────
    [
        'name'          => '中部スカフォールド 株式会社',
        'name_kana'     => 'チュウブスカフォールド カブシキガイシャ',
        'postal_code'   => '460-0008', 'address' => '愛知県名古屋市中区栄2-2-2',
        'phone'         => '052-9999-1111', 'fax' => '052-9999-1112',
        'email'         => 'chubu-scaffold@example.jp',
        'contact_name'  => '伊藤 翔太',
        'payment_terms' => '月末締め翌月末払い',
        'note'          => '東海エリアの大型現場向け。',
    ],
    [
        'name'          => '東海プラント機材 株式会社',
        'name_kana'     => 'トウカイプラントキザイ カブシキガイシャ',
        'postal_code'   => '420-0001', 'address' => '静岡県静岡市葵区追手町5-5',
        'phone'         => '054-1212-3434', 'fax' => null,
        'email'         => 'tokai-plant@example.jp',
        'contact_name'  => '松本 大輔',
        'payment_terms' => '末締め翌月末払い',
        'note'          => 'プラント・大規模工事向けトラス類。',
    ],

    // ─── 北海道・東北 ──────────────────────────
    [
        'name'          => '札幌仮設リース 株式会社',
        'name_kana'     => 'サッポロカセツリース カブシキガイシャ',
        'postal_code'   => '060-0001', 'address' => '北海道札幌市中央区北一条西2-1',
        'phone'         => '011-3333-7777', 'fax' => '011-3333-7778',
        'email'         => 'sapporo-kasetsu@example.jp',
        'contact_name'  => '小林 雅人',
        'payment_terms' => '月末締め翌月末払い',
        'note'          => '寒冷地仕様部材を取扱。雪荷重対応。',
    ],
    [
        'name'          => '北日本仮設機材 株式会社',
        'name_kana'     => 'キタニホンカセツキザイ カブシキガイシャ',
        'postal_code'   => '980-0021', 'address' => '宮城県仙台市青葉区中央1-1-1',
        'phone'         => '022-6666-9999', 'fax' => null,
        'email'         => 'kitanihon@example.jp',
        'contact_name'  => '加藤 健司',
        'payment_terms' => '月末締め翌月末払い',
        'note'          => '東北エリア配送網が強い。',
    ],

    // ─── 中国・四国 ────────────────────────────
    [
        'name'          => '西日本鋼材販売 株式会社',
        'name_kana'     => 'ニシニホンコウザイハンバイ カブシキガイシャ',
        'postal_code'   => '730-0011', 'address' => '広島県広島市中区基町5-5',
        'phone'         => '082-1414-2828', 'fax' => '082-1414-2829',
        'email'         => 'nishi-kozai@example.jp',
        'contact_name'  => '森田 隆',
        'payment_terms' => '20日締め翌月10日払い',
        'note'          => '鋼材直販。長尺パイプの調達に強み。',
    ],
    [
        'name'          => '中国地方足場販売 株式会社',
        'name_kana'     => 'チュウゴクチホウアシバハンバイ カブシキガイシャ',
        'postal_code'   => '700-0822', 'address' => '岡山県岡山市北区表町1-1-1',
        'phone'         => '086-5454-7676', 'fax' => null,
        'email'         => 'chugoku-ashiba@example.jp',
        'contact_name'  => '池田 宏',
        'payment_terms' => '月末締め翌月末払い',
        'note'          => '地元密着型。小ロットも対応。',
    ],

    // ─── 九州・沖縄 ────────────────────────────
    [
        'name'          => '九州足場ネットワーク 株式会社',
        'name_kana'     => 'キュウシュウアシバネットワーク カブシキガイシャ',
        'postal_code'   => '810-0001', 'address' => '福岡県福岡市中央区天神1-1-1',
        'phone'         => '092-7878-9090', 'fax' => '092-7878-9091',
        'email'         => 'kyushu-ashiba@example.jp',
        'contact_name'  => '橋本 修',
        'payment_terms' => '月末締め翌月25日払い',
        'note'          => '九州全域配送可。台風シーズンは要早期発注。',
    ],
    [
        'name'          => '沖縄建設資材 株式会社',
        'name_kana'     => 'オキナワケンセツシザイ カブシキガイシャ',
        'postal_code'   => '900-0001', 'address' => '沖縄県那覇市港町2-2-2',
        'phone'         => '098-1010-2020', 'fax' => null,
        'email'         => 'okinawa-shizai@example.jp',
        'contact_name'  => '比嘉 陽一',
        'payment_terms' => '月末締め翌々月末払い',
        'note'          => '台風対策仕様あり。本州からは船便のため納期2週間。',
    ],

    // ─── 中古・特化型 ──────────────────────────
    [
        'name'          => '関東中古足場センター',
        'name_kana'     => 'カントウチュウコアシバセンター',
        'postal_code'   => '270-0021', 'address' => '千葉県松戸市小金原9-9-9',
        'phone'         => '047-3838-4848', 'fax' => null,
        'email'         => 'kanto-chuko@example.jp',
        'contact_name'  => '岡田 良介',
        'payment_terms' => '現金/前払い',
        'note'          => '中古品の即納可。価格は新品の約60%。',
    ],
];

$inserted = $skipped = 0;
foreach ($suppliers as $s) {
    $exists = $db->fetch('SELECT id FROM suppliers WHERE name = ?', [$s['name']]);
    if ($exists !== false) {
        echo "[=] {$s['name']} は既存のためスキップ\n";
        $skipped++;
        continue;
    }
    $db->execute(
        'INSERT INTO suppliers
         (name, name_kana, postal_code, address, phone, fax, email,
          contact_name, payment_terms, note)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $s['name'], $s['name_kana'], $s['postal_code'], $s['address'],
            $s['phone'], $s['fax'] ?? null, $s['email'],
            $s['contact_name'], $s['payment_terms'], $s['note'],
        ]
    );
    echo "[+] {$s['name']} を登録\n";
    $inserted++;
}

$total = (int) ($db->fetch('SELECT COUNT(*) AS c FROM suppliers')['c'] ?? 0);
echo "\n完了: 新規 {$inserted} 件 / スキップ {$skipped} 件 / DB総件数 {$total} 件\n";
