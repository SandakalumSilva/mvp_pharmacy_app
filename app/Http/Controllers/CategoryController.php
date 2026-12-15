<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Interfaces\CategoryInterface;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    protected $categoryRepository;

    public function __construct(CategoryInterface $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    public function categoryAll(Request $request){
        return $this->categoryRepository->categoryAll($request);
    }

    public function categoryAdd(CategoryRequest $request){
    return $this->categoryRepository->categoryAdd($request);
    }

    public function categoryEdit(Category $category){
        return response()->json($category);
    }

    public function categoryUpdate(CategoryRequest $request,Category $category){
        $updateBranch = $this->categoryRepository->categoryUpdate($request,$category);
        return response()->json($updateBranch);
    }

    public function categoryDelete(category $category){
        $category->delete();
        return response()->json([
            'status' => true,
            'message' => 'Category deleted successfully!',
        ]);
    }
}
