<?php

namespace App\Http\Controllers\Storefront;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends StorefrontBase
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255']], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
        ]);

        // Signing up twice is not an error; the shopper just sees the same thank-you.
        NewsletterSubscriber::query()->firstOrCreate(['email' => strtolower($data['email'])]);

        return back()->with('newsletter', 'subscribed');
    }
}
