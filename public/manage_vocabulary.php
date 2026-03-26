<?php
require_once __DIR__ . '/../src/auth.php';
$user = require_role('teacher');

if (is_post()) {
    verify_csrf();
    $theme = trim($_POST['theme'] ?? '');
    $level = max(1, (int)($_POST['level'] ?? 1));
    $frenchWord = trim($_POST['french_word'] ?? '');
    $dutchWord = trim($_POST['dutch_word'] ?? '');

    if ($theme === '' || $frenchWord === '' || $dutchWord === '') {
        flash_set('error', 'Vul thema, Frans woord en Nederlandse vertaling in.');
    } else {
        db_query('INSERT INTO vocabulary (teacher_id, class_id, level, theme, french_word, dutch_word, created_at) VALUES (:teacher_id, :class_id, :level, :theme, :french_word, :dutch_word, :created_at)', [
            'teacher_id' => $user['id'],
            'class_id' => $user['class_id'],
            'level' => $level,
            'theme' => $theme,
            'french_word' => $frenchWord,
            'dutch_word' => $dutchWord,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        flash_set('success', 'Woord toegevoegd.');
        redirect('manage_vocabulary.php');
    }
}

$words = db_query('SELECT * FROM vocabulary WHERE teacher_id = :id ORDER BY level, theme, french_word', ['id' => $user['id']])->fetchAll();
$themeSummary = db_query('SELECT theme, COUNT(*) AS total, MIN(level) AS min_level, MAX(level) AS max_level FROM vocabulary WHERE teacher_id = :id GROUP BY theme ORDER BY theme', ['id' => $user['id']])->fetchAll();
$recentWords = db_query('SELECT * FROM vocabulary WHERE teacher_id = :id ORDER BY id DESC LIMIT 6', ['id' => $user['id']])->fetchAll();
$totalWords = count($words);
$totalThemes = count($themeSummary);
require __DIR__ . '/../templates/header.php';
?>
<section class="hero hero-teacher-page">
    <div class="card spotlight">
        <span class="eyebrow">Woordenschat</span>
        <h1>Voeg snel nieuwe woorden toe</h1>
        <p>Hou het eenvoudig: kies eerst een thema, zet het juiste niveau erbij en voeg daarna het Franse woord met vertaling toe. Alles wordt meteen gekoppeld aan jouw klas.</p>
        <div class="action-row">
            <a class="button" href="teacher_bulk_import.php">Bulkimport gebruiken</a>
            <a class="button secondary" href="teacher_reports.php">Rapportage bekijken</a>
        </div>
        <div class="tag-row">
            <span class="tag"><?= (int)$totalWords ?> woorden</span>
            <span class="tag"><?= (int)$totalThemes ?> thema's</span>
            <span class="tag">Per niveau inzetbaar</span>
        </div>
    </div>
    <div class="card stat-card-grid compact-stats">
        <div class="mini-stat"><span>Totaal woorden</span><strong><?= (int)$totalWords ?></strong></div>
        <div class="mini-stat"><span>Thema's</span><strong><?= (int)$totalThemes ?></strong></div>
        <div class="mini-stat"><span>Bulkimport</span><strong>CSV</strong></div>
        <div class="mini-stat"><span>Koppeling</span><strong>Jouw klas</strong></div>
    </div>
</section>

<section class="grid teacher-page-layout section-gap">
    <div class="card soft-panel">
        <div class="section-head stack-mobile">
            <div>
                <h2>Nieuw woord toevoegen</h2>
                <div class="small">Vul gewoon de vier velden hieronder in.</div>
            </div>
            <span class="pill">Laagdrempelig invulformulier</span>
        </div>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-grid form-grid-2">
                <div>
                    <label>Thema</label>
                    <input name="theme" placeholder="bv. school, familie, eten" required>
                    <div class="helper-text">Gebruik per reeks hetzelfde thema. Dat maakt oefenen en rapporteren veel duidelijker.</div>
                </div>
                <div>
                    <label>Niveau</label>
                    <input type="number" min="1" max="10" name="level" value="1" required>
                    <div class="helper-text">Kies het niveau waarop de leerling deze woorden mag oefenen.</div>
                </div>
            </div>

            <div class="form-grid form-grid-2">
                <div>
                    <label>Frans woord</label>
                    <input name="french_word" placeholder="bv. la chaise" required>
                </div>
                <div>
                    <label>Nederlandse vertaling</label>
                    <input name="dutch_word" placeholder="bv. de stoel" required>
                </div>
            </div>

            <div class="example-strip">
                <strong>Voorbeeld:</strong>
                <span>Thema: school</span>
                <span>Niveau: 2</span>
                <span>Frans: le cahier</span>
                <span>Nederlands: het schrift</span>
            </div>

            <div class="action-row top-gap">
                <button type="submit">Woord opslaan</button>
                <a class="button secondary" href="teacher_bulk_import.php">Of voeg meerdere woorden toe via CSV</a>
            </div>
        </form>
    </div>

    <div class="side-stack">
        <div class="card soft-panel">
            <div class="section-head"><h2>Zo werk je het snelst</h2><span class="small">Aanbevolen volgorde</span></div>
            <div class="quick-guide compact-guide">
                <div class="quick-guide-item"><strong>1. Werk per thema</strong><span>Voeg eerst alle woorden van één thema toe.</span></div>
                <div class="quick-guide-item"><strong>2. Hou niveaus consequent</strong><span>Gebruik hetzelfde niveau voor woorden die samen horen.</span></div>
                <div class="quick-guide-item"><strong>3. Gebruik CSV voor grote lijsten</strong><span>Dat is sneller dan alles één voor één invoeren.</span></div>
            </div>
        </div>

        <div class="card soft-panel">
            <div class="section-head"><h2>Jouw thema's</h2><span class="small">Snelle controle</span></div>
            <?php if ($themeSummary): ?>
                <div class="theme-breakdown">
                    <?php foreach ($themeSummary as $theme): ?>
                        <div class="theme-row align-start">
                            <div>
                                <strong><?= e($theme['theme']) ?></strong>
                                <div class="small"><?= (int)$theme['total'] ?> woorden</div>
                            </div>
                            <div class="theme-metrics plain-metrics">
                                <span>Niveau <?= (int)$theme['min_level'] ?><?php if ((int)$theme['max_level'] !== (int)$theme['min_level']): ?>–<?= (int)$theme['max_level'] ?><?php endif; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small">Je hebt nog geen woordenschat toegevoegd.</p>
            <?php endif; ?>
        </div>

        <div class="card soft-panel">
            <div class="section-head"><h2>Laatst toegevoegd</h2><span class="small">Laatste 6 woorden</span></div>
            <?php if ($recentWords): ?>
                <div class="simple-list">
                    <?php foreach ($recentWords as $word): ?>
                        <div class="simple-list-item">
                            <div>
                                <strong><?= e($word['french_word']) ?></strong>
                                <div class="small"><?= e($word['dutch_word']) ?> · <?= e($word['theme']) ?></div>
                            </div>
                            <span class="tag">Niv. <?= (int)$word['level'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small">Nog niets toegevoegd.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="card soft-panel section-gap">
    <div class="section-head stack-mobile">
        <div>
            <h2>Bestaande woorden</h2>
            <div class="small">Overzicht van alle woordenschat die jij al hebt ingegeven.</div>
        </div>
        <a class="button secondary" href="teacher_bulk_import.php">Bulkimport openen</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Niveau</th>
                    <th>Thema</th>
                    <th>Frans</th>
                    <th>Nederlands</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($words as $word): ?>
                <tr>
                    <td><?= e((string)$word['level']) ?></td>
                    <td><?= e($word['theme']) ?></td>
                    <td><?= e($word['french_word']) ?></td>
                    <td><?= e($word['dutch_word']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
