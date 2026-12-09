/* main.js - menu, forms, videos, toolbar and animations. No libraries. */

// ---------- Mobile menu ----------
// Without JavaScript the menu simply stays open, so it always works (see style.css).
const menuButton = document.getElementById('menu-button');
const mainNav = document.getElementById('main-nav');

function setMenu(open) {
    menuButton.setAttribute('aria-expanded', String(open));   // announced by screen readers
    mainNav.classList.toggle('is-open', open);
}

menuButton.addEventListener('click', function () {
    setMenu(menuButton.getAttribute('aria-expanded') !== 'true');
});
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        menuButton.focus();
    }
});

// ---------- Text in English and Bahasa Melayu ----------
// PHP writes the page's language in <html lang="en"> or <html lang="ms">.
const TEXTS = {
    en: { required: 'This field is required.', noMatch: 'The passwords do not match.',
          tooBig: 'The file must be %s MB or smaller.', play: 'Play', pause: 'Pause' },
    ms: { required: 'Ruangan ini wajib diisi.', noMatch: 'Kata laluan tidak sepadan.',
          tooBig: 'Saiz fail mestilah tidak melebihi %s MB.', play: 'Main', pause: 'Jeda' }
};
const TEXT = TEXTS[document.documentElement.lang] || TEXTS.en;

// ---------- Form validation ----------
// For quick feedback only. PHP checks everything again on the server.
function getError(input) {
    if (input.validity.valueMissing) return TEXT.required;
    // data-match="password" means: must equal the field with that id
    if (input.dataset.match && input.value !== document.getElementById(input.dataset.match).value) {
        return TEXT.noMatch;
    }
    // data-max-mb="5" on a file input means: no larger than 5 MB
    if (input.dataset.maxMb && input.files[0] && input.files[0].size > input.dataset.maxMb * 1024 * 1024) {
        return TEXT.tooBig.replace('%s', input.dataset.maxMb);
    }
    if (input.validity.valid) return '';
    return input.dataset.message || input.validationMessage;
}

document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.noValidate = true;   // use our messages instead of browser pop-ups
    form.addEventListener('submit', function (event) {
        let firstInvalid = null;
        form.querySelectorAll('input, select, textarea').forEach(function (input) {
            const errorBox = document.getElementById(input.id + '-error');
            if (!input.id || !errorBox) return;
            const message = getError(input);
            errorBox.textContent = message;
            if (message) {
                input.setAttribute('aria-invalid', 'true');
                firstInvalid = firstInvalid || input;
            } else {
                input.removeAttribute('aria-invalid');
            }
        });
        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
        }
    });
});

// ---------- YouTube videos ----------
// The player is only loaded when the user clicks Play. We control it by sending
// messages (YouTube's "IFrame API"), so no extra script is downloaded.
const YOUTUBE = 'https://www.youtube-nocookie.com';

function sendToYouTube(box, command, args) {
    const player = box.querySelector('iframe');
    if (player) {
        player.contentWindow.postMessage(JSON.stringify({ event: 'command', func: command, args: args }), YOUTUBE);
    }
}

function setYouTubeSpeed(box) {
    const slowButton = box.parentElement.querySelector('[data-action="slow"]');
    sendToYouTube(box, 'setPlaybackRate', [slowButton.getAttribute('aria-pressed') === 'true' ? 0.5 : 1]);
}

function playYouTube(box) {
    const player = document.createElement('iframe');
    player.src = YOUTUBE + '/embed/' + box.dataset.youtube
        + '?autoplay=1&mute=1&rel=0&playsinline=1&enablejsapi=1&origin=' + encodeURIComponent(location.origin);
    player.title = box.dataset.title;
    player.allow = 'autoplay; fullscreen';
    player.referrerPolicy = 'strict-origin-when-cross-origin';   // YouTube needs to know our site
    player.addEventListener('load', function () {                // ask the player to report to us
        player.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 1 }), YOUTUBE);
    });
    box.querySelector('.youtube-play').hidden = true;
    box.append(player);
    player.focus();
}

function stopYouTube(box) {
    const player = box.querySelector('iframe');
    if (player) {
        player.remove();
        box.querySelector('.youtube-play').hidden = false;
    }
}

document.querySelectorAll('.youtube-play').forEach(function (link) {
    link.addEventListener('click', function (event) {
        event.preventDefault();          // play here instead of opening YouTube
        playYouTube(link.parentElement);
    });
});

// When a player is ready, apply slow motion if it was already switched on
window.addEventListener('message', function (event) {
    if (event.origin !== YOUTUBE || !String(event.data).includes('"onReady"')) return;
    document.querySelectorAll('.youtube').forEach(function (box) {
        const player = box.querySelector('iframe');
        if (player && player.contentWindow === event.source) setYouTubeSpeed(box);
    });
});

