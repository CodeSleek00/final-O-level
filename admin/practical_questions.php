<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_home.php');
    exit();
}

include '../db_connect.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$message = '';
$message_type = 'success';
$upload_dir = __DIR__ . '/uploads';

$remove_image = function ($filename) use ($upload_dir) {
    $filename = basename((string) $filename);
    if ($filename !== '' && is_file($upload_dir . DIRECTORY_SEPARATOR . $filename)) {
        unlink($upload_dir . DIRECTORY_SEPARATOR . $filename);
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Please reload the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

    if ($action === 'delete' && $id > 0) {
        $image_stmt = $conn->prepare('SELECT image FROM practical_questions WHERE id = ?');
        $image_stmt->bind_param('i', $id);
        $image_stmt->execute();
        $old_question = $image_stmt->get_result()->fetch_assoc();

        $delete_stmt = $conn->prepare('DELETE FROM practical_questions WHERE id = ?');
        $delete_stmt->bind_param('i', $id);
        if ($delete_stmt->execute()) {
            if ($old_question) {
                $remove_image($old_question['image']);
            }
            header('Location: practical_questions.php?notice=deleted');
            exit();
        }
        $message = 'Could not delete the question.';
        $message_type = 'error';
    } elseif ($action === 'save') {
        $subject = trim($_POST['subject'] ?? '');
        $chapter = trim($_POST['chapter'] ?? '');
        $question_text = trim($_POST['question'] ?? '');
        $answer = trim($_POST['answer'] ?? '');
        $existing = null;

        if ($id > 0) {
            $existing_stmt = $conn->prepare('SELECT image FROM practical_questions WHERE id = ?');
            $existing_stmt->bind_param('i', $id);
            $existing_stmt->execute();
            $existing = $existing_stmt->get_result()->fetch_assoc();
        }

        if ($subject === '' || $chapter === '' || $question_text === '') {
            $message = 'Subject, chapter, and question are required.';
            $message_type = 'error';
        } elseif ($id > 0 && !$existing) {
            $message = 'That question could not be found.';
            $message_type = 'error';
        } else {
            $image_name = $existing['image'] ?? null;
            $new_image_name = null;
            $upload = $_FILES['image'] ?? null;

            if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
                $allowed_images = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                ];
                $file_info = new finfo(FILEINFO_MIME_TYPE);
                $mime_type = $upload['error'] === UPLOAD_ERR_OK ? $file_info->file($upload['tmp_name']) : false;

                if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024 || !isset($allowed_images[$mime_type])) {
                    $message = 'Choose a JPG, PNG, GIF, or WebP image smaller than 5 MB.';
                    $message_type = 'error';
                } elseif (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                    $message = 'The upload folder could not be created.';
                    $message_type = 'error';
                } else {
                    $new_image_name = bin2hex(random_bytes(16)) . '.' . $allowed_images[$mime_type];
                    if (!move_uploaded_file($upload['tmp_name'], $upload_dir . DIRECTORY_SEPARATOR . $new_image_name)) {
                        $message = 'The image could not be uploaded.';
                        $message_type = 'error';
                        $new_image_name = null;
                    } else {
                        $image_name = $new_image_name;
                    }
                }
            }

            if ($message === '') {
                if ($id > 0) {
                    $save_stmt = $conn->prepare('UPDATE practical_questions SET subject = ?, chapter = ?, question = ?, answer = ?, image = ? WHERE id = ?');
                    $save_stmt->bind_param('sssssi', $subject, $chapter, $question_text, $answer, $image_name, $id);
                } else {
                    $save_stmt = $conn->prepare('INSERT INTO practical_questions (subject, chapter, question, answer, image) VALUES (?, ?, ?, ?, ?)');
                    $save_stmt->bind_param('sssss', $subject, $chapter, $question_text, $answer, $image_name);
                }

                if ($save_stmt->execute()) {
                    if ($new_image_name && !empty($existing['image'])) {
                        $remove_image($existing['image']);
                    }
                    header('Location: practical_questions.php?notice=' . ($id > 0 ? 'updated' : 'added'));
                    exit();
                }
                if ($new_image_name) {
                    $remove_image($new_image_name);
                }
                $message = 'Could not save the question.';
                $message_type = 'error';
            }
        }
    }
}

