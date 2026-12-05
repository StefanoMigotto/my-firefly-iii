<?php

/*
 * ReceiptController.php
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

namespace FireflyIII\Api\V1\Controllers\Receipt;

use Carbon\Carbon;
use FireflyIII\Api\V1\Controllers\Controller;
use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Enums\TransactionTypeEnum;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Helpers\Collector\GroupCollectorInterface;
use FireflyIII\Models\Account;
use FireflyIII\Models\Budget;
use FireflyIII\Models\Category;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Budget\BudgetRepositoryInterface;
use FireflyIII\Repositories\Category\CategoryRepositoryInterface;
use FireflyIII\Support\Receipts\ReceiptAiClient;
use FireflyIII\Support\Receipts\ReceiptOcr;
use FireflyIII\Support\Receipts\ReceiptSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Override;
use Throwable;

/**
 * Two steps, both called from the "create transaction" form:
 *  1. ocr():  reads the photo on THIS server, so the browser can find and hide personal data.
 *  2. scan(): sends the (by then redacted) photo to the AI provider and maps the answer
 *             onto the user's own payees, categories and budgets, preferring what the user
 *             did the last time they paid the same payee.
 * Photos are never stored by these endpoints; the browser attaches the redacted copy to the
 * transaction itself, like any other attachment.
 */
final class ReceiptController extends Controller
{
    private const array MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    #[Override]
    protected array $acceptedRoles = [UserRoleEnum::MANAGE_TRANSACTIONS];
    private AccountRepositoryInterface  $accounts;
    private BudgetRepositoryInterface   $budgets;
    private CategoryRepositoryInterface $categories;

    public function __construct()
    {
        parent::__construct();
        $this->middleware(function (Request $request, $next) {
            $this->validateUserGroup($request);
            $this->accounts   = app(AccountRepositoryInterface::class);
            $this->budgets    = app(BudgetRepositoryInterface::class);
            $this->categories = app(CategoryRepositoryInterface::class);
            foreach ([$this->accounts, $this->budgets, $this->categories] as $repository) {
                $repository->setUser($this->user);
                $repository->setUserGroup($this->userGroup);
            }

            return $next($request);
        });
    }

    public function settings(): JsonResponse
    {
        return response()->json(['data' => new ReceiptSettings($this->user)->summary()]);
    }

    public function models(): JsonResponse
    {
        $settings = new ReceiptSettings($this->user);
        [$key]    = $settings->key();
        if ('' === $key) {
            return response()->json(['data' => []]);
        }

        try {
            $models = new ReceiptAiClient($settings->provider(), $key)->models();
        } catch (FireflyException $e) {
            return $this->error($e->getMessage(), 502);
        }
        // hide the models that already answered "no longer available" for this key.
        $retired  = $settings->unavailableModels();
        $models   = array_values(array_filter($models, static fn (array $model): bool => !in_array($model['id'], $retired, true)));

        return response()->json(['data' => $models]);
    }

    public function ocr(Request $request): JsonResponse
    {
        [$image, $mime, $width, $height] = $this->readImage($request);
        if (null === $image) {
            return $this->error('Upload a JPEG, PNG or WebP photo.', 422);
        }

        $path   = (string) tempnam(sys_get_temp_dir(), 'ff3-receipt-');

        try {
            file_put_contents($path, $image);
            $result = app(ReceiptOcr::class)->read($path);
        } finally {
            @unlink($path);
        }

        return response()->json(['data' => [
            'available' => $result['available'],
            'width'     => $width,
            'height'    => $height,
            'lines'     => $result['lines'],
        ]]);
    }

