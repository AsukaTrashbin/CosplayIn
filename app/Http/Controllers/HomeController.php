<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Models\Costume;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class HomeController extends Controller
{
    public function index(CatalogFilterRequest $request): View
    {
        $filters = $request->validated();

        $popularCosplays = Costume::query()
            ->visibleToPublic()
            ->with(['primaryImage', 'category', 'sizes'])
            ->withAvg('reviews', 'rating')
            ->orderByDesc('is_popular')
            ->latest()
            ->take(4)
            ->get();

        $categories = Category::query()
            ->whereNull('tenant_id')
            ->whereHas('costumes', fn (Builder $query) => $query->visibleToPublic())
            ->orderBy('id')
            ->get();

        $cities = Costume::query()
            ->visibleToPublic()
            ->select('city')
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        return view('home', compact('filters', 'popularCosplays', 'categories', 'cities'));
    }
}
