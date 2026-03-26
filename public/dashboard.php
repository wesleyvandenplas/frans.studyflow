<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/stats.php';
$user = require_login();
require __DIR__ . '/../templates/header.php';

if ($user['role'] === 'student') {
    $level = get_student_level($user['id']);
    $vocabularyThemes = db_query('SELECT DISTINCT theme FROM vocabulary WHERE level <= :level AND (class_id IS NULL OR class_id = :class_id) AND theme IS NOT NULL AND theme != "" ORDER BY theme', ['level' => $level, 'class_id' => $user['class_id']])->fetchAll();
    $verbGroups = db_query('SELECT DISTINCT COALESCE(group_name, "Algemeen") AS group_name FROM verbs WHERE level <= :level AND (class_id IS NULL OR class_id = :class_id) ORDER BY group_name', ['level' => $level, 'class_id' => $user['class_id']])->fetchAll();
    $availableVerbs = db_query('SELECT id, infinitive, translation, COALESCE(group_name, "Algemeen") AS group_name FROM verbs WHERE level <= :level AND (class_id IS NULL OR class_id = :class_id) ORDER BY infinitive', ['level' => $level, 'class_id' => $user['class_id']])->fetchAll();
    ?>
    <section class="student-choice-shell">
        <div class="student-choice-head">
            <span class="eyebrow">Leerling</span>
            <h1>Kies wat je wil oefenen</h1>
            <p>Je werkt op <strong><?= e(level_label($level)) ?></strong>. Kies hieronder een werkvorm en selecteer daarna de woordenschat of werkwoorden die je wilt inoefenen.</p>
        </div>

        <div class="student-choice-grid">
            <form method="get" action="exercise.php" class="card choice-card-large">
                <input type="hidden" name="type" value="vocabulary">
                <div class="choice-icon">Aa</div>
                <div class="choice-copy">
                    <h2>Woordenschat</h2>
                    <p>Kies een thema en een werkvorm. Zo oefen je enkel de woordenschat die je nu nodig hebt.</p>
                </div>

                <label for="vocab_mode">Werkvorm</label>
                <select name="mode" id="vocab_mode">
                    <option value="flashcards">Flashcards</option>
                    <option value="multiple_choice">Meerkeuze</option>
                    <option value="typing">Zelf typen</option>
                </select>

                <label for="theme">Thema</label>
                <select name="theme" id="theme">
                    <option value="">Alle thema's</option>
                    <?php foreach ($vocabularyThemes as $theme): ?>
                        <option value="<?= e($theme['theme']) ?>"><?= e($theme['theme']) ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Start woordenschat</button>
            </form>

            <form method="get" action="exercise.php" class="card choice-card-large">
                <input type="hidden" name="type" value="verbs">
                <div class="choice-icon">Être</div>
                <div class="choice-copy">
                    <h2>Werkwoorden</h2>
                    <p>Kies een werkvorm, een werkwoordgroep of zelfs één specifiek werkwoord. Zo hoef je nooit alles tegelijk te oefenen.</p>
                </div>

                <label for="verb_mode">Werkvorm</label>
                <select name="mode" id="verb_mode">
                    <option value="flashcards">Flashcards</option>
                    <option value="multiple_choice">Meerkeuze</option>
                    <option value="typing">Vertaling typen</option>
                    <option value="conjugation">Vervoegen</option>
                </select>

                <label for="group">Werkwoordgroep</label>
                <select name="group" id="group">
                    <option value="">Alle groepen</option>
                    <?php foreach ($verbGroups as $group): ?>
                        <option value="<?= e($group['group_name']) ?>"><?= e($group['group_name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="verb_id">Specifiek werkwoord</label>
                <select name="verb_id" id="verb_id">
                    <option value="">Alle werkwoorden</option>
                    <?php foreach ($availableVerbs as $verb): ?>
                        <option value="<?= (int)$verb['id'] ?>"><?= e($verb['infinitive']) ?> — <?= e($verb['translation']) ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Start werkwoorden</button>
            </form>
        </div>
    </section>
    <?php
} elseif ($user['role'] === 'teacher') {
    $counts = [
        'words' => db_query('SELECT COUNT(*) AS total FROM vocabulary WHERE teacher_id = :id', ['id' => $user['id']])->fetch()['total'] ?? 0,
        'verbs' => db_query('SELECT COUNT(*) AS total FROM verbs WHERE teacher_id = :id', ['id' => $user['id']])->fetch()['total'] ?? 0,
        'themes' => db_query('SELECT COUNT(DISTINCT theme) AS total FROM vocabulary WHERE teacher_id = :id', ['id' => $user['id']])->fetch()['total'] ?? 0,
    ];
    $summary = get_teacher_class_summary((int)$user['class_id']);
    $students = get_teacher_student_report((int)$user['class_id']);
    $themeReport = get_teacher_theme_report((int)$user['class_id']);
    $accuracy = accuracy_percentage($summary['correct_attempts'], $summary['total_attempts']);
    ?>
    <section class="hero">
        <div class="card spotlight">
            <span class="eyebrow">Leraarsdashboard</span>
            <h1>Alles klaar om je klas te laten oefenen</h1>
            <p>Dit dashboard is bewust eenvoudig opgebouwd. Kies hieronder gewoon wat je wilt doen: woorden toevoegen, werkwoorden ingeven, niveaus aanpassen of resultaten bekijken.</p>
            <div class="teacher-start-grid">
                <div class="teacher-step-card">
                    <span class="step-number">1</span>
                    <div>
                        <h3>Voeg leerstof toe</h3>
                        <p>Maak woordenschat of werkwoorden aan per thema en niveau.</p>
                    </div>
                </div>
                <div class="teacher-step-card">
                    <span class="step-number">2</span>
                    <div>
                        <h3>Stel niveaus in</h3>
                        <p>Bepaal per leerling op welk niveau hij of zij werkt.</p>
                    </div>
                </div>
                <div class="teacher-step-card">
                    <span class="step-number">3</span>
                    <div>
                        <h3>Volg resultaten op</h3>
                        <p>Bekijk activiteit, accuratesse en klasgroei in één oogopslag.</p>
                    </div>
                </div>
            </div>
            <div class="dashboard-shortcuts">
                <a class="shortcut-card" href="manage_vocabulary.php"><strong>Woordenschat toevoegen</strong><span>Voeg nieuwe woorden toe of pas bestaande woorden aan.</span></a>
                <a class="shortcut-card" href="manage_verbs.php"><strong>Werkwoorden toevoegen</strong><span>Voer werkwoorden en vervoegingen per tijd in.</span></a>
                <a class="shortcut-card" href="teacher_bulk_import.php"><strong>Bulkimport CSV</strong><span>Laad in één keer meerdere woorden of werkwoorden op.</span></a>
                <a class="shortcut-card" href="manage_levels.php"><strong>Niveaus beheren</strong><span>Differentiëren per leerling zodat iedereen op maat werkt.</span></a>
                <a class="shortcut-card" href="manage_workforms.php"><strong>Werkvormen kiezen</strong><span>Bepaal hoe leerlingen mogen oefenen.</span></a>
                <a class="shortcut-card" href="teacher_reports.php"><strong>Rapportage bekijken</strong><span>Bekijk wie oefent, waar fouten zitten en wie extra hulp nodig heeft.</span></a>
            </div>
            <div class="action-row" style="margin-top:16px">
                <a class="button" href="manage_vocabulary.php">+ Nieuwe woordenschat</a>
                <a class="button secondary" href="manage_verbs.php">+ Nieuw werkwoord</a>
                <a class="button secondary" href="teacher_bulk_import.php">Bulkimport CSV</a>
            </div>
        </div>
        <div class="card stat-card-grid">
            <div class="mini-stat"><span>Woorden</span><strong><?= (int)$counts['words'] ?></strong></div>
            <div class="mini-stat"><span>Werkwoorden</span><strong><?= (int)$counts['verbs'] ?></strong></div>
            <div class="mini-stat"><span>Thema's</span><strong><?= (int)$counts['themes'] ?></strong></div>
            <div class="mini-stat"><span>Leerlingen</span><strong><?= $summary['students'] ?></strong></div>
            <div class="mini-stat"><span>Gem. punten</span><strong><?= $summary['avg_points'] ?></strong></div>
            <div class="mini-stat"><span>Accuratesse</span><strong><?= $accuracy ?>%</strong></div>
        </div>
    </section>
    <section class="grid grid-2 section-gap">
        <div class="card soft-panel">
            <div class="section-head"><h2>Klasoverzicht</h2><span class="small">Snelle opvolging tijdens de week</span></div>
            <table class="table"><thead><tr><th>Leerling</th><th>Niveau</th><th>Punten</th><th>Pogingen</th><th>Juist %</th></tr></thead><tbody>
            <?php foreach (array_slice($students, 0, 8) as $student): $studentAccuracy = accuracy_percentage((int)($student['correct'] ?? 0), (int)($student['attempts'] ?? 0)); ?>
                <tr>
                    <td><?= e($student['full_name']) ?></td>
                    <td><?= e((string)$student['level']) ?></td>
                    <td><?= e((string)$student['points']) ?></td>
                    <td><?= e((string)$student['attempts']) ?></td>
                    <td><?= $studentAccuracy ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="card soft-panel">
            <div class="section-head"><h2>Moeilijke thema's</h2><span class="small">Goed voor remediëring</span></div>
            <?php if ($themeReport): ?>
                <div class="theme-breakdown">
                    <?php foreach (array_slice($themeReport, 0, 5) as $row): $rowAccuracy = accuracy_percentage((int)$row['correct'], (int)$row['attempts']); ?>
                        <div class="theme-row">
                            <div>
                                <strong><?= e($row['label']) ?></strong>
                                <div class="small"><?= (int)$row['attempts'] ?> pogingen</div>
                            </div>
                            <div class="theme-metrics">
                                <span><?= $rowAccuracy ?>%</span>
                                <div class="progress"><span style="width: <?= $rowAccuracy ?>%"></span></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small">Nog geen themadata beschikbaar.</p>
            <?php endif; ?>
        </div>
    </section>
    <?php
} else {
    $counts = [
        'classes' => db_query('SELECT COUNT(*) AS total FROM classes')->fetch()['total'] ?? 0,
        'teachers' => db_query('SELECT COUNT(*) AS total FROM users WHERE role = "teacher"')->fetch()['total'] ?? 0,
        'students' => db_query('SELECT COUNT(*) AS total FROM users WHERE role = "student"')->fetch()['total'] ?? 0,
    ];
    $latestUsers = db_query('SELECT full_name, username, role, created_at FROM users ORDER BY id DESC LIMIT 8')->fetchAll();
    ?>
    <section class="hero">
        <div class="card spotlight">
            <span class="eyebrow">Beheerdersdashboard</span>
            <h1>Centraal beheer voor de hele school</h1>
            <p>Maak klassen en accounts aan, importeer gebruikers via CSV en hou zicht op de structuur van het platform.</p>
            <div class="action-row">
                <a class="button" href="admin_users.php">Gebruikers beheren</a>
                <a class="button secondary" href="admin_import.php">CSV import starten</a>
            </div>
        </div>
        <div class="card stat-card-grid">
            <div class="mini-stat"><span>Klassen</span><strong><?= (int)$counts['classes'] ?></strong></div>
            <div class="mini-stat"><span>Leraren</span><strong><?= (int)$counts['teachers'] ?></strong></div>
            <div class="mini-stat"><span>Leerlingen</span><strong><?= (int)$counts['students'] ?></strong></div>
        </div>
    </section>

    <section class="grid grid-2 section-gap">
        <div class="card soft-panel">
            <div class="section-head"><h2>Beheermodules</h2><span class="small">Sneltoetsen</span></div>
            <div class="menu-grid compact-grid">
                <div class="menu-card admin-card"><h3>Gebruikers</h3><p>Maak leerlingen, leraren en admins aan.</p><a class="button" href="admin_users.php">Open</a></div>
                <div class="menu-card admin-card"><h3>Klassen</h3><p>Beheer klasstructuur en schooljaar.</p><a class="button" href="admin_classes.php">Open</a></div>
                <div class="menu-card admin-card"><h3>CSV import</h3><p>Voeg meerdere accounts tegelijk toe.</p><a class="button" href="admin_import.php">Open</a></div>
            </div>
        </div>
        <div class="card soft-panel">
            <div class="section-head"><h2>Laatst aangemaakte gebruikers</h2><span class="small">Laatste 8</span></div>
            <table class="table"><thead><tr><th>Naam</th><th>Gebruikersnaam</th><th>Rol</th><th>Aangemaakt</th></tr></thead><tbody>
            <?php foreach ($latestUsers as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?></td>
                    <td><?= e($row['username']) ?></td>
                    <td><?= e(badge_for_role($row['role'])) ?></td>
                    <td><?= e($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </section>
    <?php
}
require __DIR__ . '/../templates/footer.php';
