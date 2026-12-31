<?php
declare(strict_types=1);

$dataFile = __DIR__ . '/journal.json';
$categories = ['Family', 'Food', 'Travel', 'Rest', 'Events'];
$moods = ['Happy', 'Relaxed', 'Grateful', 'Excited', 'Cozy'];
$entries = [];
$storageError = '';
$form = [
    'title' => '',
    'date' => '',
    'category' => '',
    'mood' => '',
    'story' => '',
];
$errors = [];

function escapeHtml(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function entryText(array $entry, string $key): string
{
    $value = $entry[$key] ?? '';
    return is_scalar($value) ? (string) $value : '';
}

if (file_exists($dataFile)) {
    $json = file_get_contents($dataFile);
    if ($json === false) {
        $storageError = 'The journal file could not be read. Check its file permissions.';
    } elseif (trim($json) !== '') {
        $decodedEntries = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedEntries)) {
            $storageError = 'The journal file contains invalid JSON and was not changed.';
        } else {
            $entries = array_values(array_filter($decodedEntries, 'is_array'));
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $field => $_) {
        $value = $_POST[$field] ?? '';
        $form[$field] = is_string($value) ? $value : '';
    }

    $title = trim($form['title']);
    $date = trim($form['date']);
    $category = trim($form['category']);
    $mood = trim($form['mood']);
    $story = trim($form['story']);

    if ($title === '') {
        $errors[] = 'Please enter an entry title.';
    } elseif (mb_strlen($title, 'UTF-8') < 3) {
        $errors[] = 'The title must be at least 3 characters long.';
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $dateIssues = DateTimeImmutable::getLastErrors();
    if (
        $date === ''
        || $parsedDate === false
        || ($dateIssues !== false && ($dateIssues['warning_count'] > 0 || $dateIssues['error_count'] > 0))
        || $parsedDate->format('Y-m-d') !== $date
    ) {
        $errors[] = 'Please enter a valid date.';
    }

    if (!in_array($category, $categories, true)) {
        $errors[] = 'Please choose a valid category.';
    }
    if (!in_array($mood, $moods, true)) {
        $errors[] = 'Please choose a valid mood.';
    }
    if ($story === '') {
        $errors[] = 'Please enter your journal story.';
    } elseif (mb_strlen($story, 'UTF-8') < 10) {
        $errors[] = 'Your story must be at least 10 characters long.';
    }

    $photoFile = $_FILES['photo'] ?? null;
    $photoTemporaryPath = null;
    $photoExtension = null;
    if ($photoFile !== null && !is_array($photoFile)) {
        $errors[] = 'The uploaded photo could not be processed.';
    } elseif (is_array($photoFile) && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploadError = $photoFile['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_OK) {
            $errors[] = $uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
                ? 'The photo must be 5 MB or smaller.'
                : 'The photo upload failed. Please try again.';
        } elseif (
            !isset($photoFile['tmp_name'], $photoFile['size'])
            || !is_string($photoFile['tmp_name'])
            || !is_uploaded_file($photoFile['tmp_name'])
        ) {
            $errors[] = 'The uploaded photo could not be processed.';
        } elseif ((int) $photoFile['size'] > 5 * 1024 * 1024) {
            $errors[] = 'The photo must be 5 MB or smaller.';
        } else {
            $imageInfo = getimagesize($photoFile['tmp_name']);
            $allowedImageTypes = [
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_GIF => 'gif',
                IMAGETYPE_WEBP => 'webp',
            ];
            if ($imageInfo === false || !isset($allowedImageTypes[$imageInfo[2] ?? null])) {
                $errors[] = 'Please upload a JPG, PNG, GIF, or WebP image.';
            } else {
                $photoTemporaryPath = $photoFile['tmp_name'];
                $photoExtension = $allowedImageTypes[$imageInfo[2]];
            }
        }
    }

    if ($storageError !== '') {
        $errors[] = 'Your entry cannot be saved until the journal file is fixed.';
    }

    if ($errors === []) {
        $photoPath = '';
        $savedPhotoFile = null;
        if ($photoTemporaryPath !== null && $photoExtension !== null) {
            $uploadDirectory = __DIR__ . '/uploads';
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                $errors[] = 'The photo folder could not be created. Check folder permissions.';
            } else {
                $photoFileName = bin2hex(random_bytes(16)) . '.' . $photoExtension;
                $savedPhotoFile = $uploadDirectory . '/' . $photoFileName;
                if (!move_uploaded_file($photoTemporaryPath, $savedPhotoFile)) {
                    $errors[] = 'The photo could not be saved. Check folder permissions.';
                    $savedPhotoFile = null;
                } else {
                    $photoPath = 'uploads/' . $photoFileName;
                }
            }
        }

        if ($errors !== []) {
            $photoPath = '';
        } else {
            array_unshift($entries, [
                'title' => $title,
                'date' => $date,
                'category' => $category,
                'mood' => $mood,
                'story' => $story,
                'photo' => $photoPath,
            ]);

            $json = json_encode(
                $entries,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            if ($json === false) {
                $errors[] = 'The entry could not be encoded as JSON: ' . json_last_error_msg();
            } elseif (file_put_contents($dataFile, $json . PHP_EOL, LOCK_EX) === false) {
                $errors[] = 'The journal could not be saved. Check that the folder is writable.';
            } else {
                header('Location: index.php?added=1#journal');
                exit;
            }
            if ($errors !== [] && $savedPhotoFile !== null && is_file($savedPhotoFile)) {
                unlink($savedPhotoFile);
            }
        }
    }
}

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$selectedCategory = isset($_GET['category']) && is_string($_GET['category'])
    ? trim($_GET['category'])
    : '';
$filteredEntries = array_filter($entries, static function (array $entry) use ($query, $selectedCategory): bool {
    if ($selectedCategory !== '' && entryText($entry, 'category') !== $selectedCategory) {
        return false;
    }

    if ($query === '') {
        return true;
    }

    $searchableText = implode(' ', [
        entryText($entry, 'title'),
        entryText($entry, 'date'),
        entryText($entry, 'category'),
        entryText($entry, 'mood'),
        entryText($entry, 'story'),
    ]);

    return mb_stripos($searchableText, $query, 0, 'UTF-8') !== false;
});

$pageTitle = 'Snow Miku\'s Holiday Journal';
require __DIR__ . '/header.php';
?>

<main>
    <section class="hero-panel" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow">SNOW MIKU'S WINTER MEMORY MIXTAPE</p>
            <h1 id="hero-title">A little <span>snowy magic</span>, saved forever.</h1>
            <p class="hero-description">
                Collect the cozy moments, favorite flavors, and happy surprises that made your winter yours.
                Add a memory to the journal, then find it again whenever you need a little sparkle.
            </p>
            <a class="btn btn-miku" href="#new-entry">＋&nbsp; Add a memory</a>
        </div>
        <div class="miku-card" aria-label="Snow Miku-inspired winter music illustration">
            <div class="snowflake snowflake-one">❄</div>
            <div class="snowflake snowflake-two">✧</div>
            <div class="headphone halo"></div>
            <div class="miku-orb"><span>SNOW MIKU</span><strong>❄</strong></div>
            <div class="music-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
            <p>SNOW · SONGS · SWEET MEMORIES</p>
        </div>
    </section>

    <?php if ($storageError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= escapeHtml($storageError) ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['added']) && $_GET['added'] === '1'): ?>
        <div class="alert alert-success" role="status">Your memory is saved in the journal. Keep making memories! ✨</div>
    <?php endif; ?>

    <section class="journal-section" id="journal" aria-labelledby="journal-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">YOUR SNOW DAY PLAYLIST</p>
                <h2 id="journal-title">Winter memory library <span class="heading-sparkle">✦</span></h2>
            </div>
            <div class="journal-actions">
                <span class="entry-count"><?= count($filteredEntries) ?> <?= count($filteredEntries) === 1 ? 'memory' : 'memories' ?></span>
                <a class="btn btn-miku btn-add-entry" href="#new-entry">＋ Add entry</a>
            </div>
        </div>

        <form class="search-panel row g-3 align-items-end" action="index.php" method="get">
            <div class="col-12 col-md-6">
                <label for="q" class="form-label">Search your memories</label>
                <input
                    class="form-control"
                    type="search"
                    id="q"
                    name="q"
                    value="<?= escapeHtml($query) ?>"
                    placeholder="Try “cookies”, “family”, or a happy moment"
                >
            </div>
            <div class="col-12 col-md-4">
                <label for="category-filter" class="form-label">Filter by category</label>
                <select class="form-select" id="category-filter" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $option): ?>
                        <option value="<?= escapeHtml($option) ?>" <?= $selectedCategory === $option ? 'selected' : '' ?>>
                            <?= escapeHtml($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button class="btn btn-search flex-grow-1" type="submit">Find</button>
                <?php if ($query !== '' || $selectedCategory !== ''): ?>
                    <a class="btn btn-clear" href="index.php" aria-label="Clear search and filters">Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($filteredEntries === []): ?>
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">♫</div>
                <h3><?= $entries === [] ? 'Your playlist is waiting' : 'No matching memories yet' ?></h3>
                <p>
                    <?= $entries === []
                        ? 'Add your first holiday moment below and let the memories begin.'
                        : 'Try another keyword or category to find the memory you are looking for.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="entry-grid">
                <?php foreach ($filteredEntries as $entry): ?>
                    <?php
                    $entryDate = entryText($entry, 'date');
                    $parsedEntryDate = DateTimeImmutable::createFromFormat('!Y-m-d', $entryDate);
                    $displayDate = $parsedEntryDate !== false ? $parsedEntryDate->format('F j, Y') : $entryDate;
                    $photoPath = entryText($entry, 'photo');
                    $hasPhoto = preg_match('/\Auploads\/[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/', $photoPath) === 1
                        && is_file(__DIR__ . '/' . $photoPath);
                    ?>
                    <article class="memory-card">
                        <?php if ($hasPhoto): ?>
                            <img class="memory-photo" src="<?= escapeHtml($photoPath) ?>" alt="Photo for <?= escapeHtml(entryText($entry, 'title')) ?>" loading="lazy">
                        <?php endif; ?>
                        <div class="memory-card-top">
                            <span class="category-pill"><?= escapeHtml(entryText($entry, 'category')) ?></span>
                            <span class="mood-label">♪ <?= escapeHtml(entryText($entry, 'mood')) ?></span>
                        </div>
                        <h3><?= escapeHtml(entryText($entry, 'title')) ?></h3>
                        <p class="memory-date"><?= escapeHtml($displayDate) ?></p>
                        <p class="memory-story"><?= nl2br(escapeHtml(entryText($entry, 'story'))) ?></p>
                        <div class="card-note" aria-hidden="true">❄ &nbsp; a moment to remember</div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="form-section" id="new-entry" aria-labelledby="form-title">
        <div class="form-intro">
            <p class="eyebrow">ADD A NEW WINTER TRACK</p>
            <h2 id="form-title">Save a winter memory</h2>
            <p>Your entry is saved to <code>journal.json</code> on this computer.</p>
        </div>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger validation-alert" role="alert">
                <strong>Almost there! Please fix the following:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li><?= escapeHtml($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="entry-form" action="index.php#new-entry" method="post" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-12 col-md-7">
                    <label for="title" class="form-label">Entry title</label>
                    <input class="form-control" type="text" id="title" name="title" value="<?= escapeHtml($form['title']) ?>" placeholder="The night we decorated the tree" required>
                </div>
                <div class="col-12 col-md-5">
                    <label for="date" class="form-label">Date</label>
                    <input class="form-control" type="date" id="date" name="date" value="<?= escapeHtml($form['date']) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category" required>
                        <option value="">Choose a category</option>
                        <?php foreach ($categories as $option): ?>
                            <option value="<?= escapeHtml($option) ?>" <?= $form['category'] === $option ? 'selected' : '' ?>>
                                <?= escapeHtml($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="mood" class="form-label">Mood</label>
                    <select class="form-select" id="mood" name="mood" required>
                        <option value="">Choose a mood</option>
                        <?php foreach ($moods as $option): ?>
                            <option value="<?= escapeHtml($option) ?>" <?= $form['mood'] === $option ? 'selected' : '' ?>>
                                <?= escapeHtml($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="story" class="form-label">Your journal story</label>
                    <textarea class="form-control" id="story" name="story" rows="5" placeholder="What happened? Who was there? What made it special?" required><?= escapeHtml($form['story']) ?></textarea>
                    <div class="form-text">Write at least 10 characters. Your words will be safely saved and displayed as text.</div>
                </div>
                <div class="col-12">
                    <label for="photo" class="form-label">Add a photo <span class="optional-label">(optional)</span></label>
                    <input class="form-control photo-input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="form-text">JPG, PNG, GIF, or WebP. Maximum file size: 5 MB.</div>
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                    <button class="btn btn-miku btn-save" type="submit">Save this memory&nbsp; ❄</button>
                    <span class="privacy-note">Only you, on this device, can add to this local journal.</span>
                </div>
            </div>
        </form>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>
