<?php
require_once __DIR__ . '/../src/auth.php';
$user = require_role('teacher');

if (is_post()) {
    verify_csrf();
    $infinitive = trim($_POST['infinitive'] ?? '');
    $translation = trim($_POST['translation'] ?? '');
    $groupName = trim($_POST['group_name'] ?? '');
    $level = max(1, (int)($_POST['level'] ?? 1));
    $tense = trim($_POST['tense'] ?? 'présent');

    if ($infinitive === '' || $translation === '' || $tense === '') {
        flash_set('error', 'Vul infinitief, vertaling en tijd in.');
    } else {
        db_query('INSERT INTO verbs (teacher_id, class_id, level, infinitive, translation, group_name, created_at) VALUES (:teacher_id, :class_id, :level, :infinitive, :translation, :group_name, :created_at)', [
            'teacher_id' => $user['id'],
            'class_id' => $user['class_id'],
            'level' => $level,
            'infinitive' => $infinitive,
            'translation' => $translation,
            'group_name' => $groupName,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $verbId = (int)db()->lastInsertId();
        foreach (['je','tu','il/elle','nous','vous','ils/elles'] as $pronoun) {
            $field = str_replace(['/','\'', ' '], ['_','', ''], $pronoun);
            $value = trim($_POST['form_' . $field] ?? '');
            if ($value !== '') {
                db_query('INSERT INTO conjugations (verb_id, tense, pronoun, conjugated_form) VALUES (:verb_id, :tense, :pronoun, :form)', [
                    'verb_id' => $verbId,
                    'tense' => $tense,
                    'pronoun' => $pronoun,
                    'form' => $value,
                ]);
            }
        }
        flash_set('success', 'Werkwoord toegevoegd.');
        redirect('manage_verbs.php');
    }
}

$verbs = db_query('SELECT * FROM verbs WHERE teacher_id = :id ORDER BY level, infinitive', ['id' => $user['id']])->fetchAll();
$groupSummary = db_query('SELECT group_name, COUNT(*) AS total FROM verbs WHERE teacher_id = :id GROUP BY group_name ORDER BY group_name', ['id' => $user['id']])->fetchAll();
$recentVerbs = db_query('SELECT * FROM verbs WHERE teacher_id = :id ORDER BY id DESC LIMIT 6', ['id' => $user['id']])->fetchAll();
$totalVerbs = count($verbs);
require __DIR__ . '/../templates/header.php';
?>
<section class="hero hero-teacher-page">
    <div class="card spotlight">
        <span class="eyebrow">Werkwoorden</span>
        <h1>Voeg werkwoorden en vervoegingen toe</h1>
        <p>Gebruik deze pagina om werkwoorden laagdrempelig in te geven. Je kan perfect enkel het infinitief starten en later verder aanvullen, maar je kan ook meteen alle vervoegingen van een tijd invullen.</p>
        <div class="action-row">
            <a class="button" href="teacher_bulk_import.php">Bulkimport gebruiken</a>
            <a class="button secondary" href="teacher_reports.php">Rapportage bekijken</a>
        </div>
        <div class="tag-row">
            <span class="tag"><?= (int)$totalVerbs ?> werkwoorden</span>
            <span class="tag">Werk per niveau</span>
            <span class="tag">Vervoegingen per tijd</span>
        </div>
    </div>
    <div class="card stat-card-grid compact-stats">
        <div class="mini-stat"><span>Totaal werkwoorden</span><strong><?= (int)$totalVerbs ?></strong></div>
        <div class="mini-stat"><span>Populaire tijd</span><strong>présent</strong></div>
        <div class="mini-stat"><span>Import</span><strong>CSV</strong></div>
        <div class="mini-stat"><span>Koppeling</span><strong>Jouw klas</strong></div>
    </div>
</section>

<section class="grid teacher-page-layout section-gap">
    <div class="card soft-panel">
        <div class="section-head stack-mobile">
            <div>
                <h2>Nieuw werkwoord toevoegen</h2>
                <div class="small">De basis bovenaan, de vervoegingen onderaan.</div>
            </div>
            <span class="pill">Heldere invulstructuur</span>
        </div>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-section">
                <h3>Basisgegevens</h3>
                <div class="form-grid form-grid-2">
                    <div>
                        <label>Infinitief</label>
                        <input name="infinitive" placeholder="bv. parler" required>
                    </div>
                    <div>
                        <label>Vertaling</label>
                        <input name="translation" placeholder="bv. spreken" required>
                    </div>
                </div>
                <div class="form-grid form-grid-3">
                    <div>
                        <label>Groep</label>
                        <input name="group_name" placeholder="bv. -er of onregelmatig">
                    </div>
                    <div>
                        <label>Niveau</label>
                        <input type="number" min="1" max="10" name="level" value="1" required>
                    </div>
                    <div>
                        <label>Tijd</label>
                        <input name="tense" value="présent" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>Vervoegingen</h3>
                <div class="helper-text top-gap-small">Vul zoveel in als je wilt. Lege velden mag je open laten.</div>
                <div class="pronoun-grid">
                    <div><label>je</label><input name="form_je" placeholder="parle"></div>
                    <div><label>tu</label><input name="form_tu" placeholder="parles"></div>
                    <div><label>il/elle</label><input name="form_il_elle" placeholder="parle"></div>
                    <div><label>nous</label><input name="form_nous" placeholder="parlons"></div>
                    <div><label>vous</label><input name="form_vous" placeholder="parlez"></div>
                    <div><label>ils/elles</label><input name="form_ils_elles" placeholder="parlent"></div>
                </div>
            </div>

            <div class="example-strip">
                <strong>Voorbeeld:</strong>
                <span>Infinitief: avoir</span>
                <span>Vertaling: hebben</span>
                <span>Groep: onregelmatig</span>
                <span>Tijd: présent</span>
            </div>

            <div class="action-row top-gap">
                <button type="submit">Werkwoord opslaan</button>
                <a class="button secondary" href="teacher_bulk_import.php">Of voeg meerdere werkwoorden toe via CSV</a>
            </div>
        </form>
    </div>

    <div class="side-stack">
        <div class="card soft-panel">
            <div class="section-head"><h2>Zo hou je het eenvoudig</h2><span class="small">Praktische tips</span></div>
            <div class="quick-guide compact-guide">
                <div class="quick-guide-item"><strong>1. Werk per tijd</strong><span>Start bijvoorbeeld eerst alleen met présent.</span></div>
                <div class="quick-guide-item"><strong>2. Benoem de groep duidelijk</strong><span>Zo kan je later makkelijker filteren.</span></div>
                <div class="quick-guide-item"><strong>3. Grote lijsten?</strong><span>Gebruik dan bulkimport met het voorbeeldbestand.</span></div>
            </div>
        </div>

        <div class="card soft-panel">
            <div class="section-head"><h2>Werkwoordgroepen</h2><span class="small">Wat zit er al in?</span></div>
            <?php if ($groupSummary): ?>
                <div class="theme-breakdown">
                    <?php foreach ($groupSummary as $group): ?>
                        <div class="theme-row align-start">
                            <div>
                                <strong><?= e($group['group_name'] !== '' ? $group['group_name'] : 'Geen groep ingevuld') ?></strong>
                            </div>
                            <div class="theme-metrics plain-metrics"><span><?= (int)$group['total'] ?> stuks</span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small">Je hebt nog geen werkwoorden toegevoegd.</p>
            <?php endif; ?>
        </div>

        <div class="card soft-panel">
            <div class="section-head"><h2>Laatst toegevoegd</h2><span class="small">Laatste 6 werkwoorden</span></div>
            <?php if ($recentVerbs): ?>
                <div class="simple-list">
                    <?php foreach ($recentVerbs as $verb): ?>
                        <div class="simple-list-item">
                            <div>
                                <strong><?= e($verb['infinitive']) ?></strong>
                                <div class="small"><?= e($verb['translation']) ?> · <?= e($verb['group_name'] !== '' ? $verb['group_name'] : 'geen groep') ?></div>
                            </div>
                            <span class="tag">Niv. <?= (int)$verb['level'] ?></span>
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
            <h2>Bestaande werkwoorden</h2>
            <div class="small">Overzicht van alle werkwoorden die jij al hebt ingegeven.</div>
        </div>
        <a class="button secondary" href="teacher_bulk_import.php">Bulkimport openen</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Niveau</th>
                    <th>Infinitief</th>
                    <th>Vertaling</th>
                    <th>Groep</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($verbs as $verb): ?>
                <tr>
                    <td><?= e((string)$verb['level']) ?></td>
                    <td><?= e($verb['infinitive']) ?></td>
                    <td><?= e($verb['translation']) ?></td>
                    <td><?= e($verb['group_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