    public function scan(Request $request): JsonResponse
    {
        [$image, $mime] = $this->readImage($request);
        if (null === $image) {
            return $this->error('Upload a JPEG, PNG or WebP photo.', 422);
        }

        /** @var Collection<int, Category> $categories */
        $categories     = $this->categories->getCategories();

        /** @var Collection<int, Budget> $budgets */
        $budgets        = $this->budgets->getActiveBudgets();

        /** @var Collection<int, Account> $payees */
        $payees         = $this->accounts->getAccountsByType([AccountTypeEnum::EXPENSE->value], [], [], true)
            ->sortByDesc('updated_at')
            ->take(400)
        ;

        $settings       = new ReceiptSettings($this->user);
        [$key]          = $settings->key();
        $model          = (string) $request->query('model', $settings->model());
        if ('' === $key) {
            return $this->error('Enter an API key first.', 422);
        }
        if (1 !== preg_match('/^[A-Za-z0-9._:\-]{1,100}$/', $model)) {
            return $this->error('Choose a model first.', 422);
        }
        $settings->setModel($model);

        $context        = [
            'categories'       => $categories->pluck('name')->all(),
            'budgets'          => $budgets->pluck('name')->all(),
            'expense_accounts' => $payees->pluck('name')->all(),
        ];
        $client         = new ReceiptAiClient($settings->provider(), $key);
        $replaced       = null;

        try {
            try {
                $read = $client->extract($image, $mime, $context, $model);
            } catch (FireflyException $e) {
                if (404 !== $e->getCode()) {
                    throw $e;
                }
                // a retired model: remember it, and try once more with the model the provider suggests
                // ("Please update your code to use models/gemini-3.5-flash-lite").
                $settings->markUnavailable($model);
                $suggested = 1 === preg_match('#use models/([A-Za-z0-9._\-]+)#', $e->getMessage(), $match) ? $match[1] : null;
                if (null === $suggested || $suggested === $model || in_array($suggested, $settings->unavailableModels(), true)) {
                    return $this->error(sprintf('The model "%s" is no longer available for your key: choose another one.', $model), 422);
                }
                $read     = $client->extract($image, $mime, $context, $suggested);
                $replaced = ['from' => $model, 'to' => $suggested];
                $settings->setModel($suggested);
            }
        } catch (FireflyException $e) {
            if (404 === $e->getCode()) {
                $settings->markUnavailable($replaced['to'] ?? $model);

                return $this->error('The model is no longer available for your key: choose another one.', 422);
            }

            return $this->error($e->getMessage(), 502);
        }

        if (false === ($read['is_receipt'] ?? true)) {
            return response()->json(['data' => ['is_receipt' => false]]);
        }

        $payee          = $this->findByName($payees, $read['expense_account'] ?? null)
            ?? $this->findByName($payees, $read['merchant_name'] ?? null);
        $category       = $this->findByName($categories, $read['category'] ?? null);
        $budget         = $this->findByName($budgets, $read['budget'] ?? null);
        $payeeName      = $payee?->name ?? $this->cleanText($read['merchant_name'] ?? null);

        $result         = [
            'is_receipt'        => true,
            'description'       => $this->cleanText($read['description'] ?? null) ?? $payeeName,
            'amount'            => $this->cleanAmount($read['total_amount'] ?? null),
            'currency_code'     => $this->cleanCurrency($read['currency'] ?? null),
            'date'              => $this->cleanDate($read['date'] ?? null, $read['time'] ?? null),
            'destination_id'    => null === $payee ? null : (string) $payee->id,
            'destination_name'  => $payeeName,
            'category_name'     => $category?->name,
            'budget_id'         => null === $budget ? null : (string) $budget->id,
            'source_account_id' => null,
            'from_history'      => false,
            'model_replaced'    => $replaced,
        ];

        // the last payment to the same payee knows best: same description, category, budget and account.
        if ($payee instanceof Account) {
            $last = $this->lastWithdrawalTo($payee);
            if (null !== $last) {
                $result['from_history']      = true;
                $result['description']       = $last['description'] ?: $result['description'];
                $result['category_name']     = $last['category_name'] ?? $result['category_name'];
                $result['budget_id']         = null === ($last['budget_id'] ?? null) ? $result['budget_id'] : (string) $last['budget_id'];
                $result['source_account_id'] = (string) $last['source_account_id'];
            }
        }

        return response()->json(['data' => $result]);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }

    /**
     * The browser sends the photo as the raw request body (application/octet-stream).
     *
     * @return array{0: null|string, 1: string, 2: int, 3: int}
     */
    private function readImage(Request $request): array
    {
        $image = $request->getContent();
        if ('' === $image || strlen($image) > (int) config('receipts.max_bytes')) {
            return [null, '', 0, 0];
        }
        $info  = @getimagesizefromstring($image);
        if (false === $info || !in_array($info['mime'], self::MIME_TYPES, true)) {
            return [null, '', 0, 0];
        }

        return [$image, $info['mime'], (int) $info[0], (int) $info[1]];
    }

    /**
     * @template T of Account|Budget|Category
     *
     * @param Collection<int, T> $items
     *
     * @return null|T
     */
    private function findByName(Collection $items, mixed $name): mixed
    {
        if (!is_string($name) || '' === trim($name)) {
            return null;
        }
        $name = mb_strtolower(trim($name));

        return $items->first(static fn ($item): bool => mb_strtolower(trim((string) $item->name)) === $name);
    }

    private function lastWithdrawalTo(Account $payee): ?array
    {
        try {
            /** @var GroupCollectorInterface $collector */
            $collector = app(GroupCollectorInterface::class);
            $collector->setUser($this->user);
            $collector->setUserGroup($this->userGroup);
            $collector->setDestinationAccounts(new Collection([$payee]))
                ->setTypes([TransactionTypeEnum::WITHDRAWAL->value])
                ->withAccountInformation()
                ->withCategoryInformation()
                ->withBudgetInformation()
                ->setLimit(1)
                ->setPage(1)
            ;
            $journals  = $collector->getExtractedJournals();
        } catch (Throwable) {
            return null;
        }
        $first     = reset($journals);

        return false === $first ? null : $first;
    }

    private function cleanText(mixed $text): ?string
    {
        if (!is_string($text)) {
            return null;
        }
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return '' === $text ? null : mb_substr($text, 0, 255);
    }

    private function cleanAmount(mixed $amount): ?string
    {
        if (!is_string($amount) && !is_numeric($amount)) {
            return null;
        }
        $amount = str_replace([' ', '€'], '', (string) $amount);
        // "1.234,56" or "1234,56" -> "1234.56"
        if (str_contains($amount, ',')) {
            $amount = str_replace(['.', ','], ['', '.'], $amount);
        }
        if (1 !== preg_match('/^\d{1,9}(\.\d{1,2})?$/', $amount) || 0 === bccomp($amount, '0', 2)) {
            return null;
        }

        return $amount;
    }

    private function cleanCurrency(mixed $currency): ?string
    {
        return is_string($currency) && 1 === preg_match('/^[A-Z]{3}$/', strtoupper(trim($currency))) ? strtoupper(trim($currency)) : null;
    }

    /**
     * Returns "Y-m-d H:i" like the form uses, or null when the date is missing or not believable.
     */
    private function cleanDate(mixed $date, mixed $time): ?string
    {
        if (!is_string($date) || 1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $date);
        } catch (Throwable) {
            return null;
        }
        if (false === $parsed || $parsed->isAfter(today()->addDay()) || $parsed->isBefore(today()->subYears(2))) {
            return null;
        }
        $hours  = is_string($time) && 1 === preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) ? $time : null;
        if (null === $hours) {
            $hours = $parsed->isToday() ? now()->format('H:i') : '12:00';
        }

        return sprintf('%s %s', $parsed->format('Y-m-d'), $hours);
    }
}
