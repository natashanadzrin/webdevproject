<?php
/*
 * about.php - About BIM, Deaf awareness and SDG 9.
 */
require __DIR__ . '/includes/auth.php';
$pageTitle = t('About BIM and Deaf Awareness');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1><?= e($pageTitle) ?></h1>
</div>
<div class="prose">

    <section>
        <h2><?= e(t('About BIM')) ?></h2>
        <p class="lead"><?= e(t("Bahasa Isyarat Malaysia (BIM) is the sign language of the Malaysian Deaf community. The Persons with Disabilities Act 2008 recognises it as Malaysia's official sign language for Deaf people.")) ?></p>
        <p><?= e(t('Sign languages are not universal: each country can have its own. BIM is also different from Kod Tangan Bahasa Malaysia (KTBM), which is a way of showing spoken Malay word by word using the hands.')) ?></p>
    </section>

    <section>
        <h2><?= e(t('Deaf culture')) ?></h2>
        <p><?= e(t('Many Deaf people see being Deaf as a culture and identity, not as something missing. "Deaf" with a capital D often refers to people who share a sign language and a community.')) ?></p>
        <p><?= e(t('People communicate in different ways. Some sign, some speak, some lip-read and many write or type. It is best to ask what the person prefers.')) ?></p>
    </section>

    <section>
        <h2><?= e(t('Basic etiquette')) ?></h2>
        <div class="card-grid card-grid-wide">
        <div class="card do">
        <h3><?= e(t('Do')) ?></h3>
        <ul class="tick-list">
            <li><?= e(t('Get attention with a small wave or a light tap on the shoulder.')) ?></li>
            <li><?= e(t('Keep eye contact, and stand where your face is well lit.')) ?></li>
            <li><?= e(t('Speak to the Deaf person, not to the interpreter.')) ?></li>
            <li><?= e(t('Use facial expressions. They are part of the language.')) ?></li>
            <li><?= e(t('Write or type if you do not understand each other.')) ?></li>
        </ul>
        </div>
        <div class="card avoid">
        <h3><?= e(t('Avoid')) ?></h3>
        <ul class="tick-list">
            <li><?= e(t('Shouting or exaggerating your mouth movements.')) ?></li>
            <li><?= e(t('Covering your mouth or turning away while speaking.')) ?></li>
            <li><?= e(t('Saying "never mind" instead of repeating yourself.')) ?></li>
            <li><?= e(t('Using the words "deaf and dumb" or "bisu". Say "Deaf" or "Pekak".')) ?></li>
        </ul>
        </div>
        </div>
    </section>

    <section class="panel">
        <h2><?= e(t('How we support SDG 9')) ?></h2>
        <p><?= t_html('Sustainable Development Goal 9 is about industry, innovation and infrastructure. %s calls for more access to information and communications technology, and for universal and affordable Internet access in the least developed countries.', '<strong>' . e(t('Target 9.c')) . '</strong>') ?></p>
        <p><?= e(t('Malaysia is not a least developed country, but slow connections, expensive data and inaccessible websites still leave people out. We apply the idea of Target 9.c in these ways:')) ?></p>
        <ul>
            <li><strong><?= e(t('Affordable:')) ?></strong> <?= e(t('every lesson is free, and Lite Mode uses less data by replacing videos with small pictures and text.')) ?></li>
            <li><strong><?= e(t('Lightweight:')) ?></strong> <?= e(t('pages are small, and media loads only when needed.')) ?></li>
            <li><strong><?= e(t('Universal:')) ?></strong> <?= e(t('the site works on phones, with a keyboard, and with larger text or high contrast.')) ?></li>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
