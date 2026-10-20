<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Storefront\StorefrontBase;
use App\Models\Page;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Home page and merchant-created content pages. */
class StorefrontController extends StorefrontBase
{
    public function home(Request $request): Response
    {
        $this->provisioner->ensure($this->store($request));

        return $this->renderContent($request, 'home');
    }

    public function page(Request $request, string $slug): Response
    {
        return $this->renderContent($request, $slug);
    }

    private function renderContent(Request $request, string $slug): Response
    {
        $store = $this->store($request);

        $page = Page::query()
            ->where('slug', $slug)->whereIn('type', ['home', 'page'])
            ->whereNotNull('published_version_id')->with('publishedVersion')
            ->first();

        if (! $page) {
            return $this->notFound($request);
        }

        $props = $this->presenter->present($store, $page);

        return Inertia::render('page', $props)->toResponse($request);
    }
}
