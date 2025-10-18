<?php
$message = '';
// Перевіряємо, чи була відправлена форма і чи завантажено файл без помилок
if (isset($_FILES['myfile']) && $_FILES['myfile']['error'] === 0) {
    // Створюємо директорію для завантажень, якщо її немає
    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $filename = basename($_FILES['myfile']['name']);
    $target = $uploadDir . $filename;
    $fileType = mime_content_type($_FILES['myfile']['tmp_name']);
    $fileSize = $_FILES['myfile']['size'];

    // Перевірка, що файл є текстовим (.txt) і його розмір не перевищує 1 МБ
    if ($fileSize <= 1048576 && $fileType === 'text/plain') {
        // Переміщуємо файл з тимчасової директорії в цільову
        if (move_uploaded_file($_FILES['myfile']['tmp_name'], $target)) {
            $specificWord = isset($_POST['specificWord']) ? trim($_POST['specificWord']) : '';
            $content = file_get_contents($target);
            $contentLower = mb_strtolower($content, 'UTF-8');

            // -- ПОЧАТОК БЛОКУ АНАЛІЗУ --

            // 1. Підрахунок загальної кількості слів
            $totalWords = str_word_count($content);

            // 2. Підрахунок входжень конкретного слова (якщо введено)
            $specificWordCountHTML = '';
            if (!empty($specificWord)) {
                $specificWordLower = mb_strtolower($specificWord, 'UTF-8');
                $wordCount = substr_count($contentLower, $specificWordLower);
                $specificWordCountHTML = "<p>Кількість входжень слова '<b>" . htmlspecialchars($specificWord) . "</b>': <b>{$wordCount}</b></p>";
            }

            // 3. Список унікальних слів
            preg_match_all('/[a-zA-Zа-яА-ЯҐґЄєІіЇї]+/u', $contentLower, $matches);
            $uniqueWords = array_unique($matches[0]);
            $uniqueWordsHTML = "<h3>Унікальні слова (" . count($uniqueWords) . " шт.):</h3>";
            $uniqueWordsHTML .= "<p style='font-size:0.9em;'>" . implode(', ', array_slice($uniqueWords, 0, 150)) . (count($uniqueWords) > 150 ? '...' : '') . "</p>";

            // 4. Статистика по рядках
            $lines = file($target);
            $linesHTML = '<h3>Статистика по рядках:</h3><div style="max-height: 150px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; font-family: monospace; font-size: 0.9em;">';
            foreach ($lines as $index => $line) {
                $linesHTML .= "Рядок " . ($index + 1) . ": " . mb_strlen($line, 'UTF-8') . " симв., " . str_word_count($line) . " слів<br>";
            }
            $linesHTML .= '</div>';

            // 5. Формування файлу результатів для завантаження
            $resultsOutput = "Результати аналізу файлу: \"{$filename}\"\n";
            $resultsOutput .= str_repeat("=", 40) . "\n\n";
            $resultsOutput .= "Загальна кількість слів: {$totalWords}\n";
            if (!empty($specificWord)) {
                $resultsOutput .= "Кількість входжень слова '{$specificWord}': {$wordCount}\n";
            }
            $resultsOutput .= "\nУнікальні слова (" . count($uniqueWords) . " шт.):\n" . implode(', ', $uniqueWords) . "\n";
            $resultsOutput .= "\n" . str_repeat("-", 40) . "\nСтатистика по рядках:\n";
            foreach ($lines as $index => $line) {
                $resultsOutput .= "Рядок " . ($index + 1) . ": " . mb_strlen($line, 'UTF-8') . " символів, " . str_word_count($line) . " слів\n";
            }
            $resultFileName = 'result_' . pathinfo($filename, PATHINFO_FILENAME) . '.txt';
            file_put_contents($resultFileName, $resultsOutput);
            $downloadLink = "<br><a href='{$resultFileName}' download style='display:inline-block;background:#28a745;color:white;padding:10px 15px;text-decoration:none;border-radius:4px;margin-top:20px;'>📥 Завантажити звіт</a>";

            // Збираємо все в одне повідомлення для виводу
            $message = "Файл <b>" . htmlspecialchars($filename) . "</b> успішно проаналізовано!<hr>";
            $message .= "<p>Загальна кількість слів у файлі: <b>{$totalWords}</b></p>";
            $message .= $specificWordCountHTML;
            $message .= $uniqueWordsHTML;
            $message .= $linesHTML;
            $message .= $downloadLink;

            // -- КІНЕЦЬ БЛОКУ АНАЛІЗУ --

        } else {
            $message = "Помилка при переміщенні завантаженого файлу.";
        }
    } else {
        $message = "Файл має бути текстовим (.txt) і не перевищувати 1 МБ.";
    }
} elseif (isset($_FILES['myfile'])) {
    // Обробка інших помилок завантаження
    $message = "Сталася помилка при завантаженні. Код помилки: " . $_FILES['myfile']['error'];
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Аналізатор Тексту</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; margin: 2em; background-color: #f0f2f5; }
        .container { max-width: 800px; margin: auto; background: #fff; padding: 2em; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        form { background: #f9f9f9; padding: 1.5em; border: 1px solid #ddd; border-radius: 6px; }
        label { display: block; margin-bottom: 0.5em; font-weight: bold; }
        input[type="file"], input[type="text"] { width: 100%; padding: 8px; margin-bottom: 1em; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        input[type="submit"] { padding: 0.7em 1.5em; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 1em; }
        input[type="submit"]:hover { background: #0056b3; }
        .msg { margin: 1.5em 0; padding: 1em; border-radius: 4px; border-left: 5px solid #4caf50; background: #e7f7e7; color: #333; }
        .error { border-left-color: #f44336; background: #fbeaea; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📈 Розширений аналізатор текстових файлів</h1>

        <?php if ($message): ?>
            <div class="msg<?php echo (strpos($message, 'успішно') === false && strpos($message, 'проаналізовано') === false ? ' error' : ''); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="upload.php" method="post" enctype="multipart/form-data">
            <label for="myfile">1. Оберіть текстовий файл (.txt):</label>
            <input type="file" name="myfile" id="myfile" accept=".txt" required>

            <label for="specificWord">2. Введіть слово для пошуку (необов'язково):</label>
            <input type="text" name="specificWord" id="specificWord" placeholder="Наприклад: життя">

            <input type="submit" value="Аналізувати файл">
        </form>
    </div>
</body>
</html>