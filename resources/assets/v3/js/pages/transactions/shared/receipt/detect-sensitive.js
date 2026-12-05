/*
 * detect-sensitive.js
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * Finds personal data in the OCR result of a receipt, so it can be hidden before
 * the photo is sent to an AI provider. Works on the words Tesseract found, grouped per line:
 *   lines = [[{t: "C.F.", x, y, w, h}, ...], ...]
 * Returns findings: [{type, text, words: [[lineIndex, wordIndex], ...]}]
 *
 * It errs on the side of hiding too much: a hidden word costs nothing, the AI only
 * needs the shop name, the date and the total.
 */

// OCR often reads 0 as O and 1 as I inside codes, so the digit positions of a tax code accept those too.
const D = "[0-9LMNPQRSTUVOI]";
const TAX_CODE = new RegExp(`[A-Z]{6}${D}{2}[A-EHLMPRST]${D}{2}[A-Z]${D}{3}[A-Z]`, "g");
const IBAN = /[A-Z]{2}\d{2}[A-Z0-9]{11,30}/g;
const MASKED_CARD = /[*X#•]{4,}\d{3,4}/g;
const DIGIT_RUN = /\d{13,19}/g;
const EMAIL = /[A-Z0-9._%+-]+@[A-Z0-9-]+(\.[A-Z0-9-]+)*\.[A-Z]{2,}/gi;

const CARD_WORDS = /\b(CARTA|CARD|PAN|VISA|MASTERCARD|MAESTRO|BANCOMAT|AMEX|AMERICAN|V\s?PAY|CIRRUS|DINERS)\b/;
const NAME_LABEL = /^(CLIENTE|INTESTATARIO|TITOLARE|NOMINATIVO|CARDHOLDER|SIG\.?(RA)?|NOME|COGNOME|SPETT\.?(LE)?)[:.]?$/;
const LOYALTY_WORDS = /FIDATY|FEDELT|TESSERA|SOCIO|PUNTI\s?CARD|CARTA\s?INSIEME|CARTA\s?N|CARD\s?N|N\.?\s?CARTA|CLIENTE\s?N/;

export function luhnValid(digits) {
    let sum = 0;
    let double = false;
    for (let i = digits.length - 1; i >= 0; i--) {
        let n = parseInt(digits[i], 10);
        if (double) {
            n *= 2;
            if (n > 9) {
                n -= 9;
            }
        }
        sum += n;
        double = !double;
    }
    return sum % 10 === 0;
}

export function ibanValid(iban) {
    const moved = iban.slice(4) + iban.slice(0, 4);
    let remainder = 0;
    for (const char of moved) {
        const value = /[A-Z]/.test(char) ? String(char.charCodeAt(0) - 55) : char;
        for (const digit of value) {
            remainder = (remainder * 10 + parseInt(digit, 10)) % 97;
        }
    }
    return remainder === 1;
}

/**
 * Glue the words of a line together without spaces (OCR splits codes at random places)
 * and remember which word every character came from.
 */
function compactLine(words) {
    let text = "";
    const owner = [];
    words.forEach((word, index) => {
        const clean = String(word.t).toUpperCase().replace(/\s+/g, "");
        text += clean;
        for (let i = 0; i < clean.length; i++) {
            owner.push(index);
        }
    });
    return { text, owner };
}

function wordsInRange(owner, start, end) {
    const result = new Set();
    for (let i = start; i < end; i++) {
        result.add(owner[i]);
    }
    return [...result];
}

export function maskText(text) {
    const clean = String(text).replace(/\s+/g, "");
    if (clean.length <= 4) {
        return "••••";
    }
    return clean.slice(0, 2) + "•".repeat(Math.min(clean.length - 4, 12)) + clean.slice(-2);
}

export function detectSensitive(lines) {
    const findings = [];
    const taken = new Set(); // "line:word", so one word is reported once

    const add = function (type, lineIndex, wordIndexes, text) {
        const fresh = wordIndexes.filter((w) => !taken.has(lineIndex + ":" + w));
        if (0 === fresh.length) {
            return;
        }
        fresh.forEach((w) => taken.add(lineIndex + ":" + w));
        findings.push({ type: type, text: maskText(text), words: fresh.map((w) => [lineIndex, w]) });
    };

    lines.forEach((words, lineIndex) => {
        if (!Array.isArray(words) || 0 === words.length) {
            return;
        }
        const { text, owner } = compactLine(words);
        const spaced = words.map((word) => String(word.t).toUpperCase()).join(" ");
        const hasCardWord = CARD_WORDS.test(spaced);
        const isLoyalty = LOYALTY_WORDS.test(spaced);

        // OCR often turns the asterisks of "************4821" into letters ("ERRAEARTA**4821"):
        // a word with two or more asterisks before digits, or letters glued to four final digits
        // on a card line, is a masked card number.
        words.forEach((word, wordIndex) => {
            const value = String(word.t).toUpperCase();
            if (/\*{2,}.*\d{2,}/.test(value) || (hasCardWord && /^[A-Z*•#.]{4,}\d{4}$/.test(value))) {
                add("card", lineIndex, [wordIndex], value);
            }
        });

        for (const match of text.matchAll(TAX_CODE)) {
            add("tax_code", lineIndex, wordsInRange(owner, match.index, match.index + match[0].length), match[0]);
        }
        for (const match of text.matchAll(IBAN)) {
            const iban = match[0].slice(0, 34);
            if (iban.startsWith("IT") || iban.startsWith("SM") || ibanValid(iban)) {
                add("iban", lineIndex, wordsInRange(owner, match.index, match.index + match[0].length), iban);
            }
        }
        for (const match of text.matchAll(MASKED_CARD)) {
            add("card", lineIndex, wordsInRange(owner, match.index, match.index + match[0].length), match[0]);
        }
        for (const match of text.matchAll(DIGIT_RUN)) {
            const digits = match[0];
            // long digit runs are also barcodes and document numbers: only a valid card number, or one next to a card word.
            if ((digits.length >= 15 && luhnValid(digits)) || hasCardWord) {
                add(isLoyalty ? "loyalty" : "card", lineIndex, wordsInRange(owner, match.index, match.index + digits.length), digits);
            }
        }

        // e-mail addresses are matched per word: they never contain spaces.
        words.forEach((word, wordIndex) => {
            if (String(word.t).match(EMAIL)) {
                add("email", lineIndex, [wordIndex], word.t);
            }
        });

        // "Cliente: Mario Rossi": hide everything after the label.
        words.forEach((word, wordIndex) => {
            if (NAME_LABEL.test(String(word.t).toUpperCase()) && wordIndex < words.length - 1) {
                const rest = words.map((w, i) => i).filter((i) => i > wordIndex);
                add("name", lineIndex, rest, rest.map((i) => words[i].t).join(" "));
            }
        });

        // loyalty cards: hide every word with five or more digits on that line.
        if (LOYALTY_WORDS.test(spaced) || (hasCardWord && /\d{5,}/.test(text))) {
            const numbers = words.map((w, i) => i).filter((i) => (String(words[i].t).match(/\d/g) || []).length >= 5);
            if (numbers.length > 0) {
                add(
                    isLoyalty ? "loyalty" : "card",
                    lineIndex,
                    numbers,
                    numbers.map((i) => words[i].t).join(""),
                );
            }
        }
    });

    return findings;
}
