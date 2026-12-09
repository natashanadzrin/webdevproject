# IsyaratKu Test Cases

Fill in the **Result** column (Pass or Fail) as you test, and take screenshots for the report.

**Before you start**

- Set up the site and find the login accounts in `README.md`.
- "User" means `user@isyaratku.test`. "Admin" means `admin@isyaratku.test`.
- Some tests use the browser's developer tools: press **F12**, then use the **Elements** tab to edit the page.

## 1. Functional tests

| ID | Test | Steps | Expected result | Result |
|---|---|---|---|---|
| F1 | Register | On Register, enter a name, a new email and `Passw0rd1` twice. Submit. | Account is created and you are logged in. | |
| F2 | Register with invalid data | Submit the form empty, then with password `short`. | An error appears beside each wrong field. No account is created. | |
| F3 | Duplicate email | Register with `user@isyaratku.test`. | "This email is already registered." | |
| F4 | Login and logout | Log in as User, then click Logout. | Login opens the site. Logout shows "You have been logged out." | |
| F5 | Browse lessons | Open Lessons, then Alphabet. | All signs in the category appear with media and descriptions. | |
| F6 | Video controls | Open Lessons > Greetings. Click Play video, then Slow motion, then Replay. As Admin, upload an MP4 to a test sign and repeat. | Both videos play on the page, at half speed, and restart from the beginning. | |
| F7 | Mark as learned | As User, click "Mark as learned" on a sign. Open My Progress. Then go back and click Undo. | The sign is added to My Progress, and removed after Undo. | |
| F8 | Search dictionary | Search `thank`, then `zzz`. | First finds "Terima kasih (Thank you)". Second finds 0 signs. | |
| F9 | Filter dictionary | Leave the word empty and choose Food. | Only Food signs appear. | |
| F10 | Quiz as User | Take a quiz and submit. Open My Progress. | Score and correct answers are shown. The score is in the quiz history. | |
| F11 | Quiz as guest | Log out and take a quiz. | Score is shown, with a message that you must log in to save scores. | |
| F12 | Create request | As User, send a request in Ask / Request. | It appears in My requests with status New. | |
| F13 | Edit request | Click Edit, change the message, save. | The new message appears. | |
| F14 | Delete request | Click Delete, choose Cancel. Click Delete again, choose OK. | Cancel keeps it. OK deletes it. | |
| F15 | Reply to request | As Admin, open Admin > Requests. Write a reply and choose Resolved. Log out and open Ask / Request. | The question and reply appear in Answered questions, without the user's name. | |
| F16 | Category CRUD | As Admin, add a category, edit it, then delete it. | Each change appears in the list. | |
| F17 | Delete a used category | As Admin, delete Alphabet. | Refused: "This category still has signs." | |
| F18 | Sign CRUD | As Admin, add a sign with a JPG, replace the JPG, then delete the sign. | Each change appears in the list and in the lesson. | |
| F19 | Question CRUD | As Admin, add a question, untick "Use in quizzes", then delete it. | Each change appears in the list. An unticked question is not used. | |
| F20 | Dashboard | As Admin, open the Dashboard. | Counts, average scores and most-learned signs are shown. | |

## 2. Security tests

