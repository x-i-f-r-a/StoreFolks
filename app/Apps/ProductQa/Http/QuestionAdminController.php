<?php

namespace App\Apps\ProductQa\Http;

use App\Apps\ProductQa\Models\ProductQuestion;
use App\Mail\Store\StoreMessage;
use App\Platform\Apps\AppInstaller;
use App\Storefront\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's side of product questions: answer them, hide the ones that should not show, delete the rest. */
class QuestionAdminController
{
    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), ['pending', 'answered', 'hidden'], true) ? $request->query('status') : 'pending';
        $counts = ProductQuestion::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return Inertia::render('apps/product-qa/index', [
            'questions' => ProductQuestion::query()->with('product:id,title,slug')->where('status', $status)->latest('id')->paginate(15)->withQueryString()
                ->through(fn (ProductQuestion $q) => [
                    'id' => $q->id, 'name' => $q->name, 'email' => $q->email, 'question' => $q->question, 'answer' => $q->answer,
                    'status' => $q->status, 'date' => $q->created_at?->toIso8601String(), 'product' => $q->product ? ['id' => $q->product->id, 'title' => $q->product->title] : null,
                ]),
            'status' => $status,
            'counts' => ['pending' => (int) ($counts['pending'] ?? 0), 'answered' => (int) ($counts['answered'] ?? 0), 'hidden' => (int) ($counts['hidden'] ?? 0)],
        ]);
    }

    /** Save the answer and show the question on the product page. Emails the shopper if they left an address. */
    public function answer(Request $request, ProductQuestion $question): RedirectResponse
    {
        $data = $request->validate(['answer' => ['required', 'string', 'min:2', 'max:1500']], ['answer.required' => 'Write an answer first.']);
        $store = $request->attributes->get('store');
        $first = $question->status !== 'answered';

        $question->update(['answer' => trim($data['answer']), 'status' => 'answered', 'answered_at' => $question->answered_at ?? now()]);

        if ($first && $question->email && app(AppInstaller::class)->setting($store, 'product-qa', 'email_asker', true)) {
            try {
                $product = $question->product;
                Mail::to($question->email)->queue(new StoreMessage(
                    $store, 'Your question about '.$product?->title, 'Hi '.explode(' ', $question->name)[0].',',
                    ['You asked: "'.$question->question.'"', 'Our answer: '.$question->answer], 'See the product', $product ? app(Seo::class)->baseUrl($store).'/products/'.$product->slug : null,
                ));
            } catch (\Throwable $e) {
                // A mail problem must never lose the answer.
                report($e);
            }
        }

        return back()->toast('Answer saved. It now shows on the product page.');
    }

    public function hide(ProductQuestion $question): RedirectResponse
    {
        $question->update(['status' => 'hidden']);

        return back()->toast('Question hidden.');
    }

    public function destroy(ProductQuestion $question): RedirectResponse
    {
        $question->delete();

        return back()->toast('Question deleted.');
    }
}
