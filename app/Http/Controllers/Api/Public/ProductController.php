<?php

namespace App\Http\Controllers\Api\Public;

use App\Models\Product;
use App\Http\Controllers\Controller;

class ProductController extends Controller
{
    /**
     * Index
     * 
     * @return void
     */
    public function index()
    {
        // get products
        $products = Product::query()
            ->with(['category', 'ratings.customer'])
            ->withCount('ratings')
            ->withAvg('ratings', 'rating')
            ->when(request()->has('search'), function ($query) {
                $query->where('title', 'like', '%' . request()->search . '%');
            })
            ->when(request()->has('category_id'), function ($query) {
                $query->where('category_id', request()->category_id);
            })
            ->when(request()->has('sort'), function ($query) {
                if (request()->sort == 'latest') {
                    $query->latest();
                } elseif (request()->sort == 'popular') {
                    $query->withCount('ratings')->orderBy('ratings_count', 'desc');
                }
            })
            ->paginate(10);

        // format avg_rating to one decimal place
        $products->getCollection()->transform(function ($product) {
            $product->ratings_avg_rating = number_format($product->ratings_avg_rating, 1); // Mengubah menjadi string dengan 1 desimal
            return $product;
        });

        // return response JSON products
        return response()->json([
            'success' => true,
            'message' => 'List Produk',
            'data'    => $products
        ]);
    }

    /**
     * Product Populer
     */
    public function productPopular()
    {
        // get populer products
        $products = Product::query()
            ->with(['category', 'ratings.customer'])
            ->withCount('ratings')
            ->withAvg('ratings', 'rating')
            ->when(request()->has('ratings'), function ($query) {
                $query->where('rating', '>=', 4); // Guard ratings >= 4 only
            })
            ->when(request()->has('search'), function ($query) {
                $query->where('title', 'like', '%' . request()->search . '%');
            })
            ->orderBy('ratings_count', 'desc') // sort by count of ratings or x
            ->limit(5)
            ->get();

        // format avg_rating to one decimal place
        $products->transform(function ($product) {
            $product->ratings_avg_rating = number_format($product->ratings_avg_rating, 1); // use round to keep it as a number
            return $product;
        });

        // return response JSON products
        return response()->json([
            'success' => true,
            'message' => 'List Produk Terpopuler',
            'data'    => $products
        ]);
    }

    /**
     * Show
     * 
     * @param mixed $slug
     * @return void
     */
    public function show($slug)
    {
        // get product by slug
        $product = Product::query()
            ->with(['category', 'ratings.customer'])
            ->withCount('ratings')
            ->withAvg('ratings', 'rating')
            ->where('slug', $slug)
            ->firstOrFail();

        // format ratings_avg_rating to satu decimal
        $product->ratings_avg_rating = number_format($product->ratings_avg_rating, 1);

        // return response JSON product
        return response()->json([
            'success' => true,
            'message' => 'Detail Produk',
            'data'    => $product
        ]);
    }
}