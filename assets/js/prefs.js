/*
 * prefs.js - accessibility preferences (text size, high contrast, Lite Mode).
 * Loaded in <head> before the page is drawn, so that the page does not flash
 * and Lite Mode can stop GIFs before they are downloaded.
 *
 * Each preference becomes an attribute on <html>, for example
 * <html data-text="2" data-contrast="high" data-lite="on">, which style.css uses.
 */
const PREFS = {                       // allowed values; the first one is the default
    text: ['1', '2', '3'],            // A, A+, A++
    contrast: ['normal', 'high'],
    lite: ['off', 'on']
};
const root = document.documentElement;

// localStorage can be blocked (e.g. private browsing), so we use try/catch.
// The toolbar then still works, but choices are not remembered.
function loadPref(name) {
    try {
        const value = localStorage.getItem('isyaratku-' + name);
        return PREFS[name].includes(value) ? value : PREFS[name][0];
    } catch (error) {
        return PREFS[name][0];
    }
}

function setPref(name, value) {
    root.dataset[name] = value;
    try {
        localStorage.setItem('isyaratku-' + name, value);
    } catch (error) { /* not saved */ }
}

root.classList.add('js');             // CSS shows the toolbar only if JavaScript works
Object.keys(PREFS).forEach(function (name) {
    root.dataset[name] = loadPref(name);
});
