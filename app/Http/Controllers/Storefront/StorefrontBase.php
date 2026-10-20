<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Store;
use App\Storefront\PagePresenter;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared helpers for storefront controllers: find the store, render a page by
 * type, and answer with the styled 404.
 */
abstract class StorefrontBase extends Controller
{
    public function __construct(protected PagePresenter $presenter, protected StorefrontProvisioner $provisioner) {}

    protected function store(Request $request): Store
    {
        return $request->attributes->get('storefront.store');
    }

    /**
     * Render the store's published page of a given type with context data.
     *
     * @param  array<string, mixed>  $context
     * @param  array{title?: string, description?: string|null, noindex?: bool, image?: string|null}  $seo
     */
    protected function renderType(Request $request, string $type, array $context = [], array $seo = [], int $status = 200): Response
    {
        $store = $this->store($request);

        $page = Page::query()->where('type', $type)->with('publishedVersion')->first();

        if (! $page?->publishedVersion) {
            $this->provisioner->ensure($store);
            $page = Page::query()->where('type', $type)->with('publishedVersion')->first();
        }

        abort_unless($page, 404);

        $props = $this->presenter->present($store, $page, $context, $seo);

        return Inertia::render('page', $props)
            ->toResponse($request)
            ->setStatusCode($status);
    }

    protected function notFound(Request $request): Response
    {
        return Inertia::render('not-found', $this->presenter->shell($this->store($request)))
            ->toResponse($request)
            ->setStatusCode(404);
    }
}