// ---------- Sign videos: slow motion and replay ----------
document.querySelectorAll('[data-action]').forEach(function (button) {
    button.addEventListener('click', function () {
        const box = button.closest('.full-media');
        const video = box.querySelector('video');
        const gif = box.querySelector('img');
        const youtube = box.querySelector('.youtube');

        if (youtube) {
            if (button.dataset.action === 'slow') {
                button.setAttribute('aria-pressed', String(button.getAttribute('aria-pressed') !== 'true'));
                setYouTubeSpeed(youtube);
            } else if (youtube.querySelector('iframe')) {
                sendToYouTube(youtube, 'seekTo', [0, true]);
                sendToYouTube(youtube, 'playVideo', []);
            } else {
                playYouTube(youtube);
            }
            return;
        }

        if (button.dataset.action === 'slow') {
            const slow = button.getAttribute('aria-pressed') !== 'true';
            button.setAttribute('aria-pressed', String(slow));
            // defaultPlaybackRate keeps the speed when the video loads later
            video.defaultPlaybackRate = video.playbackRate = slow ? 0.5 : 1;
        } else if (video) {
            video.currentTime = 0;
            video.play().catch(function () { /* video missing or blocked */ });
        } else if (gif) {
            const src = gif.src;   // loading a GIF again restarts it
            gif.src = '';
            gif.src = src;
        }
    });
});

// ---------- Ask before deleting ----------
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// ---------- Accessibility toolbar (see also prefs.js) ----------
const prefButtons = document.querySelectorAll('[data-pref]');

function updatePrefButtons() {
    prefButtons.forEach(function (button) {
        const on = root.dataset[button.dataset.pref] === button.dataset.value;
        button.setAttribute('aria-pressed', String(on));
    });
}

prefButtons.forEach(function (button) {
    button.addEventListener('click', function () {
        const on = button.getAttribute('aria-pressed') === 'true';
        // Toggle buttons have data-off; text size buttons do not
        const turnOff = on && button.dataset.off;
        setPref(button.dataset.pref, turnOff ? button.dataset.off : button.dataset.value);
        updatePrefButtons();
        // Stop videos that Lite Mode has just hidden
        if (button.dataset.pref === 'lite' && root.dataset.lite === 'on') {
            document.querySelectorAll('.full-media.chosen').forEach(function (box) { box.classList.remove('chosen'); });
            document.querySelectorAll('video').forEach(function (video) { video.pause(); });
            document.querySelectorAll('.youtube').forEach(stopYouTube);
        }
    });
});
updatePrefButtons();

// ---------- Scrolling: header shadow and "Back to top" ----------
function checkScroll() {
    root.classList.toggle('moved', window.scrollY > 70);       // past the toolbar
    root.classList.toggle('scrolled', window.scrollY > 600);   // far enough for "Back to top"
}
window.addEventListener('scroll', checkScroll, { passive: true });
checkScroll();

// ---------- Quiz: count the answered questions ----------
const quizCount = document.getElementById('quiz-count');

function updateQuizCount() {
    const answered = document.querySelectorAll('fieldset :checked').length;
    quizCount.textContent = answered;
    document.getElementById('quiz-progress').value = answered;
}

if (quizCount) {
    document.addEventListener('change', updateQuizCount);
    updateQuizCount();
}

// ---------- Animations ----------
// Skipped when the user has turned off motion on their device.
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Count from 0 to a number over 0.9 seconds, calling show() on every frame
function countUp(target, show) {
    const start = performance.now();
    function frame(now) {
        const time = Math.min((now - start) / 900, 1);        // 0 at the start, 1 at the end
        const eased = 1 - Math.pow(1 - time, 3);              // fast first, then slower
        show(time < 1 ? target * eased : target);
        if (time < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
}

if (!reduceMotion && 'IntersectionObserver' in window) {
    // Cards and headings below the screen fade in when they are scrolled into view
    const revealer = new IntersectionObserver(function (entries) {
        entries.filter(function (entry) { return entry.isIntersecting; }).forEach(function (entry, index) {
            const element = entry.target;
            element.style.setProperty('--i', Math.min(index, 5));   // each one starts a little later
            element.classList.replace('waiting', 'reveal');
            revealer.unobserve(element);
        });
    });
    document.querySelectorAll('main .card, main section > h2, main .panel, main .table-wrap').forEach(function (element) {
        // Only hide what the user cannot see yet, so nothing flashes
        if (element.getBoundingClientRect().top > window.innerHeight) {
            element.classList.add('waiting');
            revealer.observe(element);
        }
    });
    document.addEventListener('animationend', function (event) {
        event.target.classList.remove('reveal');
    });

    // Progress bars fill up, and dashboard numbers count up
    const counter = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            counter.unobserve(entry.target);
            const element = entry.target;
            if (element.tagName === 'PROGRESS') {
                countUp(element.value, function (value) { element.value = value; });
            } else {
                countUp(Number(element.textContent), function (value) { element.textContent = Math.round(value); });
            }
        });
    });
    document.querySelectorAll('.card progress, .stats dd').forEach(function (element) { counter.observe(element); });
}

