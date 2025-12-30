<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transaction;
use App\Models\Budget;
use App\Models\FinancialGoal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ChatbotService
{
    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function processMessage(string $message): string
    {
        Log::info('ChatbotService: Processing message', [
            'user_id' => $this->user->id,
            'message' => $message
        ]);
        
        // FIRST: Always try to get financial context and use OpenAI
        try {
            $financialContext = $this->getFinancialContext();
            $aiResponse = $this->getAIResponseWithContext($message, $financialContext);
            
            if ($aiResponse) {
                Log::info('ChatbotService: Returning AI response');
                return $aiResponse;
            }
        } catch (\Exception $e) {
            Log::error('ChatbotService: AI processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        
        Log::warning('ChatbotService: Falling back to rule-based system');
        
        // Fallback to rule-based
        $intent = $this->detectIntent($message);
        
        return match($intent) {
            'spending_summary' => $this->getSpendingSummary(),
            'budget_status' => $this->getBudgetStatus(),
            'income_query' => $this->getIncomeInfo(),
            'financial_advice' => $this->getFinancialAdvice(),
            'add_expense' => $this->suggestAddExpense($message),
            'add_income' => $this->suggestAddIncome($message),
            'savings_advice' => $this->getSavingsAdvice(),
            'goal_progress' => $this->getGoalProgress(),
            'financial_tip' => $this->getFinancialTip(),
            'expense_category' => $this->getCategoryBreakdown($message),
            default => $this->getDefaultResponse(),
        };
    }

    private function getAIResponseWithContext(string $message, string $financialContext): ?string
    {
        $apiKey = config('services.openai.key');
        
        Log::info('ChatbotService: Checking OpenAI config', [
            'has_key' => !empty($apiKey),
            'key_length' => $apiKey ? strlen($apiKey) : 0,
            'key_start' => $apiKey ? substr($apiKey, 0, 8) : 'none'
        ]);
        
        if (!$apiKey || empty($apiKey)) {
            Log::warning('ChatbotService: No OpenAI API key configured');
            return null;
        }

        try {
            Log::info('ChatbotService: Sending request to OpenAI');
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => "You are FinanceBot, an AI financial advisor. You MUST use the user's financial data provided to answer their questions accurately.

CRITICAL RULES:
1. ALWAYS reference the specific numbers from the financial data
2. When asked about income, expenses, or spending - cite EXACT figures
3. Use emojis: 💰💸📊🎯⚠️✅🚨
4. Format currency as ₦X,XXX.XX
5. Keep responses under 150 words
6. Be direct and specific with numbers
7. NEVER say you don't have access to data

Example:
User: 'how much is my income this month?'
You: 'Your total income for December 2025 is ₦450,000.00 💰

Based on 2 income transactions this month.'

DO NOT give generic responses. USE THE DATA PROVIDED."
                    ],
                    [
                        'role' => 'system',
                        'content' => $financialContext
                    ],
                    [
                        'role' => 'user',
                        'content' => $message
                    ]
                ],
                'max_tokens' => 400,
                'temperature' => 0.3,
            ]);

            Log::info('ChatbotService: OpenAI response received', [
                'status' => $response->status(),
                'successful' => $response->successful()
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['choices'][0]['message']['content'])) {
                    $content = $data['choices'][0]['message']['content'];
                    Log::info('ChatbotService: AI response extracted', [
                        'length' => strlen($content)
                    ]);
                    return $content;
                }
            } else {
                Log::error('ChatbotService: OpenAI API error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error('ChatbotService: Exception in AI call', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        }

        return null;
    }

    private function getFinancialContext(): string
    {
        $currentMonth = now()->format('F Y');
        
        $income = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
            
        $expenses = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
            
        $incomeCount = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();
            
        $expenseCount = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();
        
        $netSavings = $income - $expenses;
        $savingsRate = $income > 0 ? (($netSavings / $income) * 100) : 0;
        
        $context = "=== USER'S FINANCIAL DATA FOR {$currentMonth} ===\n\n";
        $context .= "CURRENT MONTH SUMMARY:\n";
        $context .= "• Total Income: ₦" . number_format($income, 2) . " ({$incomeCount} transactions)\n";
        $context .= "• Total Expenses: ₦" . number_format($expenses, 2) . " ({$expenseCount} transactions)\n";
        $context .= "• Net Savings: ₦" . number_format($netSavings, 2) . "\n";
        $context .= "• Savings Rate: " . round($savingsRate, 1) . "%\n";
        
        if ($expenses > $income && $income > 0) {
            $context .= "• ⚠️ STATUS: OVERSPENDING by ₦" . number_format($expenses - $income, 2) . "\n";
        }
        
        $context .= "\n";
        
        // Category breakdown
        $categories = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->orderBy('total', 'desc')
            ->get();
            
        if ($categories->isNotEmpty()) {
            $context .= "SPENDING BY CATEGORY:\n";
            foreach ($categories as $cat) {
                $context .= "• " . ucfirst($cat->category) . ": ₦" . number_format($cat->total, 2) . " ({$cat->count} transactions)\n";
            }
            $context .= "\n";
        }
        
        // Budgets
        $budgets = Budget::where('user_id', $this->user->id)
            ->where('end_date', '>=', now())
            ->get();
            
        if ($budgets->isNotEmpty()) {
            $context .= "ACTIVE BUDGETS:\n";
            foreach ($budgets as $budget) {
                $spent = $budget->getSpentAmount();
                $percentage = $budget->getPercentageUsed();
                $status = $percentage > 100 ? "🚨 EXCEEDED" : ($percentage > 90 ? "⚠️ CRITICAL" : "✅ OK");
                $context .= "• " . ucfirst($budget->category) . ": ₦" . number_format($spent, 2) . "/₦" . number_format($budget->amount, 2) . " (" . round($percentage, 1) . "%) {$status}\n";
            }
            $context .= "\n";
        }
        
        // Goals
        $goals = FinancialGoal::where('user_id', $this->user->id)
            ->where('status', 'active')
            ->get();
            
        if ($goals->isNotEmpty()) {
            $context .= "FINANCIAL GOALS:\n";
            foreach ($goals as $goal) {
                $progress = $goal->getProgressPercentage();
                $context .= "• {$goal->title}: ₦" . number_format($goal->current_amount, 2) . "/₦" . number_format($goal->target_amount, 2) . " (" . round($progress, 1) . "%)\n";
            }
        }
        
        $context .= "\n=== USE THIS DATA TO ANSWER THE USER'S QUESTION ===";
        
        return $context;
    }

    private function detectIntent(string $message): string
    {
        $message = strtolower($message);

        // Debt/worry queries
        if (preg_match('/debt|worry|worried|concern|afraid|scared|financial.*problem/', $message)) {
            return 'financial_advice';
        }
        
        // Advice/management queries
        if (preg_match('/advice|advise|manage.*income|help.*manage|how.*manage|financial.*advice|what.*do/', $message)) {
            return 'financial_advice';
        }
        
        // Income queries - SPECIFIC patterns first
        if (preg_match('/how much.*income|total income|my income|income.*month|how much.*make|how much.*earn/', $message)) {
            return 'income_query';
        }
        
        // Overspending queries
        if (preg_match('/over.*spend|overspend|overspent|exceed|above budget|too much spend/', $message)) {
            return 'budget_status';
        }
        
        // Goal queries
        if (preg_match('/goal|vacation|saving.*goal|need.*save|reach.*goal/', $message)) {
            return 'goal_progress';
        }
        
        // Food/category spending
        if (preg_match('/spend.*on (food|groceries|transport|rent|utilities)|how much.*(food|groceries|transport)/', $message)) {
            return 'expense_category';
        }
        
        // General spending summary
        if (preg_match('/how much.*spent|spending|expenses|spent this/', $message)) {
            return 'spending_summary';
        }
        
        // Budget status
        if (preg_match('/budget|remaining|left/', $message)) {
            return 'budget_status';
        }
        
        // Savings advice
        if (preg_match('/savings? advice|saving tip|how.*save|invest/', $message)) {
            return 'savings_advice';
        }
        
        // Tips
        if (preg_match('/tip|recommend/', $message)) {
            return 'financial_tip';
        }

        return 'general';
    }

    private function getIncomeInfo(): string
    {
        $income = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
            
        $count = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();
            
        return "💰 Your total income for " . now()->format('F Y') . " is ₦" . number_format($income, 2) . "\n\n" .
               "This is based on {$count} income transaction" . ($count != 1 ? 's' : '') . " this month.";
    }

    private function getSpendingSummary(): string
    {
        $expenses = Transaction::where('user_id', $this->user->id)
            ->expense()
            ->currentMonth()
            ->sum('amount');
            
        $income = Transaction::where('user_id', $this->user->id)
            ->income()
            ->currentMonth()
            ->sum('amount');
            
        return "📊 Spending Summary for " . now()->format('F Y') . ":\n\n" .
               "💰 Income: ₦" . number_format($income, 2) . "\n" .
               "💸 Expenses: ₦" . number_format($expenses, 2) . "\n" .
               "💵 Net: ₦" . number_format($income - $expenses, 2);
    }

    private function getBudgetStatus(): string
    {
        $budgets = Budget::where('user_id', $this->user->id)
            ->where('end_date', '>=', now())
            ->get();
            
        if ($budgets->isEmpty()) {
            return "You don't have any active budgets set up. Create one to track your spending!";
        }
        
        $response = "📊 Budget Status:\n\n";
        foreach ($budgets as $budget) {
            $spent = $budget->getSpentAmount();
            $percentage = $budget->getPercentageUsed();
            $status = $percentage > 100 ? "🚨" : ($percentage > 90 ? "⚠️" : "✅");
            $response .= "{$status} " . ucfirst($budget->category) . ": ₦" . number_format($spent, 2) . "/₦" . number_format($budget->amount, 2) . "\n";
        }
        
        return $response;
    }

    private function getFinancialAdvice(): string
    {
        // Get comprehensive financial overview
        $income = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
            
        $expenses = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
            
        $netSavings = $income - $expenses;
        $savingsRate = $income > 0 ? (($netSavings / $income) * 100) : 0;
        
        // Check budget status
        $budgets = Budget::where('user_id', $this->user->id)
            ->where('end_date', '>=', now())
            ->get();
            
        $hasOverspending = false;
        $overspentCategories = [];
        
        foreach ($budgets as $budget) {
            if ($budget->getPercentageUsed() > 100) {
                $hasOverspending = true;
                $overspentCategories[] = $budget->category;
            }
        }
        
        // Build personalized advice
        $response = "💡 Personalized Financial Advice:\n\n";
        $response .= "📊 Your Current Status:\n";
        $response .= "• Income: ₦" . number_format($income, 2) . "\n";
        $response .= "• Expenses: ₦" . number_format($expenses, 2) . "\n";
        $response .= "• Savings: ₦" . number_format($netSavings, 2) . " (" . round($savingsRate, 1) . "%)\n\n";
        
        // Debt risk assessment
        if ($expenses > $income) {
            $response .= "🚨 DEBT RISK WARNING:\n";
            $response .= "You're spending more than you earn! This leads to debt.\n\n";
            $response .= "Immediate Actions:\n";
            $response .= "1. Stop all non-essential spending NOW\n";
            $response .= "2. Review your expenses - find what to cut\n";
            $response .= "3. Look for ways to increase income\n";
            $response .= "4. Create strict budgets for each category\n\n";
        } elseif ($savingsRate < 10) {
            $response .= "⚠️ LOW SAVINGS WARNING:\n";
            $response .= "You're only saving " . round($savingsRate, 1) . "% of your income.\n\n";
            $response .= "Recommended Actions:\n";
            $response .= "1. Aim for at least 20% savings rate\n";
            $response .= "2. Use the 50/30/20 rule: 50% needs, 30% wants, 20% savings\n";
            $response .= "3. Automate savings - transfer to savings account immediately\n\n";
        } elseif ($savingsRate >= 20) {
            $response .= "✅ EXCELLENT SAVINGS:\n";
            $response .= "You're saving " . round($savingsRate, 1) . "% - Great job!\n\n";
            $response .= "Keep it up! Consider:\n";
            $response .= "1. Investing some savings for long-term growth\n";
            $response .= "2. Building an emergency fund (3-6 months expenses)\n";
            $response .= "3. Setting additional financial goals\n\n";
        }
        
        // Budget overspending advice
        if ($hasOverspending) {
            $response .= "📊 Budget Concerns:\n";
            $response .= "You've exceeded budgets in: " . implode(', ', $overspentCategories) . "\n";
            $response .= "• Review these categories carefully\n";
            $response .= "• Adjust budgets or reduce spending\n";
            $response .= "• Track every expense to stay aware\n\n";
        }
        
        // General advice based on situation
        $response .= "💪 Key Recommendations:\n";
        
        if ($income < 100000) {
            $response .= "• Focus on increasing income (side hustle, skills upgrade)\n";
        }
        
        $response .= "• Track EVERY expense - awareness is key\n";
        $response .= "• Build emergency fund (₦" . number_format($expenses * 3, 2) . " = 3 months)\n";
        $response .= "• Review spending weekly to stay on track\n";
        $response .= "• Use budgets to control spending in each category\n";
        
        return $response;
    }

    private function getSavingsAdvice(): string
    {
        $income = Transaction::where('user_id', $this->user->id)
            ->income()
            ->currentMonth()
            ->sum('amount');

        $expenses = Transaction::where('user_id', $this->user->id)
            ->expense()
            ->currentMonth()
            ->sum('amount');

        $savingsRate = $income > 0 ? ((($income - $expenses) / $income) * 100) : 0;
        $netSavings = $income - $expenses;

        $response = "💰 Savings Analysis:\n\n";
        $response .= "Current Savings Rate: " . round($savingsRate, 1) . "%\n";
        $response .= "Amount Saved This Month: ₦" . number_format($netSavings, 2) . "\n\n";

        if ($savingsRate >= 20) {
            $response .= "🎉 Excellent work! You're saving " . round($savingsRate, 1) . "% of your income.\n\n";
            $response .= "You're doing great! Financial experts recommend saving 20-30% of income, and you're right on track. ";
            $response .= "Consider investing some of your savings for long-term growth!";
        } elseif ($savingsRate >= 10) {
            $response .= "👍 Good job! You're saving " . round($savingsRate, 1) . "% of your income.\n\n";
            $response .= "That's a solid start! Try to increase to 20% or more:\n";
            $response .= "• Cut one small expense\n";
            $response .= "• Cook at home more\n";
            $response .= "• Cancel unused subscriptions";
        } elseif ($savingsRate > 0) {
            $response .= "⚠️ You're only saving " . round($savingsRate, 1) . "% of your income.\n\n";
            $response .= "Aim for at least 20%. Here's how:\n";
            $response .= "• Pay yourself first - save before spending\n";
            $response .= "• Use the 50/30/20 rule\n";
            $response .= "• Review and cut unnecessary expenses\n";
            $response .= "• Set up automatic transfers to savings";
        } else {
            $response .= "🚨 WARNING: You're not saving any money!\n\n";
            $response .= "This is critical. Start TODAY:\n";
            $response .= "1. Save even ₦1,000 - start the habit\n";
            $response .= "2. Cut ONE unnecessary expense\n";
            $response .= "3. Track where every naira goes\n";
            $response .= "4. Build to 20% savings rate gradually";
        }

        return $response;
    }

    private function getGoalProgress(): string
    {
        $goals = FinancialGoal::where('user_id', $this->user->id)
            ->where('status', 'active')
            ->get();
            
        if ($goals->isEmpty()) {
            return "🎯 You don't have any active financial goals.\n\nSetting goals is a great way to stay motivated! Would you like to create one?";
        }
        
        $response = "🎯 Your Financial Goals:\n\n";
        
        foreach ($goals as $goal) {
            $progress = $goal->getProgressPercentage();
            $remaining = $goal->getRemainingAmount();
            $daysLeft = now()->diffInDays($goal->target_date);
            
            // Calculate daily saving needed
            $dailySavingNeeded = $daysLeft > 0 ? $remaining / $daysLeft : $remaining;
            
            $response .= "📌 {$goal->title}\n";
            $response .= "   Current: ₦" . number_format($goal->current_amount, 2) . " / ₦" . number_format($goal->target_amount, 2) . "\n";
            $response .= "   Progress: " . round($progress, 1) . "%\n";
            $response .= "   Remaining: ₦" . number_format($remaining, 2) . "\n";
            $response .= "   Time Left: {$daysLeft} days\n";
            
            if ($remaining > 0 && $daysLeft > 0) {
                $response .= "   💡 Save ₦" . number_format($dailySavingNeeded, 2) . "/day to reach your goal!\n";
            } elseif ($progress >= 100) {
                $response .= "   🎉 Goal achieved!\n";
            }
            
            $response .= "\n";
        }
        
        return $response;
    }

    private function getFinancialTip(): string
    {
        $tips = [
            "💡 Track every expense - small leaks sink big ships!",
            "💡 Build an emergency fund covering 3-6 months of expenses.",
            "💡 Automate your savings - pay yourself first!",
        ];
        return $tips[array_rand($tips)];
    }

    private function suggestAddExpense(string $message): string
    {
        return "To add an expense, visit the Transactions page and click 'Add Transaction'.";
    }

    private function suggestAddIncome(string $message): string
    {
        return "To add income, visit the Transactions page and select 'Income' as the type.";
    }

    private function getCategoryBreakdown(string $message): string
    {
        // Extract category from message
        $categories = ['food', 'groceries', 'transport', 'rent', 'utilities', 'entertainment', 'shopping', 'health', 'education'];
        $category = null;
        
        foreach ($categories as $cat) {
            if (stripos($message, $cat) !== false) {
                $category = $cat;
                break;
            }
        }
        
        if (!$category) {
            return "Which category would you like to see? (food, groceries, transport, rent, utilities, entertainment, shopping, health, education)";
        }
        
        $spent = Transaction::where('user_id', $this->user->id)
            ->where('category', $category)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
            
        $count = Transaction::where('user_id', $this->user->id)
            ->where('category', $category)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();
            
        $average = $count > 0 ? $spent / $count : 0;
        
        $response = "💸 " . ucfirst($category) . " Spending for " . now()->format('F') . ":\n\n";
        $response .= "Total Spent: ₦" . number_format($spent, 2) . "\n";
        $response .= "Transactions: {$count}\n";
        $response .= "Average per Transaction: ₦" . number_format($average, 2) . "\n";
        
        // Check if there's a budget for this category
        $budget = Budget::where('user_id', $this->user->id)
            ->where('category', $category)
            ->where('end_date', '>=', now())
            ->first();
            
        if ($budget) {
            $percentage = $budget->getPercentageUsed();
            $remaining = $budget->getRemainingAmount();
            $response .= "\n📊 Budget Status:\n";
            $response .= "Budget: ₦" . number_format($budget->amount, 2) . "\n";
            $response .= "Remaining: ₦" . number_format($remaining, 2) . "\n";
            $response .= "Used: " . round($percentage, 1) . "%\n";
            
            if ($percentage > 90) {
                $response .= "⚠️ Warning: You're close to your budget limit!";
            }
        }
        
        return $response;
    }

    private function getDefaultResponse(): string
    {
        return "I'm here to help with your finances! You can ask me about:\n" .
               "• Your spending summary\n" .
               "• Budget status\n" .
               "• Income and expenses\n" .
               "• Savings advice\n" .
               "• Goal progress\n\n" .
               "What would you like to know?";
    }
}