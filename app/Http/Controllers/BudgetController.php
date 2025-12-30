<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // ADD THIS

class BudgetController extends Controller
{
    use AuthorizesRequests; // ADD THIS TRAIT

    public function index()
    {
        $budgets = Budget::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('budgets.index', compact('budgets'));
    }

    public function create()
    {
        $categories = [
            'groceries', 'transport', 'rent', 'utilities', 
            'entertainment', 'food', 'shopping', 'health', 
            'education', 'other'
        ];
        
        return view('budgets.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'period' => 'required|in:monthly,weekly',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['start_date'] = now();
        
        if ($validated['period'] === 'monthly') {
            $validated['end_date'] = now()->endOfMonth();
        } else {
            $validated['end_date'] = now()->addWeek();
        }

        Budget::create($validated);

        return redirect()->route('budgets.index')
            ->with('success', 'Budget created successfully!');
    }

    public function destroy(Budget $budget)
    {
        $this->authorize('delete', $budget);
        
        $budget->delete();

        return redirect()->route('budgets.index')
            ->with('success', 'Budget deleted successfully!');
    }
}