<?php
/**
 * Admin / MaterialController — 部材マスタ管理 (A-07 / A-08)
 *
 *   GET  /admin/materials              一覧
 *   GET  /admin/materials/create       新規登録フォーム
 *   POST /admin/materials              新規登録実行
 *   GET  /admin/materials/{id}/edit    編集フォーム
 *   POST /admin/materials/{id}/edit    更新
 *   POST /admin/materials/{id}/delete  論理削除(is_active=0)
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\Material;
use App\Services\LogService;

class MaterialController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/materials/index', [
            'materials' => Material::findAll(),
            'success'   => Session::getFlash('success'),
        ]);
    }

    public function showCreate(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/materials/form', [
            'mode'     => 'create',
            'material' => null,
            'old'      => (array) Session::getFlash('_old', []),
            'error'    => Session::getFlash('error'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $data = $this->collectFormData();
        $err  = $this->validate($data, null);
        if ($err !== null) {
            Session::flash('error', $err);
            Session::flash('_old', $data);
            $this->redirect('/admin/materials/create');
        }

        // 画像アップロード(任意)
        try {
            $uploaded = $this->handleImageUpload();
            if ($uploaded !== null) {
                $data['image_path'] = $uploaded;
            }
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('_old', $data);
            $this->redirect('/admin/materials/create');
        }

        $userId = (int) Auth::getUser()['id'];
        $newId  = Material::create($data, $userId);

        (new LogService())->record('material.create', 'materials', $newId, null, $data);
        Session::flash('success', "部材「{$data['name']}」を登録しました。");
        $this->redirect('/admin/materials');
    }

    public function showEdit(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $material = Material::findById($id);
        if ($material === null) {
            $this->notFound();
        }
        $this->view('admin/materials/form', [
            'mode'      => 'edit',
            'material'  => $material,
            'suppliers' => \App\Models\SupplierMaterial::findSuppliersForMaterial($id),
            'old'       => (array) Session::getFlash('_old', []),
            'error'     => Session::getFlash('error'),
        ]);
    }

    public function update(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $material = Material::findById($id);
        if ($material === null) {
            $this->notFound();
        }

        $data = $this->collectFormData();
        $data['is_active'] = (int) Request::post('is_active', 1) === 1 ? 1 : 0;

        $err = $this->validate($data, $id);
        if ($err !== null) {
            Session::flash('error', $err);
            Session::flash('_old', $data);
            $this->redirect('/admin/materials/' . $id . '/edit');
        }

        // 画像アップロード処理
        try {
            $uploaded = $this->handleImageUpload();
            if ($uploaded !== null) {
                // 旧画像を削除
                $this->deleteOldImage((string) ($material['image_path'] ?? ''));
                $data['image_path'] = $uploaded;
            } elseif ((int) Request::post('remove_image', 0) === 1) {
                // 「画像を削除」チェックされている
                $this->deleteOldImage((string) ($material['image_path'] ?? ''));
                $data['image_path'] = null;
            } else {
                // アップロードも削除指定もなし → 既存維持
                $data['image_path'] = $material['image_path'] ?? null;
            }
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('_old', $data);
            $this->redirect('/admin/materials/' . $id . '/edit');
        }

        $userId = (int) Auth::getUser()['id'];
        Material::update($id, $data, $userId);

        (new LogService())->record('material.update', 'materials', $id, $material, $data);
        Session::flash('success', "部材「{$data['name']}」を更新しました。");
        $this->redirect('/admin/materials');
    }

    /**
     * $_FILES['image'] を public/uploads/materials/ へ保存し相対パス(uploads/materials/xxx)を返す。
     * アップロードされていない場合は null。失敗時は RuntimeException。
     */
    private function handleImageUpload(): ?string
    {
        $file = $_FILES['image'] ?? null;
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('画像のアップロードに失敗しました(エラーコード ' . (int) $file['error'] . ')');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('不正なアップロードです');
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new \RuntimeException('画像サイズは 5MB 以内にしてください');
        }
        $type = mime_content_type($file['tmp_name']);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];
        if (!isset($extMap[$type])) {
            throw new \RuntimeException('画像形式は JPEG / PNG / WEBP / GIF のみ対応しています');
        }
        $ext = $extMap[$type];
        $dir = ROOT_PATH . '/public/uploads/materials';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('保存先ディレクトリを作成できません');
        }
        $filename = sprintf('mat_%s.%s', bin2hex(random_bytes(8)), $ext);
        $dest     = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException('画像の保存に失敗しました');
        }
        return 'uploads/materials/' . $filename;
    }

    /** 旧画像ファイルを削除(失敗しても無視)。 */
    private function deleteOldImage(string $relPath): void
    {
        if ($relPath === '' || !str_starts_with($relPath, 'uploads/materials/')) {
            return;
        }
        $abs = ROOT_PATH . '/public/' . $relPath;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }

    public function delete(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $material = Material::findById($id);
        if ($material === null) {
            $this->notFound();
        }

        Material::softDelete($id);
        (new LogService())->record('material.delete', 'materials', $id, $material, null);
        Session::flash('success', "部材「{$material['name']}」を無効化しました。");
        $this->redirect('/admin/materials');
    }

    /** GET /admin/materials/bulk-upload — ZIP 一括画像アップロード画面 */
    public function showBulkUpload(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->view('admin/materials/bulk_upload', [
            'materials' => Material::findAll(),
            'result'    => Session::getFlash('bulk_result'),
            'error'     => Session::getFlash('error'),
        ]);
    }

    /** POST /admin/materials/bulk-upload — ZIP を解凍して部材コードでマッチング */
    public function bulkUpload(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $zip = $_FILES['zip_file'] ?? null;
        if ($zip === null || ($zip['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Session::flash('error', 'ZIP ファイルを選択してください。');
            $this->redirect('/admin/materials/bulk-upload');
        }
        if ($zip['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'ZIP のアップロードに失敗しました(エラーコード ' . (int) $zip['error'] . ')');
            $this->redirect('/admin/materials/bulk-upload');
        }
        if ($zip['size'] > 100 * 1024 * 1024) {
            Session::flash('error', 'ZIP は 100MB 以内にしてください。');
            $this->redirect('/admin/materials/bulk-upload');
        }

        $overwrite = (int) Request::post('overwrite', 0) === 1;

        // 一時展開ディレクトリ
        $tmpDir = sys_get_temp_dir() . '/mat_zip_' . uniqid('', true);
        if (!@mkdir($tmpDir, 0700, true)) {
            Session::flash('error', '一時ディレクトリを作成できません。');
            $this->redirect('/admin/materials/bulk-upload');
        }

        try {
            $za = new \ZipArchive();
            if ($za->open($zip['tmp_name']) !== true) {
                throw new \RuntimeException('ZIP ファイルを開けません(破損している可能性)');
            }
            // ZIP bomb 対策: ファイル数 + 合計展開サイズの上限
            if ($za->numFiles > 1000) {
                $za->close();
                throw new \RuntimeException('ZIP 内のファイル数が多すぎます(1000 ファイルまで)');
            }
            if (!$za->extractTo($tmpDir)) {
                $za->close();
                throw new \RuntimeException('ZIP の解凍に失敗しました');
            }
            $za->close();

            $result = $this->processExtractedImages($tmpDir, $overwrite);
        } catch (\Throwable $e) {
            $this->cleanupDir($tmpDir);
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/materials/bulk-upload');
        }

        $this->cleanupDir($tmpDir);

        (new LogService())->record('material.bulk_upload_images', 'materials', null, null, [
            'matched'   => count($result['matched']),
            'skipped'   => count($result['skipped']),
            'unmatched' => count($result['unmatched']),
            'overwrite' => $overwrite,
        ]);

        Session::flash('bulk_result', $result);
        $this->redirect('/admin/materials/bulk-upload');
    }

    /**
     * 展開済みディレクトリから画像を探し、ファイル名(拡張子なし)を部材コードとしてマッチング。
     *
     * @return array{matched:list<array>, skipped:list<array>, unmatched:list<string>, total_images:int}
     */
    private function processExtractedImages(string $extractedDir, bool $overwrite): array
    {
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        $matched = $skipped = $unmatched = [];
        $iter = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($extractedDir, \FilesystemIterator::SKIP_DOTS)
        );

        $destDir = ROOT_PATH . '/public/uploads/materials';
        if (!is_dir($destDir) && !@mkdir($destDir, 0775, true) && !is_dir($destDir)) {
            throw new \RuntimeException('画像保存ディレクトリを作成できません');
        }

        $totalImages = 0;
        foreach ($iter as $file) {
            if (!$file->isFile()) continue;
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) continue;
            $totalImages++;

            $codeFromName = pathinfo($file->getFilename(), PATHINFO_FILENAME);
            $material = Material::findByCode($codeFromName);
            $srcPath = $file->getPathname();

            if ($material === null) {
                $unmatched[] = $file->getFilename();
                continue;
            }
            if (!$overwrite && !empty($material['image_path'])) {
                $skipped[] = [
                    'name' => (string) $material['name'],
                    'code' => $codeFromName,
                    'reason' => '既存画像あり',
                ];
                continue;
            }

            // MIME 検証
            $mime = mime_content_type($srcPath);
            if (!isset($extMap[$mime])) {
                $unmatched[] = $file->getFilename() . '(画像形式が不正)';
                continue;
            }

            // 旧画像を削除
            if (!empty($material['image_path']) && str_starts_with((string) $material['image_path'], 'uploads/materials/')) {
                $oldAbs = ROOT_PATH . '/public/' . $material['image_path'];
                if (is_file($oldAbs)) @unlink($oldAbs);
            }

            // 新画像保存(衝突回避のためランダム名)
            $newName = sprintf('mat_%s.%s', bin2hex(random_bytes(8)), $extMap[$mime]);
            $destPath = $destDir . '/' . $newName;
            if (!@copy($srcPath, $destPath)) {
                $unmatched[] = $file->getFilename() . '(保存失敗)';
                continue;
            }

            Material::setImagePath((int) $material['id'], 'uploads/materials/' . $newName);
            $matched[] = [
                'name' => (string) $material['name'],
                'code' => $codeFromName,
                'file' => $file->getFilename(),
            ];
        }

        return compact('matched', 'skipped', 'unmatched', 'totalImages');
    }

    /** ディレクトリ再帰削除。 */
    private function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) return;
        $iter = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iter as $f) {
            if ($f->isDir()) {
                @rmdir($f->getPathname());
            } else {
                @unlink($f->getPathname());
            }
        }
        @rmdir($dir);
    }

    /** フォームから値を集める(共通)。 */
    private function collectFormData(): array
    {
        return [
            'name'                  => trim((string) Request::post('name', '')),
            'code'                  => trim((string) Request::post('code', '')) ?: null,
            'category'              => trim((string) Request::post('category', '')) ?: null,
            'unit'                  => trim((string) Request::post('unit', '本')) ?: '本',
            'storage_location'      => trim((string) Request::post('storage_location', '')) ?: null,
            'total_stock'           => max(0, (int) Request::post('total_stock', 0)),
            'default_price_per_day' => max(0, (int) Request::post('default_price_per_day', 0)),
            'note'                  => trim((string) Request::post('note', '')) ?: null,
        ];
    }

    /** バリデーション。問題なければ null、問題ありならエラーメッセージを返す。 */
    private function validate(array $data, ?int $excludeId): ?string
    {
        if ($data['name'] === '') {
            return '部材名は必須です。';
        }
        if (mb_strlen($data['name']) > 200) {
            return '部材名は200文字以内で入力してください。';
        }
        if ($data['code'] !== null && mb_strlen($data['code']) > 50) {
            return '部材コードは50文字以内で入力してください。';
        }
        if ($data['code'] !== null && Material::existsCode($data['code'], $excludeId)) {
            return "部材コード「{$data['code']}」は既に他の部材で使用されています。";
        }
        if ($data['unit'] === '') {
            return '単位は必須です。';
        }
        return null;
    }

    private function notFound(): never
    {
        http_response_code(404);
        echo '<h1>404 Not Found</h1><p>部材が見つかりません。</p>';
        exit;
    }
}
