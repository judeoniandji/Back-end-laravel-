<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Traits\ResponseFormat;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ResponseFormat;

    /**
     * Lister toutes les catégories actives
     */
    public function index(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get([
                'id',
                'name',
                'slug',
                'icon',
                'description',
                'sort_order'
            ]);

        return $this->ResponseOk('Catégories de services', $categories);
    }

    /**
     * Afficher les détails d'une catégorie
     */
    public function show(Category $category)
    {
        if (!$category->is_active) {
            return $this->ResponseNotFound('Catégorie non disponible');
        }

        return $this->ResponseOk('Détails de la catégorie', $category);
    }
}
