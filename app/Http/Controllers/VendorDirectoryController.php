<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $vendorsQuery = User::query()
            ->where('role', 'vendor')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($matches) use ($search): void {
                    $like = '%'.mb_strtolower($search, 'UTF-8').'%';
                    $matches->whereRaw('LOWER(business_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(user_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(business_category) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(business_address) LIKE ?', [$like]);
                });
            })
            ->when($category !== '', fn ($query) => $query->where('business_category', $category));

        $vendors = (clone $vendorsQuery)
            ->orderBy('business_name')
            ->orderBy('user_name')
            ->paginate(9)
            ->withQueryString();

        $categories = User::query()
            ->where('role', 'vendor')
            ->whereNotNull('business_category')
            ->where('business_category', '<>', '')
            ->select('business_category')
            ->distinct()
            ->orderBy('business_category')
            ->pluck('business_category');

        return view('vendors.index', [
            'vendors' => $vendors,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $category,
        ]);
    }
}
