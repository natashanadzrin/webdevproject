<?php
/*
 * about.php - About BIM, Deaf awareness and SDG 9.
 */
require __DIR__ . '/includes/auth.php';
$pageTitle = 'About BIM and Deaf Awareness';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>About BIM and Deaf Awareness</h1>
</div>
<div class="prose">

    <section>
        <h2>About BIM</h2>
        <p class="lead">Bahasa Isyarat Malaysia (BIM) is the sign language of the Malaysian Deaf community. The Persons with Disabilities Act 2008 recognises it as Malaysia's official sign language for Deaf people.</p>
        <p>Sign languages are not universal: each country can have its own. BIM is also different from Kod Tangan Bahasa Malaysia (KTBM), which is a way of showing spoken Malay word by word using the hands.</p>
    </section>

    <section>
        <h2>Deaf culture</h2>
        <p>Many Deaf people see being Deaf as a culture and identity, not as something missing. "Deaf" with a capital D often refers to people who share a sign language and a community.</p>
        <p>People communicate in different ways. Some sign, some speak, some lip-read and many write or type. It is best to ask what the person prefers.</p>
    </section>

    <section>
        <h2>Basic etiquette</h2>
        <div class="card-grid card-grid-wide">
        <div class="card do">
        <h3>Do</h3>
        <ul class="tick-list">
            <li>Get attention with a small wave or a light tap on the shoulder.</li>
            <li>Keep eye contact, and stand where your face is well lit.</li>
            <li>Speak to the Deaf person, not to the interpreter.</li>
            <li>Use facial expressions. They are part of the language.</li>
            <li>Write or type if you do not understand each other.</li>
        </ul>
        </div>
        <div class="card avoid">
        <h3>Avoid</h3>
        <ul class="tick-list">
            <li>Shouting or exaggerating your mouth movements.</li>
            <li>Covering your mouth or turning away while speaking.</li>
            <li>Saying "never mind" instead of repeating yourself.</li>
            <li>Using the words "deaf and dumb" or "bisu". Say "Deaf" or "Pekak".</li>
        </ul>
        </div>
        </div>
    </section>

    <section class="panel">
        <h2>How we support SDG 9</h2>
        <p>Sustainable Development Goal 9 is about industry, innovation and infrastructure. <strong>Target 9.c</strong> calls for more access to information and communications technology, and for universal and affordable Internet access in the least developed countries.</p>
        <p>Malaysia is not a least developed country, but slow connections, expensive data and inaccessible websites still leave people out. We apply the idea of Target 9.c in these ways:</p>
        <ul>
            <li><strong>Affordable:</strong> every lesson is free, and Lite Mode uses less data by replacing videos with small pictures and text.</li>
            <li><strong>Lightweight:</strong> pages are small, and media loads only when needed.</li>
            <li><strong>Universal:</strong> the site works on phones, with a keyboard, and with larger text or high contrast.</li>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
