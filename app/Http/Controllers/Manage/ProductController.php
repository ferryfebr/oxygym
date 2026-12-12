<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Product::class);

        return view('manage.products.index', [
            'products' => Product::orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('manage.products.form', ['product' => new Product(['stock' => 0, 'is_active' => true])]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::create([
            'name' => $data['name'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'product.created', $product, null, $product->only([
            'name', 'price', 'stock', 'is_active',
        ]));

        return redirect()->route('manage.products.index')->with('status', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('manage.products.form', ['product' => $product]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = $request->validated();
        $old = $product->only(['name', 'price', 'stock', 'is_active']);

        $product->update([
            'name' => $data['name'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'product.updated', $product, $old, $product->only([
            'name', 'price', 'stock', 'is_active',
        ]));

        return redirect()->route('manage.products.index')->with('status', 'Produk diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $product->delete();

        (new ActivityLogger)->log('activity', 'product.deleted', $product, $product->only([
            'name', 'price', 'stock',
        ]), ['reason' => $reason]);

        return redirect()->route('manage.products.index')->with('status', 'Produk dinonaktifkan.');
    }
}
