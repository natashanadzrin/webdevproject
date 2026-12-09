# IsyaratKu

A website for learning basic Malaysian Sign Language (Bahasa Isyarat Malaysia, BIM). Group project for BIC21203 Web Development, supporting SDG 9 (Target 9.c).

Built with HTML5, CSS, JavaScript, PHP 8 and MySQL/MariaDB, without frameworks.

## Setup with XAMPP

You need XAMPP with PHP 8.

1. Copy the `webdevproject` folder into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open http://localhost/phpmyadmin, click **Import**, choose `database.sql`, and click **Import** (or **Go**). This creates the `isyaratku` database.
4. If needed, edit `includes/config.php`:
   - `DB_USER` and `DB_PASS`, if your MySQL login is not `root` with no password
   - `BASE_URL`, if your folder is not named `webdevproject`
5. Open http://localhost/webdevproject/

> **Importing `database.sql` again erases all IsyaratKu data.** To back up or share your work, export the `isyaratku` database from phpMyAdmin and copy the `uploads` folder.

## Login accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@isyaratku.test` | `Admin@1234` |
| User | `user@isyaratku.test` | `User@1234` |

These are for demonstration only. Change them, and set `DEV_MODE` to `false` in `includes/config.php`, before putting the site online.

## Adding sign descriptions and clips

1. Log in as admin and open **Admin > Signs**. The "Still needed" column shows what is missing.
2. Click **Edit**, write the description, then paste a YouTube link or choose a file (MP4, WebM, GIF, JPG or PNG, up to 5 MB). For files, MP4 or WebM is best, because GIFs cannot be slowed down.
3. For an uploaded video or GIF, also add a still image for Lite Mode.
4. For a new sign, add a question in **Admin > Quiz questions** to use it in quizzes. Signs without media are skipped.

For YouTube signs, quizzes and Lite Mode show small pictures that loop like a GIF. The 56 signs in database.sql have screenshots of the whole sign, saved in `assets/media/frames/` as `<video id>.webp` (source: Bahasa Isyarat Malaysia by MFD). A YouTube sign added later uses three pictures from YouTube instead. In Lite Mode, Watch video loads the full video of one sign. The quiz does not use the YouTube player because it displays the video's title, which is the answer.

## English and Bahasa Melayu

The **EN | BM** buttons in the header switch the whole site. The choice is saved in a cookie for a year.

- Page text is written in English inside `t()`, for example `t('Lessons')`. `includes/lang_ms.php` lists each English text with its Malay translation. Text that is missing from the list is shown in English.
- Category names and descriptions, and sign descriptions, have a Malay column in the database (`name_ms`, `description_ms`). Fill them in on the admin forms. If one is empty, the English text is shown.
- Sign words already contain both languages, such as "Terima kasih (Thank you)", so they are not translated.
- The admin pages are in English only.

To change a translation, edit the right-hand side in `includes/lang_ms.php`. If you change English text in a page, change it on the left-hand side too, or that text stays in English.

## Credits

YouTube sign videos: [Bahasa Isyarat Malaysia by MFD](https://www.youtube.com/@bahasaisyaratmalaysiabymfd5532) (Malaysian Federation of the Deaf). They need an Internet connection.

## Sitemap

```
Home (index.php)
├── Lessons (lessons.php)
│   └── Lesson Detail (lesson.php)
├── Sign Dictionary (dictionary.php)
├── Quiz (quiz.php)
├── Ask / Request a Sign (requests.php)        sending a request needs login
├── About BIM & Deaf Awareness (about.php)
├── Login / Register (login.php)
├── My Progress (progress.php)                 needs login
└── Admin Panel (admin/)                       admin only
    ├── Dashboard (index.php)
    ├── Categories (categories.php)
    ├── Signs (signs.php)
    ├── Quiz questions (questions.php)
    └── Requests (requests.php)
```

## Folder structure

```
webdevproject/
├── *.php               public and user pages (see sitemap), and logout.php
├── admin/              admin pages
├── includes/           shared code, blocked from the browser
│   ├── config.php      settings and database connection
│   ├── auth.php        sessions, login, CSRF, access control
│   ├── functions.php   helpers, such as e() for safe output
│   ├── lang.php        language switch, t() and local()
│   ├── lang_ms.php     Malay translations
│   ├── upload.php      file upload checks
│   ├── header.php, nav.php, toolbar.php, footer.php
│   └── admin_nav.php
├── assets/
│   ├── css/style.css   the only stylesheet
│   ├── js/prefs.js     loads accessibility preferences
│   ├── js/main.js      menu, validation, toolbar, videos, animations
│   └── media/          icons, placeholder image and sign pictures (frames/)
├── uploads/            uploaded media, cannot run PHP
├── database.sql        tables and sample data
├── README.md
└── TESTING.md          test cases
```

## Database

| Table | Stores | Linked to |
|---|---|---|
| `users` | Accounts and roles | |
| `categories` | Lesson categories, in English and Malay | |
| `signs` | Signs, their media, and descriptions in English and Malay | `categories` |
| `quiz_questions` | Questions for each sign | `signs` |
| `quiz_results` | Quiz scores | `users`, `categories` |
| `progress` | Signs learned by each user | `users`, `signs` |
| `sign_requests` | Requests and admin replies | `users` |
| `login_attempts` | Failed logins, for the 5-minute lock | |

## Common problems

| Problem | Solution |
|---|---|
| "Database error" | Start MySQL in XAMPP, import `database.sql`, and check `includes/config.php`. |
| Pages have no styling, or links give "Not Found" | `BASE_URL` in `includes/config.php` must match your folder name. |
| "Too many failed attempts" | Wait 5 minutes, or empty the `login_attempts` table in phpMyAdmin. |
