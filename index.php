<?php
/*
 * index.php - Home page.
 */
require __DIR__ . '/includes/auth.php';

// Featured lessons: three useful categories for beginners, with their number of signs.
// LEFT JOIN keeps a category in the list even if it has no signs yet.
$featured = $pdo->query(
    "SELECT c.id, c.name, c.name_ms, c.description, c.description_ms, COUNT(s.id) AS sign_count
     FROM categories c
     LEFT JOIN signs s ON s.category_id = c.id
     WHERE c.name IN ('Alphabet', 'Greetings', 'Emergency Phrases')
     GROUP BY c.id
     ORDER BY c.id"
)->fetchAll();

$covers = category_covers();

// Three greetings for the photo cards at the top of the page
$deck = $pdo->query(
    "SELECT s.*
     FROM signs s
     JOIN categories c ON c.id = s.category_id
     WHERE c.name = 'Greetings' AND s.media_url NOT LIKE '%placeholder%'
     ORDER BY s.id LIMIT 3"
)->fetchAll();

$pageTitle = t('Home');
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-text">
    <h1><?= e(t('Learn to sign. Include everyone.')) ?></h1>
    <p><?= e(t('IsyaratKu teaches you basic Malaysian Sign Language (Bahasa Isyarat Malaysia, BIM), free and at your own pace.')) ?></p>
    <p class="hero-actions">
        <a class="button" href="<?= e(url('lessons.php')) ?>"><?= e(t('Start learning')) ?></a>
        <?php if (!current_user()): ?>
        <a class="button button-outline" href="<?= e(url('login.php?mode=register')) ?>"><?= e(t('Create a free account')) ?></a>
        <?php endif; ?>
    </p>
    </div>
    <?php if (count($deck) === 3): ?>
    <ul class="deck" aria-label="<?= e(t('Try a greeting')) ?>">
        <?php foreach ($deck as $sign): ?>
        <li>
            <a href="<?= e(url('lesson.php?id=' . $sign['category_id'] . '#sign-' . $sign['id'])) ?>">
                <span class="photo"><img src="<?= e(sign_still($sign)) ?>" alt="" width="480" height="360" loading="lazy"></span>
                <span><?= e($sign['word']) ?></span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>

<section>
    <h2><?= e(t('What is BIM?')) ?></h2>
    <p class="lead"><?= e(t('BIM is the sign language of the Malaysian Deaf community. It is a complete language with its own grammar, using the hands, face and body. It is not Malay or English shown with the hands.')) ?></p>
</section>

<section>
    <h2><?= e(t('Why does it matter?')) ?></h2>
    <ul class="card-grid card-grid-wide">
        <li class="card"><span class="card-icon" aria-hidden="true"><span class="icon icon-home"></span></span><h3><?= e(t('At home')) ?></h3><p><?= e(t('Families can share everyday conversations with a Deaf child.')) ?></p></li>
        <li class="card"><span class="card-icon" aria-hidden="true"><span class="icon icon-book"></span></span><h3><?= e(t('In class')) ?></h3><p><?= e(t('Teachers and classmates can make Deaf students feel welcome.')) ?></p></li>
        <li class="card"><span class="card-icon" aria-hidden="true"><span class="icon icon-chat"></span></span><h3><?= e(t('At the counter')) ?></h3><p><?= e(t('Service staff can greet and help Deaf customers directly.')) ?></p></li>
    </ul>
</section>

<section>
    <h2><?= e(t('Featured lessons')) ?></h2>
    <ul class="card-grid card-grid-wide">
        <?php foreach ($featured as $category): ?>
        <li class="card card-link">
            <?php card_cover($covers[$category['id']] ?? null); ?>
            <h3><a href="<?= e(url('lesson.php?id=' . $category['id'])) ?>"><?= e(local($category, 'name')) ?></a></h3>
            <p><?= e(local($category, 'description')) ?></p>
            <p class="more"><?= e(t('%d signs', $category['sign_count'])) ?></p>
        </li>
        <?php endforeach; ?>
    </ul>
    <p><a class="arrow-link" href="<?= e(url('lessons.php')) ?>"><?= e(t('See all lessons')) ?></a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
