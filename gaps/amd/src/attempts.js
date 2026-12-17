// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Opens and closes the attempt break-out under a student's row in the Knowledge gaps table.
 *
 * The attempts are loaded when the number of submitted attempts is clicked (the quiz_gaps "attempts" fragment),
 * so the page stays light however many students and attempts there are.
 *
 * @module     quiz_gaps/attempts
 * @copyright  2026 Revize 365
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Fragment from 'core/fragment';
import Notification from 'core/notification';

const TOGGLE = '.gaps-attempts-toggle';

/**
 * Remove the break-out rows that belong to a student row.
 *
 * @param {HTMLTableRowElement} row The student's row.
 */
const closeRow = (row) => {
    row.querySelectorAll(TOGGLE).forEach((button) => button.setAttribute('aria-expanded', 'false'));
    // The break-out is the row after the hidden spacer row.
    for (let i = 0; i < 2; i++) {
        const next = row.nextElementSibling;
        if (next && (next.classList.contains('gaps-spacer') || next.classList.contains('gaps-breakout'))) {
            next.remove();
        }
    }
};

/**
 * Add the break-out rows under a student row and fill them.
 *
 * @param {HTMLButtonElement} button The clicked button.
 * @param {HTMLTableRowElement} row The student's row.
 * @param {Object} config Settings from PHP: contextid, loading, error.
 */
const openRow = (button, row, config) => {
    button.setAttribute('aria-expanded', 'true');

    // A hidden spacer row keeps the odd/even row shading of the rows below unchanged.
    const spacer = document.createElement('tr');
    spacer.className = 'gaps-spacer d-none';
    spacer.setAttribute('aria-hidden', 'true');

    const breakout = document.createElement('tr');
    breakout.className = 'gaps-breakout';
    const cell = document.createElement('td');
    cell.colSpan = row.cells.length;
    const body = document.createElement('div');
    body.className = 'gaps-breakout-body';
    body.setAttribute('aria-live', 'polite');
    body.textContent = config.loading;
    cell.appendChild(body);
    breakout.appendChild(cell);
    row.after(spacer, breakout);

    Fragment.loadFragment('quiz_gaps', 'attempts', config.contextid, {userid: button.dataset.userid}).then((html) => {
        body.innerHTML = html;
        return html;
    }, (error) => {
        body.textContent = config.error;
        Notification.exception(error);
    });
};

/**
 * Set up the click handling for the whole table.
 *
 * @param {Object} config Settings from PHP: contextid, loading, error.
 */
export const init = (config) => {
    document.addEventListener('click', (event) => {
        const button = event.target.closest(TOGGLE);
        if (!button) {
            return;
        }
        event.preventDefault();
        const row = button.closest('tr');
        if (button.getAttribute('aria-expanded') === 'true') {
            closeRow(row);
        } else {
            openRow(button, row, config);
        }
    });
};
