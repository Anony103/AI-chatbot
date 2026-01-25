<?php
// routes/web.php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\FinancialGoalController;
use App\Http\Controllers\ChatbotController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Transactions
    Route::resource('transactions', TransactionController::class);
    
    // Budgets
    Route::resource('budgets', BudgetController::class)->except(['show', 'edit', 'update']);
    
    // Financial Goals
    Route::resource('goals', FinancialGoalController::class)->except(['show', 'edit']);
    
    // Chatbot
    Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
    Route::post('/chatbot/send', [ChatbotController::class, 'sendMessage'])->name('chatbot.send');
    
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->get('/test-openai', function () {
    $apiKey = config('services.openai.key');
    
    return view('test-openai', compact('apiKey'));
});

Route::middleware('auth')->get('/test-openai-direct', function () {
    $apiKey = config('services.openai.key');
    
    dd([
        'api_key_exists' => !empty($apiKey),
        'api_key_length' => strlen($apiKey ?? ''),
        'api_key_prefix' => substr($apiKey ?? '', 0, 7),
        'env_value' => env('OPENAI_API_KEY') ? 'Set in .env' : 'NOT set in .env',
    ]);
});


Route::middleware('auth')->get('/test-openai-call', function () {
    $apiKey = config('services.openai.key');
    
    try {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])
        ->timeout(30)
        ->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful assistant.'],
                ['role' => 'user', 'content' => 'Say hello']
            ],
            'max_tokens' => 50,
        ]);

        return response()->json([
            'success' => $response->successful(),
            'status' => $response->status(),
            'response' => $response->json(),
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});


require __DIR__.'/auth.php';

// config/services.php - Add this to the array
return [
    // ... existing services
    
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
    ],
];

