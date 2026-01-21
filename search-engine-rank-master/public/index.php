<?php

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'Tim168\\SearchEngineRank\\';
        if (strpos($class, $prefix) !== 0) {
            return;
        }
        $relative = substr($class, strlen($prefix));
        $path = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
        if (file_exists($path)) {
            require_once $path;
        }
    });
}

use Tim168\SearchEngineRank\DocxTemplateApplier;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!class_exists('ZipArchive')) {
        $errors[] = '当前 PHP 环境未启用 ZipArchive 扩展。请在 php.ini 中开启 zip 扩展后再试。';
    }

    $template = $_FILES['template'] ?? null;
    $document = $_FILES['document'] ?? null;

    if (!$template || $template['error'] !== UPLOAD_ERR_OK) {
        $errors[] = '请上传 Word 模板文件。';
    }

    if (!$document || $document['error'] !== UPLOAD_ERR_OK) {
        $errors[] = '请上传需要套用模板的 Word 文件。';
    }

    $isDocx = static function (?array $file): bool {
        if (!$file || !isset($file['name'])) {
            return false;
        }
        return strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'docx';
    };

    if (!$errors && (!$isDocx($template) || !$isDocx($document))) {
        $errors[] = '仅支持 .docx 格式文件。';
    }

    if (!$errors) {
        $tempDir = sys_get_temp_dir() . '/docx-template-' . uniqid('', true);
        if (!mkdir($tempDir) && !is_dir($tempDir)) {
            $errors[] = '无法创建临时目录。';
        } else {
            $templatePath = $tempDir . '/template.docx';
            $documentPath = $tempDir . '/document.docx';
            $outputPath = $tempDir . '/output.docx';

            if (!move_uploaded_file($template['tmp_name'], $templatePath)) {
                $errors[] = '模板文件保存失败。';
            }

            if (!move_uploaded_file($document['tmp_name'], $documentPath)) {
                $errors[] = '文档文件保存失败。';
            }

            if (!$errors) {
                try {
                    $applier = new DocxTemplateApplier();
                    $applier->apply($templatePath, $documentPath, $outputPath);

                    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
                    header('Content-Disposition: attachment; filename="styled-document.docx"');
                    header('Content-Length: ' . filesize($outputPath));

                    readfile($outputPath);
                    exit;
                } catch (Throwable $exception) {
                    $errors[] = $exception->getMessage();
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Word 模板套用工具</title>
    <style>
        body {
            font-family: "PingFang SC", "Microsoft YaHei", sans-serif;
            background-color: #f6f7fb;
            margin: 0;
            padding: 40px;
        }
        .container {
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
        }
        h1 {
            margin-top: 0;
            color: #1e293b;
        }
        p {
            color: #475569;
            line-height: 1.6;
        }
        .form-group {
            margin: 24px 0;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #334155;
        }
        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5f5;
            border-radius: 12px;
            background-color: #f8fafc;
        }
        button {
            width: 100%;
            padding: 12px 16px;
            border: none;
            border-radius: 12px;
            background-color: #2563eb;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background-color: #1d4ed8;
        }
        .errors {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            padding: 12px 16px;
            border-radius: 12px;
            color: #b91c1c;
        }
        .steps {
            background: #f1f5f9;
            padding: 16px;
            border-radius: 12px;
            margin-top: 16px;
        }
        .steps ul {
            margin: 0;
            padding-left: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Word 模板套用工具</h1>
    <p>上传包含格式、页眉页脚、字体样式的 Word 模板，再上传需要套用模板的 Word 文档，系统会自动把模板的排版规则应用到新文档，并输出可下载的结果。</p>

    <?php if ($errors) : ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $error) : ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="template">上传模板（.docx）</label>
            <input type="file" id="template" name="template" accept=".docx" required>
        </div>
        <div class="form-group">
            <label for="document">上传需要套用模板的文档（.docx）</label>
            <input type="file" id="document" name="document" accept=".docx" required>
        </div>
        <button type="submit">生成并下载</button>
    </form>

    <div class="steps">
        <strong>支持内容</strong>
        <ul>
            <li>字体、段落、编号与主题样式</li>
            <li>页眉页脚及版式设置</li>
            <li>目录与章节的样式结构</li>
        </ul>
    </div>
</div>
</body>
</html>
