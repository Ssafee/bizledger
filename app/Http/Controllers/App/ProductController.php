<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,inactive']]);

        return view('app.products.index', [
            'products' => Product::withLastSellingPrice()->search($filters['q'] ?? null)
                ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('is_active', $s === 'active'))
                ->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    /** Suggestions for the invoice form. */
    public function search(Request $request)
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';

        return Product::withLastSellingPrice()->where('is_active', true)->search($term)
            ->orderByRaw('CASE WHEN products.name LIKE ? THEN 0 ELSE 1 END', [addcslashes($term, '%_\\').'%'])
            ->orderBy('name')->limit(8)->get()
            ->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name, 'unit' => $p->unit, 'description' => $p->description,
                'default_price' => $p->default_selling_price,
                'last_price' => $p->last_selling_price,
                'price' => $p->last_selling_price ?? $p->default_selling_price,
            ] + $p->only(Product::FBR_FIELDS));
    }

    public function create()
    {
        return view('app.products.form', ['product' => new Product]);
    }

    public function store(ProductRequest $request)
    {
        Product::create($request->validated());

        return redirect()->route('app.products.index')->with('success', 'Product added.');
    }

    public function edit(Product $product)
    {
        Gate::authorize('update', $product);

        return view('app.products.form', ['product' => $product]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        Gate::authorize('update', $product);
        $product->update($request->validated());

        return redirect()->route('app.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product);
        if ($product->items()->exists()) {
            return back()->with('error', 'This product is used on an invoice, so it cannot be deleted. Mark it inactive instead.');
        }
        $product->delete();

        return redirect()->route('app.products.index')->with('success', 'Product deleted.');
    }
}