if (isset($_GET['notice'])) {
    $notices = [
        'added' => 'Practical question added.',
        'updated' => 'Practical question updated.',
        'deleted' => 'Practical question deleted.',
    ];
    $message = $notices[$_GET['notice']] ?? '';
}

$edit_question = null;
$edit_id = filter_var($_GET['edit'] ?? ($_POST['id'] ?? 0), FILTER_VALIDATE_INT) ?: 0;
if ($edit_id > 0) {
    $edit_stmt = $conn->prepare('SELECT id, subject, chapter, question, answer, image FROM practical_questions WHERE id = ?');
    $edit_stmt->bind_param('i', $edit_id);
    $edit_stmt->execute();
    $edit_question = $edit_stmt->get_result()->fetch_assoc();
}

$questions = $conn->query('SELECT id, subject, chapter, question, image FROM practical_questions ORDER BY id DESC');
$page_title = 'Practical Questions';
include 'admin_header.php';
?>

<div class="admin-container">
    <div class="section-header">
        <h2>Practical Questions</h2>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $message_type === 'error' ? 'error' : 'success' ?>" role="status">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="practical-admin-grid">
        <section class="practical-admin-panel" id="question-form">
            <h3><?= $edit_question ? 'Edit question' : 'Add a question' ?></h3>
            <form class="question-admin-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= intval($edit_question['id'] ?? ($_POST['id'] ?? 0)) ?>">

                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" value="<?= htmlspecialchars($edit_question['subject'] ?? ($_POST['subject'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="form-group">
                    <label for="chapter">Chapter</label>
                    <input type="text" id="chapter" name="chapter" value="<?= htmlspecialchars($edit_question['chapter'] ?? ($_POST['chapter'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="form-group">
                    <label for="question">Question</label>
                    <textarea id="question" name="question" required><?= htmlspecialchars($edit_question['question'] ?? ($_POST['question'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="answer">Answer</label>
                    <textarea id="answer" name="answer"><?= htmlspecialchars($edit_question['answer'] ?? ($_POST['answer'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Reference image <span>(optional, max 5 MB)</span></label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                    <?php if (!empty($edit_question['image'])): ?>
                        <small>Current image: <?= htmlspecialchars($edit_question['image'], ENT_QUOTES, 'UTF-8') ?></small>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-full"><?= $edit_question ? 'Save changes' : 'Add question' ?></button>
            </form>
            <?php if ($edit_question): ?>
                <a class="btn-back" href="practical_questions.php">Cancel editing</a>
            <?php endif; ?>
        </section>

        <section class="practical-admin-panel">
            <div class="question-list-heading">
                <h3>Saved questions</h3>
                <span><?= $questions->num_rows ?> total</span>
            </div>
            <?php if ($questions->num_rows > 0): ?>
                <div class="question-admin-list">
                    <?php while ($question = $questions->fetch_assoc()): ?>
                        <article class="question-admin-item">
                            <div>
                                <div class="question-admin-meta"><?= htmlspecialchars($question['subject'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($question['chapter'], ENT_QUOTES, 'UTF-8') ?></div>
                                <p><?= htmlspecialchars(substr(strip_tags($question['question']), 0, 150), ENT_QUOTES, 'UTF-8') ?><?= strlen(strip_tags($question['question'])) > 150 ? '…' : '' ?></p>
                            </div>
                            <div class="question-admin-actions">
                                <a href="?edit=<?= intval($question['id']) ?>#question-form">Edit</a>
                                <form method="post" onsubmit="return confirm('Delete this practical question?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= intval($question['id']) ?>">
                                    <button type="submit">Delete</button>
                                </form>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="question-admin-empty">No practical questions have been added yet.</p>
            <?php endif; ?>
        </section>
    </div>
</div>

</body>
</html>