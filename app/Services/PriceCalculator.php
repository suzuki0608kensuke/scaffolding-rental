<?php
/**
 * PriceCalculator — 料金計算(STEP1〜6 を固定順序で適用)
 *
 * 設計方針: BD-2025-001 §4 / PD-2025-001 §3.2
 *   STEP 1: 基本料金       = 単価(顧客別 or デフォルト) × 数量 × 日数
 *   STEP 2: 繁忙期割増     重複日数を按分して加算
 *   STEP 3: 長期割引       貸出日数に応じた段階的割引
 *   STEP 4: キャンペーン   複数該当時は最大割引1件のみ
 *   STEP 5: 運搬費加算     小計 + transportFee
 *   STEP 6: 消費税加算     × tax_rate(切り捨て)
 *
 * 端数: 各 STEP で発生する小数は (int)floor で切り捨て。
 *
 * 使用例:
 *   $calc = new PriceCalculator();
 *   $result = $calc->calculate(
 *       items: [
 *           ['material_id' => 5, 'quantity' => 100, 'price_per_day' => null],
 *           ['material_id' => 7, 'quantity' => 50,  'price_per_day' => 200], // 単価上書き
 *       ],
 *       startDate: '2026-05-01',
 *       endDate:   '2026-05-15',
 *       transportFee: 5000,
 *       customerId: 1,
 *   );
 */

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateTimeImmutable;

class PriceCalculator
{
    public const TAX_RATE = 0.10;

    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * 見積/請求金額を計算する。
     *
     * @param list<array{material_id:int, quantity:int, price_per_day?:?int}> $items
     * @return array{
     *   days:int, items:list<array>, subtotal:int, transport_fee:int,
     *   tax_rate:float, tax_amount:int, total_amount:int, applied_rules:array
     * }
     */
    public function calculate(
        array $items,
        string $startDate,
        string $endDate,
        int $transportFee,
        int $customerId
    ): array {
        $days = $this->calcDays($startDate, $endDate);
        $busyRules    = $this->loadBusyRules($startDate, $endDate);
        $longTermRule = $this->pickLongTermRule($days);
        $campaignRule = $this->pickCampaignRule($startDate, $endDate);

        $resultItems = [];
        $subtotal    = 0;

        foreach ($items as $item) {
            $materialId = (int) $item['material_id'];
            $quantity   = (int) $item['quantity'];
            $unitPrice  = isset($item['price_per_day']) && $item['price_per_day'] !== null
                ? (int) $item['price_per_day']
                : $this->resolveUnitPrice($materialId, $customerId);

            // STEP 1
            $base = $this->calcBase($unitPrice, $quantity, $days);

            // STEP 2: 繁忙期割増(重複日数を按分)
            $busyAdd = 0;
            foreach ($busyRules as $r) {
                $overlap = $this->overlapDays($startDate, $endDate, $r['valid_from'], $r['valid_until']);
                if ($overlap <= 0 || $r['adjustment_type'] !== 'percent') {
                    continue;
                }
                $portion = (int) floor($base * ($overlap / $days));
                $busyAdd += (int) floor($portion * ((float) $r['adjustment_value'] / 100));
            }
            $afterBusy = $base + $busyAdd;

            // STEP 3: 長期割引
            $longDiscount = 0;
            if ($longTermRule !== null && $longTermRule['adjustment_type'] === 'percent') {
                $longDiscount = (int) floor($afterBusy * abs((float) $longTermRule['adjustment_value']) / 100);
            }
            $afterLongTerm = $afterBusy - $longDiscount;

            // STEP 4: キャンペーン割引
            $campaignDiscount = 0;
            if ($campaignRule !== null && $campaignRule['adjustment_type'] === 'percent') {
                $campaignDiscount = (int) floor($afterLongTerm * abs((float) $campaignRule['adjustment_value']) / 100);
            }
            $afterCampaign = $afterLongTerm - $campaignDiscount;

            $resultItems[] = [
                'material_id'      => $materialId,
                'quantity'         => $quantity,
                'price_per_day'    => $unitPrice,
                'days'             => $days,
                'base_amount'      => $base,
                'busy_season_add'  => $busyAdd,
                'long_term_off'    => $longDiscount,
                'campaign_off'     => $campaignDiscount,
                'amount'           => $afterCampaign,
            ];
            $subtotal += $afterCampaign;
        }

        // STEP 5: 運搬費
        $beforeTax = $subtotal + $transportFee;

        // STEP 6: 消費税(切り捨て)
        $taxAmount   = (int) floor($beforeTax * self::TAX_RATE);
        $totalAmount = $beforeTax + $taxAmount;

        return [
            'days'          => $days,
            'items'         => $resultItems,
            'subtotal'      => $subtotal,
            'transport_fee' => $transportFee,
            'tax_rate'      => self::TAX_RATE * 100,
            'tax_amount'    => $taxAmount,
            'total_amount'  => $totalAmount,
            'applied_rules' => [
                'busy_season' => array_map(static fn(array $r): array => [
                    'id' => (int) $r['id'], 'name' => (string) $r['name'],
                    'value' => (float) $r['adjustment_value'],
                ], $busyRules),
                'long_term' => $longTermRule !== null ? [
                    'id' => (int) $longTermRule['id'], 'name' => (string) $longTermRule['name'],
                    'value' => (float) $longTermRule['adjustment_value'],
                ] : null,
                'campaign' => $campaignRule !== null ? [
                    'id' => (int) $campaignRule['id'], 'name' => (string) $campaignRule['name'],
                    'value' => (float) $campaignRule['adjustment_value'],
                ] : null,
            ],
        ];
    }

