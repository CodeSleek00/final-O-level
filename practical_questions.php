<?php
include "db_connect.php";

$subject_filter = trim($_GET['subject'] ?? '');
$subjects = [];
$subject_result = $conn->query("SELECT DISTINCT subject FROM practical_questions ORDER BY subject");
while ($subject_row = $subject_result->fetch_assoc()) {
    $subjects[] = $subject_row['subject'];
}

if ($subject_filter !== '') {
    $question_stmt = $conn->prepare("SELECT id, subject, chapter, question, answer, image FROM practical_questions WHERE subject = ? ORDER BY chapter, id DESC");
    $question_stmt->bind_param("s", $subject_filter);
    $question_stmt->execute();
    $questions = $question_stmt->get_result();
} else {
    $questions = $conn->query("SELECT id, subject, chapter, question, answer, image FROM practical_questions ORDER BY subject, chapter, id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Practical Questions | O Level Preparation</title>
    <meta name="description" content="Browse O Level practical questions by subject and chapter, and review their answers.">
    <link rel="icon" type="image/png" href="image/olevel.png">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #172544; background: #f5f7ff; font-family: 'Manrope', sans-serif; }
        .question-page { width: min(1120px, 100%); margin: 0 auto; padding: 52px 24px 80px; }
        .question-heading { display: flex; justify-content: space-between; align-items: end; gap: 24px; margin-bottom: 30px; }
        .question-kicker { color: #b54708; font-size: .76rem; font-weight: 800; text-transform: uppercase; }
        .question-heading h1 { margin: 8px 0; color: #172544; font-size: 2.7rem; line-height: 1.12; }
        .question-heading p { max-width: 630px; margin: 0; color: #687895; line-height: 1.7; }
        .question-count { flex: 0 0 auto; padding: 9px 12px; border: 1px solid #dfe6f4; border-radius: 6px; background: #fff; color: #465976; font-size: .84rem; font-weight: 700; }
        .question-filter { display: flex; align-items: end; gap: 12px; margin-bottom: 22px; padding: 16px; border: 1px solid #e1e7f2; border-radius: 8px; background: #fff; }
        .question-filter label { display: grid; flex: 1; gap: 6px; color: #52647e; font-size: .8rem; font-weight: 700; }
        .question-filter select { width: 100%; min-height: 42px; padding: 8px 12px; border: 1px solid #d9e1ef; border-radius: 5px; background: #fff; color: #172544; font: inherit; }
        .question-filter button { min-height: 42px; padding: 0 16px; border: 0; border-radius: 5px; background: #2255ed; color: #fff; font: inherit; font-size: .85rem; font-weight: 800; cursor: pointer; }
        .question-filter button:hover { background: #173fc7; }
        .question-list { display: grid; gap: 14px; }
        .question-card { padding: 20px 22px; border: 1px solid #e0e7f3; border-left: 3px solid #E85D04; border-radius: 7px; background: #fff; box-shadow: 0 4px 14px rgba(23, 37, 68, .035); }
        .question-meta { display: flex; flex-wrap: wrap; gap: 8px 16px; margin-bottom: 12px; color: #7888a1; font-size: .74rem; font-weight: 700; }
        .question-card h2 { margin: 0; color: #233856; font-size: 1.08rem; line-height: 1.6; font-weight: 700; }
        .question-image { display: block; max-width: min(100%, 560px); max-height: 360px; margin-top: 16px; border: 1px solid #e2e8f0; border-radius: 5px; object-fit: contain; }
        .question-answer { margin-top: 16px; border-top: 1px solid #e8edf5; }
        .question-answer summary { width: fit-content; padding-top: 14px; color: #2255ed; font-size: .86rem; font-weight: 800; cursor: pointer; }
        .question-answer pre { overflow-x: auto; margin: 12px 0 0; padding: 16px; border-radius: 5px; background: #f4f7ff; color: #283952; font: .88rem/1.65 ui-monospace, SFMono-Regular, Menlo, monospace; white-space: pre-wrap; }
        .question-empty { padding: 28px; border: 1px dashed #cbd6e8; border-radius: 8px; background: #fff; color: #687895; }
        @media (max-width: 650px) {
            .question-page { padding: 36px 18px 56px; }
            .question-heading { align-items: flex-start; flex-direction: column; }
            .question-heading h1 { font-size: 2.15rem; }
            .question-filter { align-items: stretch; flex-direction: column; }
            .question-card { padding: 17px; }
        }
    </style>
</head>
<body>
<?php include 'navbar.html'; ?>
<main class="question-page">
    <header class="question-heading">
        <div>
            <span class="question-kicker">O Level study material</span>
            <h1>Practical Questions</h1>
            <p>Browse questions by subject, work through each task, then reveal the answer when you are ready.</p>
        </div>
        <span class="question-count"><?= $questions->num_rows ?> questions</span>
    </header>

    <form class="question-filter" method="get">
        <label for="subject">Filter by subject
            <select id="subject" name="subject">
                <option value="">All subjects</option>
                <?php foreach ($subjects as $subject): ?>
                    <option value="<?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?>" <?= $subject_filter === $subject ? 'selected' : '' ?>><?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Apply filter</button>
    </form>

    <section class="question-list" aria-label="Practical question list">
        <?php if ($questions->num_rows > 0): ?>
            <?php while ($question = $questions->fetch_assoc()): ?>
                <article class="question-card">
                    <div class="question-meta">
                        <span><?= htmlspecialchars($question['subject'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($question['chapter'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <h2><?= nl2br(htmlspecialchars($question['question'], ENT_QUOTES, 'UTF-8')) ?></h2>
                    <?php if (!empty($question['image'])): ?>
                        <img class="question-image" src="admin/uploads/<?= rawurlencode(basename($question['image'])) ?>" alt="Reference image for this question" loading="lazy">
                    <?php endif; ?>
                    <?php if (trim((string) $question['answer']) !== ''): ?>
                        <details class="question-answer">
                            <summary>Show answer</summary>
                            <pre><?= htmlspecialchars($question['answer'], ENT_QUOTES, 'UTF-8') ?></pre>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="question-empty">No practical questions found<?= $subject_filter !== '' ? ' for this subject' : '' ?>.</div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>