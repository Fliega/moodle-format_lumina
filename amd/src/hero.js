// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Video in the banner. It moves only if the person has not asked for calm pages, and it can always be stopped.
 *
 * @module     format_lumina/hero
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {string} Where the choice of the person is kept. */
const KEY = 'format_lumina/paused';

/**
 * Reads the choice. Some browsers refuse the storage.
 *
 * @returns {boolean}
 */
const isPaused = () => {
    try {
        return window.localStorage.getItem(KEY) === '1';
    } catch (error) {
        return false;
    }
};

/**
 * Keeps the choice.
 *
 * @param {boolean} paused
 */
const remember = (paused) => {
    try {
        window.localStorage.setItem(KEY, paused ? '1' : '0');
    } catch (error) {
        // Without the storage the choice lasts until the page is left.
    }
};

/**
 * Starts a banner.
 *
 * @param {string} id Id of the element
 */
export const init = (id) => {
    const root = document.getElementById(id);
    const video = root?.querySelector('video');
    const button = root?.querySelector('[data-flumina="play"]');
    if (!video || !button) {
        return;
    }
    const show = () => {
        button.querySelector('i').className = `fa ${video.paused ? 'fa-play' : 'fa-pause'}`;
        button.setAttribute('aria-label', video.paused ? button.dataset.play : button.dataset.pause);
    };
    const start = () => video.play().catch(() => null).then(show);
    video.addEventListener('play', show);
    video.addEventListener('pause', show);
    video.addEventListener('error', () => {
        button.hidden = true;
    }, true);
    button.addEventListener('click', () => {
        remember(!video.paused);
        if (video.paused) {
            start();
        } else {
            video.pause();
        }
    });
    button.hidden = false;
    show();
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData;
    if (!calm && !isPaused()) {
        start();
    }
};
