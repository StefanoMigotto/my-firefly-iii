<?php

/*
 * receipts.php
 * Configuration for scanning receipts into the "create transaction" form.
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

declare(strict_types=1);

return [
    // shows the "scan receipt" panel. Provider, API key and model are chosen by each user in the
    // panel itself; the values below are only a server-wide fallback for users who set nothing.
    'enabled'   => (bool) env('RECEIPT_SCAN_ENABLED', true),
    'provider'  => strtolower((string) env('RECEIPT_SCAN_PROVIDER', 'gemini')),
    'timeout'   => (int) env('RECEIPT_SCAN_TIMEOUT', 45),

    // maximum size of an uploaded photo, in bytes.
    'max_bytes' => 10 * 1024 * 1024,

    'providers' => [
        'gemini' => [
            'name'      => 'Google Gemini',
            'key'       => (string) env('RECEIPT_SCAN_GEMINI_KEY', ''),
            'model'     => (string) env('RECEIPT_SCAN_GEMINI_MODEL', ''),
            'key_url'   => 'https://aistudio.google.com/apikey',
            'price_url' => 'https://ai.google.dev/gemini-api/docs/pricing',
        ],
        'openai' => [
            'name'      => 'OpenAI',
            'key'       => (string) env('RECEIPT_SCAN_OPENAI_KEY', ''),
            'model'     => (string) env('RECEIPT_SCAN_OPENAI_MODEL', ''),
            'key_url'   => 'https://platform.openai.com/api-keys',
            'price_url' => 'https://openai.com/api/pricing/',
        ],
    ],

    // Which models cost money. Prices change often: the providers do not publish this through
    // their API, so it is matched on the model name. "paid" is checked before "free"; a model
    // that matches neither is shown as "cost unknown". Checked against the pricing pages in December 2026.
    'pricing'   => [
        'gemini' => [
            'paid' => ['pro', 'carbon', 'argon', 'neon', 'ultra', 'image', 'imagen', 'veo', 'omni', 'computer-use'],
            'free' => ['flash', 'lite', 'gemma', 'hydrogen'],
        ],
        // OpenAI has no free tier for the API.
        'openai' => [
            'paid' => [''],
            'free' => [],
        ],
    ],

    // local OCR, used ONLY to find personal data on the photo before it is sent to the AI provider.
    // install with: apt install tesseract-ocr tesseract-ocr-ita
    'tesseract' => [
        'binary'    => (string) env('RECEIPT_SCAN_TESSERACT', 'tesseract'),
        'languages' => (string) env('RECEIPT_SCAN_TESSERACT_LANGUAGES', 'ita+eng'),
    ],
];
