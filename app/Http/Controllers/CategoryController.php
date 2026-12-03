<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Interfaces\CategoryInterface;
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
}
