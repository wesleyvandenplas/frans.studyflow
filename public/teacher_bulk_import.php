<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
$user = require_role('teacher');
$report = [];

function normalize_csv_value(?string $value): string {
    $value = (string)$value;
    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    return trim($value);
}

function open_csv_handle(array $file) {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return false;
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    return fopen($file['tmp_name'], 'r');
}

function upload_error_message(int $code): string {
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Het bestand is te groot om te uploaden.',
        UPLOAD_ERR_PARTIAL => 'Het bestand werd slechts gedeeltelijk opgeladen. Probeer opnieuw.',
        UPLOAD_ERR_NO_FILE => 'Er werd geen bestand gekozen.',
        UPLOAD_ERR_NO_TMP_DIR => 'De server mist een tijdelijke uploadmap.',
        UPLOAD_ERR_CANT_WRITE => 'De server kan het geüploade bestand niet wegschrijven.',
        UPLOAD_ERR_EXTENSION => 'Een serverextensie heeft de upload tegengehouden.',
        default => 'Upload mislukt. Kies een geldig CSV-bestand.',
    };
}

if (is_post() && isset($_FILES['csv'])) {
    verify_csrf();
    $importType = $_POST['import_type'] ?? 'vocabulary';
    $delimiter = $_POST['delimiter'] ?? ';';
    if (!in_array($delimiter, [';', ','], true)) {
        $delimiter = ';';
    }

    try {
        $errorCode = (int)($_FILES['csv']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            flash_set('error', upload_error_message($errorCode));
            redirect('teacher_bulk_import.php');
        }

        $handle = open_csv_handle($_FILES['csv']);
        if (!$handle) {
            flash_set('error', 'De upload is niet leesbaar. Controleer of je bestand echt als CSV bewaard is.');
            redirect('teacher_bulk_import.php');
        }

        $header = fgetcsv($handle, 0, $delimiter) ?: [];
        $header = array_map(fn($item) => strtolower(normalize_csv_value($item)), $header);
        if (!$header || count(array_filter($header)) === 0) {
            fclose($handle);
            flash_set('error', 'Het CSV-bestand bevat geen geldige kolomtitels op de eerste rij.');
            redirect('teacher_bulk_import.php');
        }

        $requiredHeaders = $importType === 'vocabulary'
            ? ['theme', 'level', 'french_word', 'dutch_word']
            : ['infinitive', 'translation', 'group_name', 'level', 'tense', 'je', 'tu', 'il_elle', 'nous', 'vous', 'ils_elles'];

        foreach ($requiredHeaders as $requiredHeader) {
            if (!in_array($requiredHeader, $header, true)) {
                fclose($handle);
                flash_set('error', 'Kolom ontbreekt in CSV: ' . $requiredHeader . '. Gebruik het voorbeeldbestand van de website.');
                redirect('teacher_bulk_import.php');
            }
        }

        $rowNumber = 1;
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNumber++;
            if (count(array_filter($row, fn($value) => normalize_csv_value($value) !== '')) === 0) {
                continue;
            }
            if (count($row) < count($header)) {
                $row = array_pad($row, count($header), '');
            }
            if (count($row) > count($header)) {
                $report[] = "Rij {$rowNumber}: overgeslagen, te veel kolommen in deze rij.";
                $skipped++;
                continue;
            }
            $data = array_combine($header, $row);
            if (!$data) {
                $report[] = "Rij {$rowNumber}: overgeslagen door fout in kolommen.";
                $skipped++;
                continue;
            }

            if ($importType === 'vocabulary') {
                $theme = normalize_csv_value($data['theme'] ?? '');
                $level = max(1, (int)($data['level'] ?? 1));
                $french = normalize_csv_value($data['french_word'] ?? '');
                $dutch = normalize_csv_value($data['dutch_word'] ?? '');
                if ($theme === '' || $french === '' || $dutch === '') {
                    $report[] = "Rij {$rowNumber}: overgeslagen, verplichte velden ontbreken.";
                    $skipped++;
                    continue;
                }
                db_query('INSERT INTO vocabulary (teacher_id, class_id, level, theme, french_word, dutch_word, created_at) VALUES (:teacher_id, :class_id, :level, :theme, :french_word, :dutch_word, :created_at)', [
                    'teacher_id' => $user['id'],
                    'class_id' => $user['class_id'] ?: null,
                    'level' => $level,
                    'theme' => $theme,
                    'french_word' => $french,
                    'dutch_word' => $dutch,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $report[] = "Rij {$rowNumber}: woord toegevoegd ({$french}).";
                $imported++;
            } else {
                $infinitive = normalize_csv_value($data['infinitive'] ?? '');
                $translation = normalize_csv_value($data['translation'] ?? '');
                $groupName = normalize_csv_value($data['group_name'] ?? '');
                $level = max(1, (int)($data['level'] ?? 1));
                $tense = normalize_csv_value($data['tense'] ?? 'présent');
                if ($infinitive === '' || $translation === '') {
                    $report[] = "Rij {$rowNumber}: overgeslagen, infinitief of vertaling ontbreekt.";
                    $skipped++;
                    continue;
                }
                db_query('INSERT INTO verbs (teacher_id, class_id, level, infinitive, translation, group_name, created_at) VALUES (:teacher_id, :class_id, :level, :infinitive, :translation, :group_name, :created_at)', [
                    'teacher_id' => $user['id'],
                    'class_id' => $user['class_id'] ?: null,
                    'level' => $level,
                    'infinitive' => $infinitive,
                    'translation' => $translation,
                    'group_name' => $groupName,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $verbId = (int)db()->lastInsertId();
                $pronouns = [
                    'je' => 'je',
                    'tu' => 'tu',
                    'il_elle' => 'il/elle',
                    'nous' => 'nous',
                    'vous' => 'vous',
                    'ils_elles' => 'ils/elles',
                ];
                foreach ($pronouns as $field => $pronoun) {
                    $form = normalize_csv_value($data[$field] ?? '');
                    if ($form === '') {
                        continue;
                    }
                    db_query('INSERT INTO conjugations (verb_id, tense, pronoun, conjugated_form) VALUES (:verb_id, :tense, :pronoun, :form)', [
                        'verb_id' => $verbId,
                        'tense' => $tense,
                        'pronoun' => $pronoun,
                        'form' => $form,
                    ]);
                }
                $report[] = "Rij {$rowNumber}: werkwoord toegevoegd ({$infinitive}).";
                $imported++;
            }
        }
        fclose($handle);
        flash_set('success', "Bulkimport klaar: {$imported} toegevoegd, {$skipped} overgeslagen.");
    } catch (Throwable $e) {
        if (isset($handle) && is_resource($handle)) {
            fclose($handle);
        }
        flash_set('error', 'Bulkimport mislukt: ' . $e->getMessage());
        redirect('teacher_bulk_import.php');
    }
}

require __DIR__ . '/../templates/header.php';
?>
<div class="grid grid-2">
    <div class="card">
        <div class="section-head stack-mobile"><div><h1>Bulkimport voor leraren</h1><p class="small">Importeer in één keer meerdere woorden of werkwoorden via CSV. Zo hoef je niet alles manueel één voor één in te voeren.</p></div><div class="action-row"><a class="button secondary small-btn" href="download_sample.php?type=vocabulary">Download voorbeeld woordenschat</a><a class="button secondary small-btn" href="download_sample.php?type=verbs">Download voorbeeld werkwoorden</a></div></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>Type import</label>
            <select name="import_type">
                <option value="vocabulary">Woordenschat</option>
                <option value="verbs">Werkwoorden</option>
            </select>
            <label>Scheidingsteken</label>
            <select name="delimiter">
                <option value=";">Puntkomma ;</option>
                <option value=",">Komma ,</option>
            </select>
            <label>CSV-bestand</label>
            <input type="file" name="csv" accept=".csv" required>
            <button type="submit">Importeer bestand</button>
        </form>

        <div class="info-box"><strong>Zo werkt het:</strong><ol class="simple-list"><li>Kies of je woordenschat of werkwoorden wilt importeren.</li><li>Download het juiste voorbeeldbestand.</li><li>Vul je eigen rijen aan zonder de kolomtitels te wijzigen.</li><li>Bewaar opnieuw als CSV en laad het bestand hier op.</li></ol></div><h3>Voorbeeld woordenschat CSV</h3>
        <pre class="csv">theme;level;french_word;dutch_word
eten;1;pomme;appel
eten;1;pain;brood
school;2;stylo;pen</pre>

        <h3>Voorbeeld werkwoorden CSV</h3>
        <pre class="csv">infinitive;translation;group_name;level;tense;je;tu;il_elle;nous;vous;ils_elles
parler;spreken;-er;1;présent;parle;parles;parle;parlons;parlez;parlent
finir;beëindigen;-ir;2;présent;finis;finis;finit;finissons;finissez;finissent</pre>

        <p class="small">Je kunt de voorbeeldbestanden hierboven rechtstreeks downloaden. Ze staan ook in de map <strong>samples</strong> van het project.</p>
    </div>
    <div class="card">
        <h2>Importverslag</h2>
        <?php if (!$report): ?>
            <p class="small">Nog geen import uitgevoerd in deze sessie.</p>
        <?php else: ?>
            <?php foreach ($report as $line): ?>
                <div class="tag"><?= e($line) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../templates/footer.php'; ?>
