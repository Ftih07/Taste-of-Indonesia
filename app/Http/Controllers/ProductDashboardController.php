<?php

namespace App\Http\Controllers;

use App\Enums\OrdersActivation;
use App\Http\Requests\ProductRequest;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProductDashboardController extends Controller
{
    public function index(Request $request)
    {
        $business = Auth::user()->business;

        $filters = $request->validate([
            'name' => 'nullable|string|max:100',
            'category' => 'nullable|integer',
            'option_group' => 'nullable|integer',
            'availability' => 'nullable|in:on_sale,hidden,sold_out',
        ]);

        $products = $business->products()
            ->with(['optionGroups:id,name', 'categories:id,name'])
            ->when($filters['name'] ?? null, fn ($q, $name) => $q->where('name', 'like', '%'.$name.'%'))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->whereHas('categories', fn ($c) => $c->where('categories.id', $id)))
            ->when($filters['option_group'] ?? null, fn ($q, $id) => $q->whereHas('optionGroups', fn ($g) => $g->where('product_option_groups.id', $id)))
            ->when($filters['availability'] ?? null, fn ($q, $availability) => match ($availability) {
                'on_sale' => $q->where('is_sell', true)->where('stock', '>', 0),
                'hidden' => $q->where('is_sell', false),
                'sold_out' => $q->where('stock', '<=', 0),
                default => $q,
            })
            ->orderByDesc('is_sell')
            ->orderBy('name')
            ->get();

        return view('dashboard.products.index', [
            'business' => $business,
            'products' => $products,
            'filtered' => array_filter($filters) !== [],
            'total' => $business->products()->count(),
            'categories' => $business->categories()->withCount('products')->orderBy('name')->get(),
            'optionGroups' => $business->productOptionGroups()->with('options')->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $business = Auth::user()->business;

        return view('dashboard.products.form', [
            'product' => new Product(['stock' => 1]),
            'categories' => $business->categories()->orderBy('name')->get(),
            'optionGroups' => $business->productOptionGroups()->with('options')->orderBy('name')->get(),
        ]);
    }

    public function toggleSell(Request $request)
    {
        $product = Product::findOrFail($request->product_id);
        $business = $product->business;

        if ($business->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($business->orders_status !== OrdersActivation::Approved->value) {
            return response()->json(['success' => false, 'message' => 'Your store needs to be approved before you can sell.'], 403);
        }

        $product->is_sell = ! $product->is_sell;
        $product->save();

        Activity::create([
            'business_id' => $business->id,
            'type' => 'product',
            'title' => $product->is_sell ? 'Product Enabled' : 'Product Disabled',
            'description' => "{$product->name} has been ".($product->is_sell ? 'enabled for selling' : 'disabled'),
        ]);

        return response()->json(['success' => true, 'is_sell' => $product->is_sell]);
    }

    public function store(ProductRequest $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $validated = $request->validated();

        $product = new Product($validated);
        // New products go on sale straight away; the seller can switch them off.
        $product->is_sell = true;
        $product->business_id = $business->id;

        if ($request->hasFile('image')) {
            $product->image = $request->file('image')->store('product-images', 'public');
        }

        $product->save();

        Activity::create([
            'business_id' => $business->id,
            'type' => 'product',
            'title' => 'Product Added',
            'description' => "{$product->name} added to menu",
        ]);

        if ($request->has('option_groups')) {
            $product->optionGroups()->sync($validated['option_groups']);
        }

        if ($request->has('categories')) {
            $product->categories()->sync($validated['categories']);
        }

        return redirect()->route('dashboard.product')->with('success', 'Product created.');
    }

    public function edit($id)
    {
        $product = Product::with(['optionGroups', 'categories'])->findOrFail($id);

        $this->authorize('manage', $product);

        $business = auth()->user()->business;

        return view('dashboard.products.form', [
            'product' => $product,
            'categories' => $business->categories()->orderBy('name')->get(),
            'optionGroups' => $business->productOptionGroups()->with('options')->orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, $id)
    {
        $user = auth()->user();
        $product = Product::findOrFail($id);

        $this->authorize('manage', $product);

        $validated = $request->validated();

        $product->fill($validated);

        if ($request->hasFile('image')) {
            // Hapus lama jika ada
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $product->image = $request->file('image')->store('product-images', 'public');
        }

        $product->save();

        Activity::create([
            'business_id' => $user->business->id,
            'type' => 'product',
            'title' => 'Product Updated',
            'description' => "{$product->name} has been updated",
        ]);

        $product->optionGroups()->sync($validated['option_groups'] ?? []);
        $product->categories()->sync($validated['categories'] ?? []);

        return redirect()->route('dashboard.product')->with('success', 'Product updated successfully.');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        $this->authorize('manage', $product);

        // Soft delete: past orders still show this product, so the image stays.
        $product->delete();

        Activity::create([
            'business_id' => Auth::user()->business->id,
            'type' => 'product',
            'title' => 'Product Deleted',
            'description' => "{$product->name} has been removed from menu",
        ]);

        return back()->with('success', 'Product deleted.');
    }

    // PRODUCT OPTION GROUP
    public function storeOptionGroup(Request $request)
    {
        $validated = $request->validate(self::optionGroupRules());

        $group = auth()->user()->business->productOptionGroups()->create([
            'name' => $validated['name'],
            'is_required' => $request->boolean('is_required'),
            'max_selection' => (int) ($validated['max_selection'] ?? 0),
        ]);

        foreach ($validated['options'] as $option) {
            $group->options()->create(['name' => $option['name'], 'price' => $option['price'] ?? 0]);
        }

        return redirect()->to(route('dashboard.product').'#option-groups')->with('success', 'Option group created.');
    }

    /**
     * @return array<string, mixed>
     */
    private static function optionGroupRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            // 0 or empty: no limit (see CartPricingService).
            'max_selection' => 'nullable|integer|min:0|max:50',
            'options' => 'required|array|min:1|max:50',
            'options.*.id' => 'nullable|integer',
            'options.*.name' => 'required|string|max:255',
            'options.*.price' => 'nullable|numeric|min:0|max:10000',
        ];
    }

    public function destroyOptionGroup($id)
    {
        $group = ProductOptionGroup::findOrFail($id);
        $this->authorize('manage', $group);
        $group->delete();

        return redirect()->to(route('dashboard.product').'#option-groups')->with('success', 'Option group deleted.');
    }

    public function updateOptionGroup(Request $request, $id)
    {
        $validated = $request->validate(self::optionGroupRules());

        $group = auth()->user()->business->optionGroups()->where('id', $id)->firstOrFail();

        $group->update([
            'name' => $validated['name'],
            'is_required' => $request->boolean('is_required'),
            'max_selection' => (int) ($validated['max_selection'] ?? 0),
        ]);

        // Options missing from the form were removed by the seller.
        $keptIds = collect($validated['options'])->pluck('id')->filter()->all();
        $group->options()->whereNotIn('id', $keptIds)->delete();

        foreach ($validated['options'] as $option) {
            $values = ['name' => $option['name'], 'price' => $option['price'] ?? 0];

            if (! empty($option['id'])) {
                $group->options()->where('id', $option['id'])->update($values);
            } else {
                $group->options()->create($values);
            }
        }

        return redirect()->to(route('dashboard.product').'#option-groups')->with('success', 'Option group updated.');
    }

    // CATEGORIES
    public function storeCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);

        auth()->user()->business->categories()->create(['name' => $request->string('name')->trim()->value()]);

        return redirect()->to(route('dashboard.product').'#categories')->with('success', 'Category created.');
    }

    public function destroyCategory($id)
    {
        $category = Category::findOrFail($id);
        $this->authorize('manage', $category);
        $category->delete();

        return redirect()->to(route('dashboard.product').'#categories')->with('success', 'Category deleted.');
    }

    public function updateCategory(Request $request, $id)
    {
        $request->validate(['name' => 'required|string|max:255']);

        $category = Category::findOrFail($id);
        $this->authorize('manage', $category);

        $category->update(['name' => $request->string('name')->trim()->value()]);

        return redirect()->to(route('dashboard.product').'#categories')->with('success', 'Category updated.');
    }
}
