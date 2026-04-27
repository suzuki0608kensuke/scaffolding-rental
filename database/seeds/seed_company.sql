-- 自社マスタの初期サンプルデータ(冪等。常に id=1 を上書き)
SET NAMES utf8mb4;

INSERT INTO company_settings (
    id, name, name_kana, postal_code, address, phone, fax, email,
    representative_name, tax_registration_number,
    bank_name, bank_branch, bank_account_type, bank_account_number, bank_account_holder,
    note
) VALUES (
    1,
    '足場レンタル株式会社',
    'アシバレンタル カブシキガイシャ',
    '100-0001',
    '東京都千代田区千代田1-1-1 足場ビル5F',
    '03-1234-5678',
    '03-1234-5679',
    'info@ashiba-rental.example.jp',
    '山田 太郎',
    'T1234567890123',
    'みずほ銀行',
    '東京営業部',
    '普通',
    '1234567',
    'カ）アシバレンタル',
    'お振込手数料は貴社にてご負担ください。締め日翌月末日払いにてお願い申し上げます。'
)
ON DUPLICATE KEY UPDATE
    name=VALUES(name),
    name_kana=VALUES(name_kana),
    postal_code=VALUES(postal_code),
    address=VALUES(address),
    phone=VALUES(phone),
    fax=VALUES(fax),
    email=VALUES(email),
    representative_name=VALUES(representative_name),
    tax_registration_number=VALUES(tax_registration_number),
    bank_name=VALUES(bank_name),
    bank_branch=VALUES(bank_branch),
    bank_account_type=VALUES(bank_account_type),
    bank_account_number=VALUES(bank_account_number),
    bank_account_holder=VALUES(bank_account_holder),
    note=VALUES(note);
