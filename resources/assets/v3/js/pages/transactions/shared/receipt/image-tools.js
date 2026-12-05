/*
 * image-tools.js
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

// The photo is drawn on canvases only (no <img src="blob:">), which the CSP of Firefly III allows.

const PADDING = 4;

/**
 * Turns the photo into an upright canvas of at most maxSide pixels. Phone photos are large and
 * often rotated through EXIF; after this step OCR, preview and redaction share one pixel grid.
 */
export async function loadPhoto(file, maxSide = 1600) {
    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: "from-image" });
    } catch {
        bitmap = await createImageBitmap(file);
    }
    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    const context = canvas.getContext("2d");
    context.fillStyle = "#fff";
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    if (typeof bitmap.close === "function") {
        bitmap.close();
    }
    return canvas;
}

export function canvasToJpeg(canvas, quality = 0.85) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error("Could not encode the photo."))), "image/jpeg", quality);
    });
}

function boxOf(word) {
    return { x: word.x - PADDING, y: word.y - PADDING, w: word.w + PADDING * 2, h: word.h + PADDING * 2 };
}

/**
 * A copy of the photo with the given words painted over in solid black.
 */
export function redactedCopy(source, words) {
    const canvas = document.createElement("canvas");
    canvas.width = source.width;
    canvas.height = source.height;
    const context = canvas.getContext("2d");
    context.drawImage(source, 0, 0);
    context.fillStyle = "#000";
    words.forEach((word) => {
        const box = boxOf(word);
        context.fillRect(box.x, box.y, box.w, box.h);
    });
    return canvas;
}

/**
 * Draws the preview: words that will be hidden are black with a red border, the other
 * words get a faint outline so the user sees where to tap to hide them too.
 */
export function drawPreview(target, source, words, hidden) {
    target.width = source.width;
    target.height = source.height;
    const context = target.getContext("2d");
    context.drawImage(source, 0, 0);
    const line = Math.max(2, Math.round(source.width / 400));
    words.forEach((word, index) => {
        const box = boxOf(word);
        if (hidden.has(index)) {
            context.fillStyle = "rgba(0, 0, 0, 0.88)";
            context.fillRect(box.x, box.y, box.w, box.h);
            context.strokeStyle = "#dc2626";
            context.lineWidth = line;
            context.strokeRect(box.x, box.y, box.w, box.h);
            return;
        }
        context.strokeStyle = "rgba(59, 130, 246, 0.35)";
        context.lineWidth = 1;
        context.strokeRect(box.x, box.y, box.w, box.h);
    });
}

/**
 * Index of the word under a click/tap on the (CSS-scaled) preview canvas, or -1.
 */
export function wordAt(target, event, words) {
    const rect = target.getBoundingClientRect();
    const x = ((event.clientX - rect.left) / rect.width) * target.width;
    const y = ((event.clientY - rect.top) / rect.height) * target.height;
    return words.findIndex((word) => {
        const box = boxOf(word);
        return x >= box.x && x <= box.x + box.w && y >= box.y && y <= box.y + box.h;
    });
}
