<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscriberController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q'));

        return Inertia::render('subscribers/index', [
            'subscribers' => NewsletterSubscriber::query()
                ->when($q !== '', fn ($query) => $query->where('email', 'like', '%'.$q.'%'))
                ->latest('id')->paginate(25)->withQueryString()
                ->through(fn ($s) => ['id' => $s->id, 'email' => $s->email, 'source' => $s->source, 'created_at' => $s->created_at->toIso8601String()]),
            'filters' => ['q' => $q ?: null],
            'total' => NewsletterSubscriber::query()->count(),
        ]);
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('success', 'Subscriber removed.');
    }
}
