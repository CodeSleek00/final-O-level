<?php include "db_connect.php";
$sid = $_GET['sid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO TITLE -->
    <title>O Level Mock Test Sets | Select Test Set | NIELIT O Level Mock Test</title>
    
    <!-- META DESCRIPTION -->
    <meta name="description" content="Select O Level mock test set for practice. Choose from available test sets for M1-R5, M2-R5, M3-R5, M4-R5. Free O Level mock test preparation by Faiz Computer Institute.">
    
    <!-- KEYWORDS -->
    <meta name="keywords" content="O Level Mock Test, Test Sets, O Level Test Sets, NIELIT Mock Test, O Level Practice Test, Mock Test Sets, O Level Exam Preparation, O Level Online Test">
    
    <meta name="author" content="Faiz Computer Institute">
    <meta name="robots" content="index, follow">
    
    <!-- CANONICAL -->
    <link rel="canonical" href="https://www.faizcomputerinstitute.com/sets.php">
    
    <!-- OPEN GRAPH -->
    <meta property="og:title" content="O Level Mock Test Sets | Test Selection">
    <meta property="og:description" content="Select O Level mock test set for practice.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://www.faizcomputerinstitute.com/sets.php">
    <meta property="og:image" content="https://www.faizcomputerinstitute.com/image/olevel.png">
    
    <!-- TWITTER -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="O Level Mock Test Sets | NIELIT">
    <meta name="twitter:description" content="Select O Level mock test set for practice.">
    
    <title>Select Test Set</title>
    <link rel="icon" type="image/png" href="image/olevel.png">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; padding: clamp(24px, 6vw, 72px) 20px; font-family: 'Manrope', sans-serif; color: #233746; background: #f5f7f6; }
        .selection-shell { width: min(100%, 1080px); margin: 0 auto; }
        .selection-back { color: #315f7d; text-decoration: none; font-size: .9rem; font-weight: 700; }
        .selection-back:hover { color: #b54708; }
        .selection-hero { padding: 44px 0 30px; }
        .selection-kicker { color: #b54708; font-size: .76rem; font-weight: 800; text-transform: uppercase; }
        .selection-hero h1 { margin: 10px 0; color: #1d415a; font-size: 3rem; line-height: 1.12; }
        .selection-hero p { max-width: 580px; color: #65758b; font-size: 1rem; }
        .choice-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 245px), 1fr)); gap: 16px; }
        .choice-card { position: relative; display: flex; min-height: 168px; flex-direction: column; justify-content: space-between; padding: 22px; overflow: hidden; border: 1px solid #dce4e5; border-radius: 5px; background: #fff; color: #1d415a; text-decoration: none; box-shadow: 0 3px 12px rgba(31, 69, 111, .04); transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease; animation: card-enter .45s both; }
        .choice-card::after { content: '\2197'; position: absolute; right: 20px; bottom: 17px; color: #b54708; font-size: 1.25rem; transition: transform .2s ease; }
        .choice-card:hover, .choice-card:focus-visible { transform: translateY(-2px); border-color: #E85D04; box-shadow: 0 8px 20px rgba(31, 69, 111, .08); outline: none; }
        .choice-card:hover::after { transform: translate(3px, -3px); }
        .choice-index { color: #90a4bc; font-size: .78rem; font-weight: 800; }
        .choice-card strong { max-width: 85%; font-size: 1.15rem; }
        .choice-card span:last-child { color: #718198; font-size: .84rem; }
        .empty-state { padding: 28px; border: 1px dashed #b9c9dc; border-radius: 8px; color: #65758b; background: #fff; }
        @keyframes card-enter { from { opacity: 0; } to { opacity: 1; } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
        @media (max-width: 520px) { .selection-hero { padding-top: 32px; } .selection-hero h1 { font-size: 2.2rem; } .choice-card { min-height: 142px; } }
    </style>
</head>
<body>
<main class="selection-shell">
    <a class="selection-back" href="subjects.php">&larr; All subjects</a>
    <header class="selection-hero">
        <span class="selection-kicker">Mock test series</span>
        <h1>Choose a test set</h1>
        <p>Select a set when you are ready to begin your timed practice.</p>
    </header>
    <section class="choice-grid" aria-label="Available test sets">
    <?php
    $q = $conn->query("SELECT * FROM test_sets WHERE subject_id=$sid");
    $index = 0;
    while($set = $q->fetch_assoc()):
        $index++;
    ?>
        <a class="choice-card" style="animation-delay: <?= min($index * 55, 330) ?>ms" href="exam.php?sid=<?= intval($sid) ?>&amp;setid=<?= intval($set['id']) ?>">
            <span class="choice-index">TEST SET <?= str_pad((string)$index, 2, '0', STR_PAD_LEFT) ?></span>
            <strong><?= htmlspecialchars($set['set_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span>Begin practice</span>
        </a>
    <?php endwhile; ?>
    </section>
</main>
</body>
</html>
