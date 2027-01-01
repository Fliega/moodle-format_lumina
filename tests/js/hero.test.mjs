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
 * The video of the banner: when it starts, and that one button always stops it.
 *
 * @module     format_lumina/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {load, modules, page, settle, template} from './kit/moodle.mjs';

const HERO = {id: 'flumina1', video: 'https://moodle.test/loop.mp4', type: 'video/mp4', picture: '', title: 'Light & <b>shadow</b>',
    shortname: 'LIGHT', tagline: 'Significant if p<0.05', modules: 2};

/** A banner. The video plays as a browser would, or refuses. */
const open = async({context = {}, refuses = false, calm = false, before = null} = {}) => {
    page(template('format_lumina/local/hero', {...HERO, ...context}));
    const video = document.querySelector('video');
    const button = document.querySelector('[data-flumina="play"]');
    window.matchMedia = () => ({matches: calm});
    if (video) {
        video.paused = true;
        video.play = async() => {
            if (refuses) {
                throw new DOMException('play() failed', 'NotAllowedError');
            }
            video.paused = false;
            video.dispatchEvent(new window.Event('play'));
        };
        video.pause = () => {
            video.paused = true;
            video.dispatchEvent(new window.Event('pause'));
        };
    }
    before?.();
    (await load('hero')).init('flumina1');
    await settle();
    return {video, button, press: async() => {
        button.click();
        await settle();
    }};
};

test('the video starts by itself, and the button says what it will do', async() => {
    const {video, button, press} = await open();
    assert.deepEqual([video.paused, button.hidden, button.getAttribute('aria-label')], [false, false, button.dataset.pause]);
    await press();
    assert.deepEqual([video.paused, button.getAttribute('aria-label')], [true, button.dataset.play]);
    assert.ok(button.querySelector('i').className.includes('fa-play'));
    await press();
    assert.deepEqual([video.paused, button.getAttribute('aria-label')], [false, button.dataset.pause]);
});

test('a stopped video stays stopped on the next page, until somebody starts it', async() => {
    const kept = new Map();
    const storage = () => Object.defineProperty(window, 'localStorage', {configurable: true, value: {
        getItem: (name) => kept.get(name) ?? null, setItem: (name, value) => kept.set(name, String(value))}});
    await (await open({before: storage})).press();
    const second = await open({before: storage});
    assert.equal(second.video.paused, true);
    await second.press();
    assert.equal((await open({before: storage})).video.paused, false);
});

test('with less motion the video waits for the button', async() => {
    const {video, button, press} = await open({calm: true});
    assert.deepEqual([video.paused, button.hidden], [true, false]);
    await press();
    assert.equal(video.paused, false);
});

test('a browser that refuses to play shows the button for playing', async() => {
    const {button, press} = await open({refuses: true});
    await press();
    assert.deepEqual([button.hidden, button.getAttribute('aria-label')], [false, button.dataset.play]);
});

test('without storage the button works', async() => {
    const closed = () => Object.defineProperty(window, 'localStorage', {configurable: true, get: () => {
        throw new DOMException('The operation is insecure.', 'SecurityError');
    }});
    const {video, press} = await open({before: closed});
    await press();
    assert.equal(video.paused, true);
});

test('a video that cannot be loaded leaves no button behind', async() => {
    const {video, button} = await open();
    video.querySelector('source').dispatchEvent(new window.Event('error'));
    assert.equal(button.hidden, true);
});

test('a banner without a video needs no script, and texts stay texts', async() => {
    const {video, button} = await open({context: {video: ''}});
    assert.deepEqual([video, button], [null, null]);
    assert.equal(document.querySelector('.flumina-hero-title').textContent, HERO.title);
    assert.equal(document.querySelector('.flumina-hero-tagline').textContent, HERO.tagline);
});

test('every script loads', async() => {
    page();
    for (const name of modules()) {
        assert.equal(typeof (await load(name)).init, 'function');
    }
});
