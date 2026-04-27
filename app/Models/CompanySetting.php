<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * CompanySetting — 自社マスタ(常に id=1 の単一レコード)
 */
class CompanySetting
{
    public static function get(): array
    {
        $row = Database::getInstance()->fetch('SELECT * FROM company_settings WHERE id = 1');
        return $row !== false ? $row : self::defaults();
    }

    public static function update(array $data): void
    {
        $existing = Database::getInstance()->fetch('SELECT id FROM company_settings WHERE id = 1');
        if ($existing === false) {
            self::insertDefault();
        }
        Database::getInstance()->execute(
            'UPDATE company_settings SET
                name=?, name_kana=?, postal_code=?, address=?, phone=?, fax=?, email=?,
                representative_name=?, tax_registration_number=?,
                bank_name=?, bank_branch=?, bank_account_type=?, bank_account_number=?, bank_account_holder=?,
                note=?
             WHERE id = 1',
            [
                $data['name'],
                $data['name_kana']           ?? null,
                $data['postal_code']         ?? null,
                $data['address']             ?? null,
                $data['phone']               ?? null,
                $data['fax']                 ?? null,
                $data['email']               ?? null,
                $data['representative_name'] ?? null,
                $data['tax_registration_number'] ?? null,
                $data['bank_name']           ?? null,
                $data['bank_branch']         ?? null,
                $data['bank_account_type']   ?? '普通',
                $data['bank_account_number'] ?? null,
                $data['bank_account_holder'] ?? null,
                $data['note']                ?? null,
            ]
        );
    }

    private static function defaults(): array
    {
        return [
            'id' => 1, 'name' => '足場レンタル株式会社', 'name_kana' => '',
            'postal_code' => '', 'address' => '', 'phone' => '', 'fax' => '', 'email' => '',
            'representative_name' => '', 'tax_registration_number' => '',
            'bank_name' => '', 'bank_branch' => '', 'bank_account_type' => '普通',
            'bank_account_number' => '', 'bank_account_holder' => '', 'note' => '',
        ];
    }

    private static function insertDefault(): void
    {
        Database::getInstance()->execute(
            'INSERT INTO company_settings (id, name) VALUES (1, "(自社名未設定)")'
        );
    }
}
