<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExpenseReimbursementController;
use App\Http\Controllers\ExpenseTypeController;

// API Routes for Expense Management
Route::apiResource('expenses', ExpenseReimbursementController::class);

Route::prefix('expenses/{expense}')->group(function () {
    Route::post('submit', [ExpenseReimbursementController::class, 'submit'])->name('expenses.submit');
    Route::post('approve', [ExpenseReimbursementController::class, 'approve'])->name('expenses.approve');
    Route::post('upload-receipt', [ExpenseReimbursementController::class, 'uploadReceipt'])->name('expenses.upload-receipt');
    Route::get('approval-chain', [ExpenseReimbursementController::class, 'getApprovalChain'])->name('expenses.approval-chain');
});

Route::get('expenses-pending', [ExpenseReimbursementController::class, 'getPendingApprovals'])->name('expenses.pending');
Route::post('expenses/preview-approval-chain', [ExpenseReimbursementController::class, 'previewApprovalChain'])->name('expenses.preview-approval-chain');

// Expense Types and Categories Management
Route::apiResource('expense-types', ExpenseTypeController::class);
Route::get('expense-types/{expenseType}/categories', [ExpenseTypeController::class, 'getCategories'])->name('expense-types.categories');
Route::post('expense-types/{expenseType}/categories', [ExpenseTypeController::class, 'storeCategory'])->name('expense-types.categories.store');
Route::put('expense-categories/{category}', [ExpenseTypeController::class, 'updateCategory'])->name('expense-categories.update');
Route::delete('expense-categories/{category}', [ExpenseTypeController::class, 'destroyCategory'])->name('expense-categories.destroy');
Route::get('currencies', [ExpenseTypeController::class, 'getCurrencies'])->name('currencies');