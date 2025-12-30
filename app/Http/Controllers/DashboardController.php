<?php
// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Budget;
use App\Models\FinancialGoal;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Current month stats
        $currentMonthIncome = Transaction::where('user_id', $user->id)
            ->income()
            ->currentMonth()
            ->sum('amount');
            
        $currentMonthExpenses = Transaction::where('user_id', $user->id)
            ->expense()
            ->currentMonth()
            ->sum('amount');
            
        $netSavings = $currentMonthIncome - $currentMonthExpenses;
        
        // Recent transactions
        $recentTransactions = Transaction::where('user_id', $user->id)
            ->orderBy('transaction_date', 'desc')
            ->take(5)
            ->get();
            
        // Active budgets
        $budgets = Budget::where('user_id', $user->id)
            ->where('end_date', '>=', now())
            ->get();
            
        // Active goals
        $goals = FinancialGoal::where('user_id', $user->id)
            ->where('status', 'active')
            ->get();
            
        // Category breakdown
        $categoryExpenses = Transaction::where('user_id', $user->id)
            ->expense()
            ->currentMonth()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get();
            
        // Monthly trend (last 6 months)
        $monthlyTrend = collect();
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $income = Transaction::where('user_id', $user->id)
                ->income()
                ->whereMonth('transaction_date', $date->month)
                ->whereYear('transaction_date', $date->year)
                ->sum('amount');
                
            $expenses = Transaction::where('user_id', $user->id)
                ->expense()
                ->whereMonth('transaction_date', $date->month)
                ->whereYear('transaction_date', $date->year)
                ->sum('amount');
                
            $monthlyTrend->push([
                'month' => $date->format('M'),
                'income' => $income,
                'expenses' => $expenses,
            ]);
        }
        
        return view('dashboard', compact(
            'currentMonthIncome',
            'currentMonthExpenses',
            'netSavings',
            'recentTransactions',
            'budgets',
            'goals',
            'categoryExpenses',
            'monthlyTrend'
        ));
    }
}