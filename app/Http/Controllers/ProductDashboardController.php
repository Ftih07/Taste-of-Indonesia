<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class ProductDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $query = $business->products()->with(['optionGroups.options', 'categories']);

        // Filter by name
        if ($request->filled('name')) {
            $query->where('name', 'like', '%'.$request->name.'%');
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('id', $request->category);
            });
        }

        // ✅ Filter by Option Group
        if ($request->filled('option_group')) {
            $query->whereHas('optionGroups', function ($q) use ($request) {
                $q->where('id', $request->option_group);
            });
        }

        // 🔎 Filter by stock
        if ($request->stock === 'in') {
            $query->where('stock', '>', 0);
        } elseif ($request->stock === 'out') {
            $query->where('stock', '=', 0);
        }

        // 🔎 Filter by is_sell
        if ($request->filled('is_sell')) {
            $query->where('is_sell', $request->is_sell);
        }

        $products = $query->get();

        $optionGroups = $business->productOptionGroups()->with('options')->get();
        $categories = $business->categories;

        return view('dashboard.product', compact('products', 'optionGroups', 'categories'));
    }

    public function toggleSell(Request $request)
    {
        $product = Product::findOrFail($request->product_id);
        $business = $product->business;

        // Pastikan pemilik produk adalah user yang login
        if ($business->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Cek apakah bisnis sudah approved
        if ($business->orders_status !== 'approved') {
            return response()->json(['success' => false, 'message' => 'Bisnis belum disetujui'], 403);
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

    public function store(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $validated = $request->validate([
            'name' => 'required|string',
            'image' => 'nullable|image',
            'price' => 'required|numeric',
            'serving' => 'nullable|string',
            'desc' => 'nullable|string',
            'max_distance' => 'nullable|numeric|min:1',
            'stock' => 'required|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'option_groups' => 'array',
            'option_groups.*' => ['integer', $this->ownedBy('product_option_groups')],
            'categories' => 'array',
            'categories.*' => ['integer', $this->ownedBy('categories')],
        ]);

        $product = new Product($validated);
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
        $user = auth()->user();
        $business = $user->business;

        $product = Product::with(['optionGroups', 'categories'])->findOrFail($id);

        // Pastikan milik bisnis user
        $this->authorize('manage', $product);

        $optionGroups = $business->productOptionGroups;
        $categories = $business->categories;

        return view('dashboard.product-edit', compact('product', 'optionGroups', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();
        $product = Product::findOrFail($id);

        $this->authorize('manage', $product);

        $validated = $request->validate([
            'name' => 'required|string',
            'image' => 'nullable|image',
            'price' => 'required|numeric',
            'serving' => 'nullable|string',
            'desc' => 'nullable|string',
            'max_distance' => 'nullable|numeric|min:1',
            'stock' => 'required|integer|min:0',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'option_groups' => 'array',
            'option_groups.*' => ['integer', $this->ownedBy('product_option_groups')],
            'categories' => 'array',
            'categories.*' => ['integer', $this->ownedBy('categories')],
        ]);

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

        // Optional: pastikan hanya produk milik user tersebut
        $this->authorize('manage', $product);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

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
        $request->validate([
            'name' => 'required|string',
        ]);

        $group = new ProductOptionGroup([
            'name' => $request->name,
            'is_required' => $request->has('is_required'),
            'max_selection' => $request->max_selection,
            'business_id' => auth()->user()->business->id,
        ]);
        $group->save();

        if ($request->has('options')) {
            foreach ($request->options as $opt) {
                $group->options()->create([
                    'name' => $opt['name'],
                    'price' => $opt['price'] ?? 0,
                ]);
            }
        }

        return back()->with('success', 'Option group created.');
    }

    public function destroyOptionGroup($id)
    {
        $group = ProductOptionGroup::findOrFail($id);
        $this->authorize('manage', $group);
        $group->delete();

        return back()->with('success', 'Option group deleted.');
    }

    public function updateOptionGroup(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string',
            'options' => 'array',
            'options.*.name' => 'required|string',
            'options.*.price' => 'nullable|numeric',
        ]);

        $business = auth()->user()->business;
        $group = $business->optionGroups()->where('id', $id)->firstOrFail();

        $group->update([
            'name' => $request->name,
            'is_required' => $request->has('is_required'),
            'max_selection' => $request->max_selection,
        ]);

        // Ambil semua option ID yang dikirim
        $submittedOptionIds = collect($request->options)->pluck('id')->filter()->all();

        // Hapus option yang tidak ada di form (berarti dihapus user)
        $group->options()->whereNotIn('id', $submittedOptionIds)->delete();

        // Simpan atau update option yang dikirim
        foreach ($request->options as $option) {
            if (! empty($option['id'])) {
                // Update option yang sudah ada
                $group->options()->where('id', $option['id'])->update([
                    'name' => $option['name'],
                    'price' => $option['price'] ?? 0,
                ]);
            } else {
                // Buat option baru
                $group->options()->create([
                    'name' => $option['name'],
                    'price' => $option['price'] ?? 0,
                ]);
            }
        }

        return redirect()->to(route('dashboard.product').'#option-groups')
            ->with('success', 'Option group updated.');
    }

    // CATEGORIES
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
        ]);

        auth()->user()->business->categories()->create([
            'name' => $request->name,
        ]);

        return back()->with('success', 'Category created.');
    }

    public function destroyCategory($id)
    {
        $category = Category::findOrFail($id);
        $this->authorize('manage', $category);
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    public function updateCategory(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category = Category::findOrFail($id);
        $this->authorize('manage', $category);

        // Tambahkan pengecekan supaya hanya bisa edit category milik bisnis user

        $category->update([
            'name' => $request->name,
        ]);

        return redirect()->route('dashboard.product')->with('success', 'Category updated.');
    }

    /**
     * Rule: the id exists in $table and belongs to the signed-in seller's business.
     */
    private function ownedBy(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('business_id', Auth::user()->business->id);
    }
}