| ID | Test | Steps | Expected result | Result |
|---|---|---|---|---|
| S1 | SQL injection in login | Log in with email `user@isyaratku.test` and password `' OR '1'='1`. | "Incorrect email or password." | |
| S2 | SQL injection in search | Search the dictionary for `' OR 1=1 -- `. | 0 signs found, with no database error. | |
| S3 | XSS in sign request | As User, send a request with the message `<script>alert(1)</script>`. View it as User and as Admin. | The text is displayed. No pop-up appears. | |
| S4 | Admin page while logged out | Log out and open `/webdevproject/admin/index.php`. Repeat for the other admin pages. | You are sent to Login. | |
| S5 | Admin page as a normal user | As User, open `/webdevproject/admin/index.php`. | "Access denied" (403). | |
| S6 | Edit another user's request (IDOR) | As User, click Edit on a request and copy the URL. Log in with the account from F1 and open that URL. | "Request not found" (404). | |
| S7 | Delete another user's request (IDOR) | Using the account from F1, create a request. In Elements, find the hidden `id` field beside its Delete button, change it to the number from S6, and click Delete. | "Request not found" (404). The other user's request still exists. | |
| S8 | CSRF: form without a token | As User, open Ask / Request. In Elements, delete the hidden `csrf_token` field from the form. Fill in the form and submit. | "Request blocked" (403). Nothing is saved. | |
| S9 | Delete using a link | As User, open `/webdevproject/requests.php?action=delete&id=1`. | Nothing is deleted. | |
| S10 | Upload a PHP file | Create `shell.php` containing `<?php echo "test"; ?>`. As Admin, try to upload it to a sign (choose "All files"). | Rejected: "Allowed file types: ..." | |
| S11 | Upload a disguised PHP file | Rename the file to `shell.jpg` and upload it. | Rejected: "The content of this file does not match its type." | |
| S12 | Upload a large file | Upload a file bigger than 5 MB. | Rejected: "The file must be 5 MB or smaller." | |
| S13 | PHP in the uploads folder | Copy `shell.php` into `uploads`, open `/webdevproject/uploads/shell.php`, then delete the file. | Forbidden (403). "test" is not shown. | |
| S14 | Login lock | Enter a wrong password 5 times, then the correct one. Wait 5 minutes and try again. | The 6th try is refused: "Too many failed attempts." Login works after 5 minutes. | |
| S15 | Password storage | In phpMyAdmin, open the `users` table. | Passwords are hashes starting with `$2y$`. | |
| S16 | Session ID changes at login | In F12 > Application > Cookies, note `ISYARATKU_SESSION` before and after login. | The value changes. HttpOnly is ticked and SameSite is Lax. | |
| S17 | Back button after logout | Log out, press Back, then refresh. | You are still logged out. | |
| S18 | Protected files | Open `/webdevproject/includes/config.php` and `/webdevproject/database.sql`. | Forbidden (403). | |
| S19 | Server-side validation | On Register, press F12, then Ctrl+Shift+P, and choose "Disable JavaScript". Reload. In Elements, delete `pattern` from the password field. Fill in the form with the password `short` and submit. Turn JavaScript back on afterwards. | PHP still rejects the password. | |

## 3. Accessibility, Lite Mode and responsive tests

| ID | Test | Steps | Expected result | Result |
|---|---|---|---|---|
| A1 | Keyboard-only navigation | Without a mouse, log in, open a lesson, and take a quiz. Use Tab, Shift+Tab, Enter, Space and the arrow keys. | Everything can be reached and used. A focus outline is always visible. | |
| A2 | Skip link | Load a page, press Tab once, then Enter. | "Skip to main content" appears and jumps past the menu. | |
| A3 | Mobile menu by keyboard | At 360px wide, Tab to Menu, press Enter, then Escape. | The menu opens, then closes with focus on the button. | |
| A4 | Text size | Click A+, then A++, then A. | All text changes size and nothing is cut off. | |
| A5 | High contrast | Click High contrast and visit several pages. | Colours become yellow and white on black, and all text is readable. | |
| A6 | Lite Mode | Open Lessons > Greetings and click Play video. Turn on Lite Mode, then reload with F12 > Network open. | Small moving pictures and text replace the videos. Pause stops the movement. No video or YouTube player is downloaded until Watch video is pressed. | |
| A7 | Preferences are saved | Turn on A++, High contrast and Lite Mode. Close and reopen the browser. | All three are still on. | |
| A8 | Form errors | Submit an empty Register form. | Errors appear as text, and focus moves to the first wrong field. | |
| A9 | Screen reader (optional) | Press Ctrl+Win+Enter to start Narrator. Tab through Register and submit it empty. | Labels and error messages are read aloud. | |
| A10 | Automatic check | Run F12 > Lighthouse > Accessibility on several pages. | No serious problems are reported. | |
| A11 | Responsive layout | Press Ctrl+Shift+M in F12 and view pages at 360, 768 and 1280px. | Pages do not scroll sideways. Wide tables scroll inside their own box. | |
| A12 | Slow connection | In F12 > Network, choose 3G or "Slow 3G" and reload Home. | The page is readable within a few seconds. | |
| A13 | Reduced motion | In Windows Settings, search for "animation effects" and turn them off. Reload the site. Turn them back on afterwards. | Pages appear without animations, and everything still works. | |
| A14 | English and Bahasa Melayu | Click **BM** in the header and visit every page, then submit an empty Register form. Click **EN**. Close and reopen the browser. | Menus, headings, buttons, messages and sign descriptions are in Malay, and switching keeps you on the same page. Form errors are in Malay. After **EN** the site is in English, and the choice is remembered. | |