    // -----------------------------------------------------------------
    // 個別 STEP / ヘルパ(設計の API シグネチャに合わせて public 公開)
    // -----------------------------------------------------------------

    /** STEP 1: 基本料金。 */
    public function calcBase(int $unitPrice, int $quantity, int $days): int
    {
        return $unitPrice * $quantity * $days;
    }

    /** 貸出日数(両端含む)。 */
    public function calcDays(string $start, string $end): int
    {
        $s = new DateTimeImmutable($start);
        $e = new DateTimeImmutable($end);
        return (int) $s->diff($e)->days + 1;
    }

    /**
     * 顧客別単価 → なければ部材デフォルト単価を返す。
     * 顧客別単価は valid_from/valid_until を当日でフィルタ。
     */
    public function resolveUnitPrice(int $materialId, int $customerId): int
    {
        $row = $this->db->fetch(
            'SELECT price_per_day
             FROM customer_prices
             WHERE customer_id = ? AND material_id = ? AND is_active = 1
               AND (valid_from  IS NULL OR valid_from  <= CURDATE())
               AND (valid_until IS NULL OR valid_until >= CURDATE())
             ORDER BY valid_from DESC
             LIMIT 1',
            [$customerId, $materialId]
        );
        if ($row !== false) {
            return (int) $row['price_per_day'];
        }
        $row = $this->db->fetch(
            'SELECT default_price_per_day FROM materials WHERE id = ?',
            [$materialId]
        );
        return $row !== false ? (int) $row['default_price_per_day'] : 0;
    }

    /** 指定期間と重なる繁忙期割増ルールを優先度順に取得。 */
    private function loadBusyRules(string $startDate, string $endDate): array
    {
        return $this->db->fetchAll(
            'SELECT id, name, adjustment_type, adjustment_value, valid_from, valid_until
             FROM price_rules
             WHERE rule_type = "peak_surcharge" AND is_active = 1
               AND (valid_from  IS NULL OR valid_from  <= ?)
               AND (valid_until IS NULL OR valid_until >= ?)
             ORDER BY priority DESC, id ASC',
            [$endDate, $startDate]
        );
    }

    /** 該当する長期割引のうち、min_days 最大のものを 1 件採用。 */
    private function pickLongTermRule(int $days): ?array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, name, adjustment_type, adjustment_value, min_days
             FROM price_rules
             WHERE rule_type = "long_term_discount" AND is_active = 1
               AND (min_days IS NULL OR min_days <= ?)
             ORDER BY min_days DESC, ABS(adjustment_value) DESC, id ASC
             LIMIT 1',
            [$days]
        );
        return $rows[0] ?? null;
    }

    /** 期間に重なるキャンペーンのうち、最大割引率 1 件を採用。 */
    private function pickCampaignRule(string $startDate, string $endDate): ?array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, name, adjustment_type, adjustment_value
             FROM price_rules
             WHERE rule_type = "campaign" AND is_active = 1
               AND (valid_from  IS NULL OR valid_from  <= ?)
               AND (valid_until IS NULL OR valid_until >= ?)
             ORDER BY ABS(adjustment_value) DESC, id ASC
             LIMIT 1',
            [$endDate, $startDate]
        );
        return $rows[0] ?? null;
    }

    /** 期間 [a1..a2] と [b1..b2] の重複日数(両端含む)。 b が null なら 0。 */
    private function overlapDays(string $a1, string $a2, ?string $b1, ?string $b2): int
    {
        if ($b1 === null || $b2 === null) {
            return 0;
        }
        $start = max($a1, $b1);
        $end   = min($a2, $b2);
        if ($start > $end) {
            return 0;
        }
        return (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days + 1;
    }
}