// ---------- Flipbooks: moving pictures for Lite Mode and the quiz ----------
// Our own signs have a "strip": one tall image with screenshots of the whole sign, one
// below the other. We move it up one picture at a time, like the film in an old cinema.
// For real movement, "Watch video" loads the full video of that one sign.
const PICTURE_TIME = 120;     // milliseconds per picture: the same speed as the video
const LAST_TIME = 900;        // the last picture stays longer before it starts again
const flipbooks = [];

function playStrip(strip) {
    // Every picture is 16:9, so the shape of the strip tells us how many there are
    const count = Math.round(strip.naturalHeight / (strip.naturalWidth * 9 / 16));
    const moveTime = (count - 1) * PICTURE_TIME;
    const end = 'translateY(' + (-100 * (count - 1) / count) + '%)';
    strip.className = 'strip';
    if (count === 1) return [];   // a sign without movement
    return [strip.animate([
        { transform: 'translateY(0)', offset: 0, easing: 'steps(' + (count - 1) + ')' },   // jump, do not slide
        { transform: end, offset: moveTime / (moveTime + LAST_TIME) },
        { transform: end, offset: 1 }
    ], { duration: moveTime + LAST_TIME, iterations: Infinity })];
}

// A sign without a strip uses three pictures from YouTube that fade into each other.
// They lie on top of each other: 1 at the bottom, 3 on top.
function fadePictures(pictures) {
    const options = { duration: 2600, iterations: Infinity };
    return [
        pictures[1].animate({ opacity: [0, 0, 1, 1, 0], offset: [0, .2, .35, .7, .75] }, options),
        pictures[2].animate({ opacity: [0, 0, 1, 1, 0], offset: [0, .5, .65, .85, 1] }, options)
    ];
}

function loadFlip(flip) {
    const strip = flip.box.dataset.strip;
    const addresses = strip ? [strip] : [1, 2, 3].map(function (number) {
        return 'https://i.ytimg.com/vi/' + flip.box.dataset.video + '/hq' + number + '.jpg';
    });
    const pictures = addresses.map(function (address) {
        const picture = new Image();
        picture.src = address;
        picture.alt = '';         // the still picture already has the alt text
        return picture;
    });
    // decode() waits until a picture has been downloaded and is ready to show
    Promise.all(pictures.map(function (picture) { return picture.decode(); })).then(function () {
        const frames = document.createElement('div');
        frames.className = 'flip-frames';
        frames.append(...pictures);
        flip.buttons.before(frames);
        flip.animations = strip ? playStrip(pictures[0]) : fadePictures(pictures);
        flip.button.hidden = flip.animations.length === 0;   // nothing to pause
        updateFlip(flip);
    }).catch(function () { /* pictures missing: keep the still picture */ });
}

// Pictures only move while they are on the screen
function updateFlip(flip) {
    flip.button.firstElementChild.textContent = flip.playing ? TEXT.pause : TEXT.play;
    (flip.animations || []).forEach(function (animation) {
        if (flip.playing && flip.visible) {
            animation.play();
        } else {
            animation.pause();
        }
    });
}

function setFlipPlaying(flip, playing) {
    flip.playing = playing;
    if (playing && !flip.loaded) {
        flip.loaded = true;       // download the pictures only once, when they are needed
        loadFlip(flip);
    }
    updateFlip(flip);
}

const flipWatcher = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
        const flip = flipbooks.find(function (item) { return item.box === entry.target; });
        flip.visible = entry.isIntersecting;
        if (flip.visible && flip.playing === undefined) {
            // Start by itself the first time, unless the user has turned off motion
            setFlipPlaying(flip, !reduceMotion);
        } else {
            updateFlip(flip);
        }
    });
});

document.querySelectorAll('.flipbook').forEach(function (box) {
    const flip = { box: box, buttons: box.querySelector('.flip-buttons'), button: box.querySelector('[data-flip="play"]') };
    flipbooks.push(flip);
    flipWatcher.observe(box);
    // Moving content must have a way to stop it (WCAG 2.2.2)
    flip.button.addEventListener('click', function () { setFlipPlaying(flip, !flip.playing); });

    // "Watch video" (Lite Mode only): show the hidden player for this sign and start it
    const videoButton = box.querySelector('[data-flip="video"]');
    if (videoButton) {
        videoButton.addEventListener('click', function () {
            const full = box.previousElementSibling;
            full.classList.add('chosen');
            playYouTube(full.querySelector('.youtube'));
        });
    }
});
