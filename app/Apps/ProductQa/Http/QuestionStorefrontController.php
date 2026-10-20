<?php

namespace App\Apps\ProductQa\Http;

use App\Apps\ProductQa\Models\ProductQuestion;
use App\Mail\Store\StoreMessage;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class QuestionStorefrontController
{
    public function ask(Request $request, string $slug): RedirectResponse
    {
        $product = Product::query()->where('slug', $slug)->where('status', 'active')->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'question' => ['required', 'string', 'min:8', 'max:500'],
        ], ['question.min' => 'Ask your question in a few words.', 'name.required' => 'Tell us your name.']);

        $thanks = 'Thank you! We will answer your question here soon.';

        // A bot that fills the hidden field gets the same thank-you and nothing is saved.
        if (filled($request->input('website'))) {
            return back()->with('success', $thanks);
        }

        // The same question twice in a row from one shopper is a double click, not two questions.
        $question = ProductQuestion::query()->firstOrCreate(
            ['product_id' => $product->id, 'name' => $data['name'], 'question' => trim($data['question'])],
            ['email' => isset($data['email']) ? strtolower($data['email']) : null],
        );

        if ($question->wasRecentlyCreated) {
            $this->tellMerchant($request->attributes->get('storefront.store'), $question, $product);
        }

        return back()->with('success', $thanks);
    }

    /** One short email to the store, so a question never waits unseen. A mail problem must never lose the question. */
    private function tellMerchant(Store $store, ProductQuestion $question, Product $product): void
    {
        if (! app(AppInstaller::class)->setting($store, 'product-qa', 'notify_me', true)) {
            return;
        }

        $to = $store->setting('order_notification_email') ?: $store->owner?->email;

        try {
            $to && Mail::to($to)->queue(new StoreMessage(
                $store, 'New question about '.$product->title, 'Hi,',
                [$question->name.' asked about '.$product->title.':', '"'.$question->question.'"', 'It stays hidden on your store until you answer it.'],
                'Answer it', rtrim((string) config('app.url'), '/').'/questions',
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
