<?php
/**
 * PdfService — PDF 生成(mPDF を使用)
 *
 * 依存: mpdf/mpdf (composer.json に記載済み)
 *   コンテナ内で `composer install` を実行してから利用してください。
 *
 * mPDF が未インストールの場合は HTML をそのまま storage/pdfs/*.html に保存し、
 * 「PDF 化は composer install 後に有効化されます」と note を返す(開発時のフォールバック)。
 *
 * 設計方針: PD-2025-001 §5.1 ディレクトリトラバーサル対策のため、
 *   ファイル名はサーバ側で組み立てる(ユーザー入力を直接使わない)。
 */

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

class PdfService
{
    private string $outputDir;

    public function __construct(?string $outputDir = null)
    {
        $this->outputDir = $outputDir ?? (STORAGE_PATH . '/pdfs');
        if (!is_dir($this->outputDir) && !@mkdir($this->outputDir, 0775, true) && !is_dir($this->outputDir)) {
            throw new RuntimeException("PDF 出力ディレクトリを作成できません: {$this->outputDir}");
        }
    }

    /**
     * HTML から PDF を生成し保存パスを返す。
     *
     * @param string $html       PDF 化する HTML(<html>...</html> を含む完全な文書)
     * @param string $documentNo 'Q-2025-00001' などの書類番号(ファイル名に使用)
     * @return string 保存された PDF/HTML の絶対パス
     */
    public function generate(string $html, string $documentNo): string
    {
        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $documentNo);
        $pdfPath  = $this->outputDir . '/' . $safeName . '.pdf';

        if (class_exists(\Mpdf\Mpdf::class)) {
            try {
                $mpdf = new \Mpdf\Mpdf([
                    'mode'          => 'utf-8',
                    'format'        => 'A4',
                    'tempDir'       => sys_get_temp_dir(),
                    'default_font'  => 'sans-serif',
                ]);
                $mpdf->WriteHTML($html);
                $mpdf->Output($pdfPath, \Mpdf\Output\Destination::FILE);
                return $pdfPath;
            } catch (Throwable $e) {
                throw new RuntimeException('PDF 生成に失敗しました: ' . $e->getMessage(), 0, $e);
            }
        }

        // フォールバック: HTML として保存(composer install 前用)
        $htmlPath = $this->outputDir . '/' . $safeName . '.html';
        file_put_contents($htmlPath, $html);
        return $htmlPath;
    }

    /** 保存ファイルをブラウザに送信(View からのダウンロード用)。 */
    public function sendFile(string $path, string $downloadName): never
    {
        if (!is_file($path)) {
            http_response_code(404);
            exit('ファイルが見つかりません');
        }
        $isPdf = str_ends_with($path, '.pdf');
        header('Content-Type: ' . ($isPdf ? 'application/pdf' : 'text/html; charset=utf-8'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . rawurlencode($downloadName) . '"');
        readfile($path);
        exit;
    }
}
