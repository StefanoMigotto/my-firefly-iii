<?php

/*
 * ReceiptOcr.php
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

namespace FireflyIII\Support\Receipts;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Runs Tesseract on this server and returns the words on the photo with their position.
 * The result is only used to find personal data that must be hidden before the photo
 * leaves the server, so nothing here talks to an outside service.
 */
final class ReceiptOcr
{
    /**
     * @return array{available: bool, lines: array<int, array<int, array{t: string, x: int, y: int, w: int, h: int}>>}
     */
    public function read(string $imagePath): array
    {
        $binary    = (string) config('receipts.tesseract.binary');
        $languages = (string) config('receipts.tesseract.languages');

        // fall back to English when the Italian language pack is not installed.
        foreach (array_unique([$languages, 'eng']) as $language) {
            try {
                // "-c tessedit_create_tsv=1" instead of the "tsv" config file, which is missing when tessdata lives elsewhere.
                $result = Process::timeout(60)->run([$binary, $imagePath, 'stdout', '-l', $language, '-c', 'tessedit_create_tsv=1']);
            } catch (Throwable $e) {
                Log::warning(sprintf('Receipt OCR: could not start Tesseract: %s', $e->getMessage()));

                return ['available' => false, 'lines' => []];
            }
            if ($result->successful()) {
                return ['available' => true, 'lines' => $this->parseTsv($result->output())];
            }
            Log::warning(sprintf('Receipt OCR: Tesseract failed with languages "%s": %s', $language, trim($result->errorOutput())));
        }

        return ['available' => false, 'lines' => []];
    }

    /**
     * Tesseract TSV columns: level page_num block_num par_num line_num word_num left top width height conf text
     */
    private function parseTsv(string $tsv): array
    {
        $lines = [];
        foreach (preg_split('/\r?\n/', $tsv) ?: [] as $index => $row) {
            if (0 === $index || '' === trim($row)) {
                continue;
            }
            $cols = explode("\t", $row);
            if (count($cols) < 12 || '5' !== $cols[0]) {
                continue;
            }
            $text = trim($cols[11]);
            if ('' === $text) {
                continue;
            }
            $key           = sprintf('%s-%s-%s-%s', $cols[1], $cols[2], $cols[3], $cols[4]);
            $lines[$key] ??= [];
            $lines[$key][] = [
                't' => $text,
                'x' => (int) $cols[6],
                'y' => (int) $cols[7],
                'w' => (int) $cols[8],
                'h' => (int) $cols[9],
            ];
        }

        return array_values($lines);
    }
}
