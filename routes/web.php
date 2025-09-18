<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Bitrix24\AppController;
use App\Http\Controllers\Bitrix24\OAuthController;

Route::get('/', function () {
    return view('welcome');
});

// Local Testing Routes (remove in production)
if (app()->environment('local')) {
    Route::prefix('test')->group(function () {
        Route::get('expenses', function () {
            return view('bitrix24.expenses.index');
        });

        Route::get('expenses/create', function () {
            return view('bitrix24.expenses.create');
        });

        Route::get('expenses/approvals', function () {
            return view('bitrix24.expenses.approvals');
        });
    });
}

// Bitrix24 App Routes
Route::prefix('bitrix24')->name('bitrix24.')->group(function () {
    // App lifecycle handlers
    Route::post('install', [AppController::class, 'install'])->name('install');
    Route::post('uninstall', [AppController::class, 'uninstall'])->name('uninstall');
    Route::post('placement', [AppController::class, 'placement'])->name('placement');

    // OAuth routes
    Route::post('oauth/authorize', [OAuthController::class, 'authorize'])->name('oauth.authorize');
    Route::get('oauth/callback', [OAuthController::class, 'callback'])->name('oauth.callback');
    Route::post('oauth/refresh', [OAuthController::class, 'refreshToken'])->name('oauth.refresh');

    // Placement handlers
    Route::get('crm/lead/toolbar', function () {
        return view('bitrix24.crm.lead-toolbar');
    })->name('crm.lead.toolbar');

    Route::get('crm/deal/toolbar', function () {
        return view('bitrix24.crm.deal-toolbar');
    })->name('crm.deal.toolbar');

    Route::get('call/card', function () {
        return view('bitrix24.call.card');
    })->name('call.card');

    Route::get('default', function () {
        return view('bitrix24.default');
    })->name('default');

    // Expense Management Interface
    Route::get('expenses', function () {
        return view('bitrix24.expenses.index');
    })->name('expenses.index');

    Route::get('expenses/create', function () {
        return view('bitrix24.expenses.create');
    })->name('expenses.create');

    Route::get('expenses/approvals', function () {
        return view('bitrix24.expenses.approvals');
    })->name('expenses.approvals');
});

