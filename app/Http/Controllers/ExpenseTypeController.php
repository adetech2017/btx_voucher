<?php

namespace App\Http\Controllers;

use App\Models\ExpenseType;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ExpenseTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $expenseTypes = ExpenseType::active()
            ->with('categories')
            ->get();

        return response()->json([
            'expense_types' => $expenseTypes
        ]);
    }

    public function getCategories(ExpenseType $expenseType): JsonResponse
    {
        $categories = $expenseType->categories()->active()->get();

        return response()->json([
            'categories' => $categories
        ]);
    }

    public function getCurrencies(): JsonResponse
    {
        $currencies = [
            ['code' => 'NGN', 'name' => 'Nigerian Naira', 'symbol' => '₦'],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$'],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€'],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£'],
            ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => 'C$'],
            ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$'],
            ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF'],
            ['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥'],
            ['code' => 'CNY', 'name' => 'Chinese Yuan', 'symbol' => '¥'],
            ['code' => 'ZAR', 'name' => 'South African Rand', 'symbol' => 'R'],
            ['code' => 'KES', 'name' => 'Kenyan Shilling', 'symbol' => 'KSh'],
            ['code' => 'GHS', 'name' => 'Ghanaian Cedi', 'symbol' => 'GH₵'],
            ['code' => 'EGP', 'name' => 'Egyptian Pound', 'symbol' => 'E£'],
            ['code' => 'MAD', 'name' => 'Moroccan Dirham', 'symbol' => 'MAD']
        ];

        return response()->json([
            'currencies' => $currencies
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:expense_types',
            'description' => 'nullable|string',
            'receipt_threshold' => 'required|numeric|min:0',
            'receipt_always_required' => 'boolean',
            'approval_threshold' => 'nullable|numeric|min:0',
            'sort_order' => 'integer|min:0'
        ]);

        $expenseType = ExpenseType::create($request->all());

        return response()->json([
            'expense_type' => $expenseType,
            'message' => 'Expense type created successfully'
        ], 201);
    }

    public function update(Request $request, ExpenseType $expenseType): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:expense_types,code,' . $expenseType->id,
            'description' => 'nullable|string',
            'receipt_threshold' => 'required|numeric|min:0',
            'receipt_always_required' => 'boolean',
            'approval_threshold' => 'nullable|numeric|min:0',
            'sort_order' => 'integer|min:0'
        ]);

        $expenseType->update($request->all());

        return response()->json([
            'expense_type' => $expenseType,
            'message' => 'Expense type updated successfully'
        ]);
    }

    public function destroy(ExpenseType $expenseType): JsonResponse
    {
        $expenseType->update(['is_active' => false]);

        return response()->json([
            'message' => 'Expense type deactivated successfully'
        ]);
    }

    public function storeCategory(Request $request, ExpenseType $expenseType): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:expense_categories',
            'description' => 'nullable|string',
            'receipt_threshold' => 'nullable|numeric|min:0',
            'receipt_always_required' => 'nullable|boolean',
            'approval_threshold' => 'nullable|numeric|min:0',
            'sort_order' => 'integer|min:0'
        ]);

        $category = $expenseType->categories()->create($request->all());

        return response()->json([
            'category' => $category,
            'message' => 'Category created successfully'
        ], 201);
    }

    public function updateCategory(Request $request, ExpenseCategory $category): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:expense_categories,code,' . $category->id,
            'description' => 'nullable|string',
            'receipt_threshold' => 'nullable|numeric|min:0',
            'receipt_always_required' => 'nullable|boolean',
            'approval_threshold' => 'nullable|numeric|min:0',
            'sort_order' => 'integer|min:0'
        ]);

        $category->update($request->all());

        return response()->json([
            'category' => $category,
            'message' => 'Category updated successfully'
        ]);
    }

    public function destroyCategory(ExpenseCategory $category): JsonResponse
    {
        $category->update(['is_active' => false]);

        return response()->json([
            'message' => 'Category deactivated successfully'
        ]);
    }
}
