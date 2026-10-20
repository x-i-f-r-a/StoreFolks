<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Storefront\MenuLinks;
use App\Support\Media;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('categories/index', [
            'categories' => Category::query()->withCount('products')->latest('id')->paginate(20),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('categories/form', ['category' => null, 'products' => $this->productChoices()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $category = Category::create([
            ...$data['fields'],
            'slug' => Slug::unique(Category::class, $data['fields']['title']),
            'image_path' => $request->hasFile('image') ? Media::store($request->file('image'), 'stores/'.$request->attributes->get('store')->id.'/categories') : null,
        ]);
        $category->products()->sync($this->positions($data['product_ids']));

        return to_route('categories.edit', $category)->toast('Category created.');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('categories/form', [
            'category' => [
                ...$category->only(['id', 'title', 'slug', 'description', 'is_visible', 'seo_title', 'seo_description', 'image_url']),
                'product_ids' => $category->products()->pluck('products.id'),
            ],
            'products' => $this->productChoices(),
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request);
        $attributes = $data['fields'];

        if ($request->hasFile('image')) {
            Media::delete($category->image_path);
            $attributes['image_path'] = Media::store($request->file('image'), 'stores/'.$category->store_id.'/categories');
        } elseif ($request->boolean('remove_image')) {
            Media::delete($category->image_path);
            $attributes['image_path'] = null;
        }

        $category->update($attributes);
        $category->products()->sync($this->positions($data['product_ids']));

        return back()->toast('Category saved.');
    }

    public function destroy(Category $category, MenuLinks $menus): RedirectResponse
    {
        Media::delete($category->image_path);
        $id = $category->id;
        $category->delete();
        $menus->forget('category', [$id]);

        return to_route('categories.index')->toast('Category deleted.');
    }

    /**
     * @return array{fields: array<string, mixed>, product_ids: array<int, int>}
     */
    private function validated(Request $request): array
    {
        $storeId = $request->attributes->get('store')->id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_visible' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'product_ids' => ['nullable', 'array', 'max:1000'],
            'product_ids.*' => ['integer', 'min:1', "exists:products,id,store_id,$storeId"],
        ]);

        return [
            'fields' => collect($data)->only(['title', 'description', 'is_visible', 'seo_title', 'seo_description'])->all(),
            'product_ids' => $data['product_ids'] ?? [],
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, array{position: int}>
     */
    private function positions(array $ids): array
    {
        return collect($ids)->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all();
    }

    private function productChoices()
    {
        return Product::query()->orderBy('title')->get(['id', 'title', 'status']);
    }
}
