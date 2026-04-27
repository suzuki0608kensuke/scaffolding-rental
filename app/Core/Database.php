<?php
/**
 * Database — PDO シングルトン
 *
 * 全 DB アクセスはこのクラス経由で行う(設計方針: PD-2025-001 §2.1)。
 * 接続先は .env の DB_* 環境変数から決まる。
 *
 * 使用例:
 *   $db   = Database::getInstance();
 *   $rows = $db->fetchAll('SELECT * FROM customers WHERE is_active = ?', [1]);
 *
 *   $db->beginTransaction();
 *   try {
 *       $db->execute('UPDATE reservations SET status = ? WHERE id = ?', ['approved', $id]);
 *       $db->commit();
 *   } catch (Throwable $e) {
 *       $db->rollback();
 *       throw $e;
 *   }
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use RuntimeException;

class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $host   = $_ENV['DB_HOST']     ?? '';
        $port   = $_ENV['DB_PORT']     ?? '3306';
        $dbname = $_ENV['DB_DATABASE'] ?? '';
        $user   = $_ENV['DB_USERNAME'] ?? '';
        $pass   = $_ENV['DB_PASSWORD'] ?? '';

        if ($host === '' || $dbname === '' || $user === '') {
            throw new RuntimeException(
                '.env の DB_HOST / DB_DATABASE / DB_USERNAME が未設定です。'
                . '.env.example をコピーして .env を作成してください。'
            );
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbname);

        $this->pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // ★必須: 本物のプリペアドを使う(SQLi 対策)
        ]);
    }

    /** シングルトンインスタンスを取得する。 */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * プリペアドステートメントを実行して結果の PDOStatement を返す。
     * fetch/fetchAll/execute の内部実装でも利用される共通エントリ。
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** 1 行取得する。該当なしの場合 false を返す。 */
    public function fetch(string $sql, array $params = []): array|false
    {
        return $this->query($sql, $params)->fetch();
    }

    /** 複数行取得する。該当なしの場合は空配列。 */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /** INSERT / UPDATE / DELETE を実行する。 */
    public function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /** 直近の INSERT で発番された AUTO_INCREMENT 値。 */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    /** トランザクションを開始する。 */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /** 現在トランザクション中か(ネスト判定に使う)。 */
    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /** トランザクションをコミットする。 */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /** トランザクションをロールバックする。 */
    public function rollback(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * 生 PDO インスタンスを返す。FOR UPDATE 等で stmt を直接扱いたい場合の脱出口。
     * 通常は fetch/execute を使うこと。
     */
    public function pdo(): PDO
    {
        return $this->pdo;
    }

    private function __clone() {}

    public function __wakeup(): void
    {
        throw new RuntimeException('Database はシングルトンのため deserialize できません。');
    }
}
