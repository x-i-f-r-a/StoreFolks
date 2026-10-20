<?php

namespace App\Apps\ProductQa;

use App\Apps\ProductQa\Http\QuestionAdminController;
use App\Apps\ProductQa\Http\QuestionStorefrontController;
use App\Apps\ProductQa\Models\ProductQuestion;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Support\Facades\Route;

/**
 * Product questions: shoppers ask on the product page, the merchant answers, and only answered questions show.
 * Plugs in through the platform's seams only (a block, a slot, routes).
 */
class ProductQaApp implements AppEntry
{
    /** Answered questions shown on a product page at once. */
    private const SHOWN = 10;

    public function register(AppContext $app): void
    {
        $app->sectionData('product_qa', function (array $props, array $context) {
            $product = $context['product'] ?? null;

            if (! $product || empty($product['id'])) {
                return ['qa' => ['productSlug' => null, 'items' => [], 'total' => 0]];
            }

            $answered = ProductQuestion::query()->where('product_id', $product['id'])->where('status', 'answered');

            return ['qa' => [
                'productSlug' => $product['slug'] ?? null,
                'total' => (clone $answered)->count(),
                'items' => (clone $answered)->latest('answered_at')->limit(self::SHOWN)->get()->map(fn (ProductQuestion $q) => [
                    'id' => $q->id, 'question' => $q->question, 'answer' => $q->answer, 'name' => $q->name, 'date' => $q->answered_at?->toIso8601String(),
                ])->all(),
            ]];
        });

        // Appears on product pages by itself, until the merchant places it where they like.
        $app->slot('product.end', ['type' => 'product_qa', 'variant' => 'list', 'props' => ['heading' => 'Questions and answers']]);

        $app->admin(function () {
            Route::get('questions', [QuestionAdminController::class, 'index'])->name('questions.index');
            Route::patch('questions/{question}/answer', [QuestionAdminController::class, 'answer'])->name('questions.answer');
            Route::patch('questions/{question}/hide', [QuestionAdminController::class, 'hide'])->name('questions.hide');
            Route::delete('questions/{question}', [QuestionAdminController::class, 'destroy'])->name('questions.destroy');
        });

        $app->storefront(function () {
            Route::post('products/{slug}/questions', [QuestionStorefrontController::class, 'ask'])->where('slug', '[a-z0-9-]+')->middleware('throttle:5,1')->name('questions.ask');
        });
    }
}
