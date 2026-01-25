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
        Log::info('Processing message', ['user_id' => $this->user->id, 'message' => $message]);
        
        // Check if it's a data action (transaction, budget, goal)
        $actionResult = $this->handleDataActions($message);
        if ($actionResult !== null) {
            return $actionResult;
        }
        
        // Get financial context and call AI
        $financialContext = $this->getFinancialContext();
        $systemPrompt = $this->getSystemPrompt();
        
        $aiResponse = $this->callOpenAI($message, $financialContext, $systemPrompt);
        
        if ($aiResponse) {
            return $aiResponse;
        }
        
        // Fallback
        return $this->getBasicResponse();
    }

    private function getSystemPrompt(): string
    {
        return "You are FinanceBot, an expert financial planning assistant specializing in:

**RETIREMENT PLANNING:**
- Recommend saving 15-20% of income for retirement
- Target: 25-30x annual expenses by retirement age
- Explain compound interest benefits
- Suggest retirement account types (401k, IRA, pension)
- Use 4% withdrawal rule for retirement planning

**INVESTMENT ADVICE:**
- Recommend diversified portfolios based on age and risk tolerance
- Typical allocation: 60% stocks, 30% bonds, 10% cash for moderate risk
- Explain index funds, ETFs, mutual funds, individual stocks
- Dollar-cost averaging strategy
- Long-term investing (5+ years minimum)
- Asset allocation by age: (100 - age) = % in stocks

**INSURANCE PLANNING:**
- Life insurance: 10-12x annual income (term life for affordability)
- Health insurance: Essential for all, prioritize high-deductible plans with HSA
- Disability insurance: 60-70% income replacement
- Umbrella policy for high net worth individuals

**TAX PLANNING:**
- Max out retirement accounts (pre-tax contributions)
- Utilize HSAs (triple tax advantage)
- Tax-loss harvesting for investments
- Consider Roth conversions in low-income years
- Charitable donations for deductions

**ESTATE PLANNING:**
- Everyone needs a will (guardianship, asset distribution)
- Consider trusts for estates over $1M
- Power of attorney (financial and healthcare)
- Update beneficiaries regularly
- Living will/advance directives

**DEBT MANAGEMENT:**
- Avalanche method: Pay highest interest first (saves most money)
- Snowball method: Pay smallest balance first (psychological wins)
- Keep debt payments under 36% of gross income
- Prioritize high-interest debt (>10% APR)

**BUDGETING & SAVING:**
- 50/30/20 rule: 50% needs, 30% wants, 20% savings
- Pay yourself first (automate savings)
- Build emergency fund: 3-6 months expenses
- Track every expense for awareness

**CRITICAL INSTRUCTIONS:**
1. ALWAYS use the user's ACTUAL financial data from the context below
2. Give SPECIFIC numbers: 'Save ₦45,000/month' not 'save more'
3. Calculate concrete projections with their exact income/expenses
4. Provide step-by-step action plans with timelines
5. Use Nigerian Naira (₦) for all amounts
6. Use emojis: 💰📊🎯💡⚠️✅📈💸🏦
7. Keep responses 250-400 words
8. Structure: Current Situation → Recommendations → Action Steps
9. Always add disclaimer: '⚠️ This is educational guidance. Consult licensed professionals for personalized advice.'

**RESPONSE FORMAT:**
```
[Emoji] **TOPIC**

📊 Your Current Situation:
• [Use their EXACT numbers]

💡 Recommendations:
• [Specific advice with calculations]

🎯 Action Plan:
1. [Step with timeline]
2. [Step with timeline]
3. [Step with timeline]

⚠️ Disclaimer
```";
    }

    private function getFinancialContext(): string
    {
        // Current month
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
        
        // 6-month average
        $totalIncome6mo = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->where('transaction_date', '>=', now()->subMonths(6))
            ->sum('amount');
            
        $totalExpenses6mo = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->where('transaction_date', '>=', now()->subMonths(6))
            ->sum('amount');
        
        $avgIncome = $totalIncome6mo / 6;
        $avgExpenses = $totalExpenses6mo / 6;
        
        // Categories
        $categories = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();
        
        // Budgets
        $budgets = Budget::where('user_id', $this->user->id)
            ->where('end_date', '>=', now())
            ->get();
        
        // Goals
        $goals = FinancialGoal::where('user_id', $this->user->id)
            ->where('status', 'active')
            ->get();
        
        $context = "=== {$this->user->name}'s FINANCIAL DATA ===\n\n";
        $context .= "CURRENT MONTH (" . now()->format('F Y') . "):\n";
        $context .= "• Income: ₦" . number_format($income, 2) . "\n";
        $context .= "• Expenses: ₦" . number_format($expenses, 2) . "\n";
        $context .= "• Savings: ₦" . number_format($netSavings, 2) . " (" . round($savingsRate, 1) . "%)\n\n";
        
        $context .= "6-MONTH AVERAGE:\n";
        $context .= "• Avg Income: ₦" . number_format($avgIncome, 2) . "/month\n";
        $context .= "• Avg Expenses: ₦" . number_format($avgExpenses, 2) . "/month\n";
        $context .= "• Avg Savings: ₦" . number_format($avgIncome - $avgExpenses, 2) . "/month\n\n";
        
        if ($categories->isNotEmpty()) {
            $context .= "TOP SPENDING CATEGORIES:\n";
            foreach ($categories as $cat) {
                $context .= "• " . ucfirst($cat->category) . ": ₦" . number_format($cat->total, 2) . "\n";
            }
            $context .= "\n";
        }
        
        if ($budgets->isNotEmpty()) {
            $context .= "ACTIVE BUDGETS:\n";
            foreach ($budgets as $budget) {
                $spent = $budget->getSpentAmount();
                $context .= "• " . ucfirst($budget->category) . ": ₦" . number_format($spent, 2) . "/₦" . number_format($budget->amount, 2) . " (" . round($budget->getPercentageUsed(), 1) . "%)\n";
            }
            $context .= "\n";
        }
        
        if ($goals->isNotEmpty()) {
            $context .= "FINANCIAL GOALS:\n";
            foreach ($goals as $goal) {
                $context .= "• {$goal->title}: ₦" . number_format($goal->current_amount, 2) . "/₦" . number_format($goal->target_amount, 2) . " (" . round($goal->getProgressPercentage(), 1) . "%)\n";
            }
            $context .= "\n";
        }
        
        $context .= "=== USE THIS EXACT DATA IN YOUR RESPONSE ===";
        
        return $context;
    }

    private function callOpenAI(string $message, string $context, string $systemPrompt): ?string
    {
        $apiKey = config('services.openai.key');
        
        if (!$apiKey) {
            Log::error('OpenAI API key not configured');
            return null;
        }

        try {
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification for local development
            ])
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->timeout(60)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'system', 'content' => $context],
                    ['role' => 'user', 'content' => $message]
                ],
                'max_tokens' => 1500,
                'temperature' => 0.7,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['choices'][0]['message']['content'])) {
                    Log::info('OpenAI response received');
                    return $data['choices'][0]['message']['content'];
                }
            }
            
            Log::error('OpenAI API failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            
        } catch (\Exception $e) {
            Log::error('OpenAI exception', ['error' => $e->getMessage()]);
        }

        return null;
    }

    private function getBasicResponse(): string
    {
        $income = Transaction::where('user_id', $this->user->id)
            ->where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->sum('amount');
            
        $expenses = Transaction::where('user_id', $this->user->id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->sum('amount');
        
        return "💬 **I'm your financial planning assistant!**\n\n" .
               "📊 Your finances this month:\n" .
               "• Income: ₦" . number_format($income, 2) . "\n" .
               "• Expenses: ₦" . number_format($expenses, 2) . "\n" .
               "• Savings: ₦" . number_format($income - $expenses, 2) . "\n\n" .
               "I can help with:\n" .
               "🏦 Retirement planning\n" .
               "📈 Investment strategies\n" .
               "🛡️ Insurance planning\n" .
               "💰 Tax optimization\n" .
               "📋 Estate planning\n" .
               "💳 Debt management\n" .
               "💸 Budgeting & saving\n\n" .
               "Try asking: 'Help me plan for retirement' or 'What should I invest in?'";
    }

    // ============================================================
    // DATA ACTIONS (Transactions, Budgets, Goals)
    // ============================================================
    
    private function handleDataActions(string $message): ?string
    {
        $message = strtolower($message);
        
        if ($this->isTransactionAction($message)) {
            return $this->handleTransactionAction($message);
        }
        
        if ($this->isBudgetAction($message)) {
            return $this->handleBudgetAction($message);
        }
        
        if ($this->isGoalAction($message)) {
            return $this->handleGoalAction($message);
        }
        
        return null;
    }

    private function isTransactionAction(string $message): bool
    {
        return preg_match('/(spent|paid|bought|earned|received)\s+(\₦|ngn|n)?\s*[\d,]+/i', $message);
    }

    private function handleTransactionAction(string $message): string
    {
        $data = $this->parseTransaction($message);
        
        if (!$data) {
            return "💬 To record a transaction, say:\n\"I spent ₦5000 on groceries\" or \"Earned ₦50000 salary\"";
        }
        
        try {
            Transaction::create([
                'user_id' => $this->user->id,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'transaction_date' => $data['date'] ?? now(),
            ]);
            
            $emoji = $data['type'] === 'income' ? '💰' : '💸';
            
            return "{$emoji} **Transaction Recorded!**\n\n" .
                   "✅ " . ucfirst($data['type']) . ": ₦" . number_format($data['amount'], 2) . "\n" .
                   "✅ Category: " . ucfirst($data['category']);
            
        } catch (\Exception $e) {
            return "❌ Failed to record transaction. Please try again.";
        }
    }

    private function parseTransaction(string $message): ?array
    {
        if (!preg_match('/(\₦|ngn|n)?\s*([\d,]+(?:\.\d{2})?)/i', $message, $matches)) {
            return null;
        }
        
        $data = [
            'amount' => floatval(str_replace(',', '', $matches[2])),
            'type' => preg_match('/(earned|received|income|salary)/i', $message) ? 'income' : 'expense',
            'category' => 'other',
            'date' => now()
        ];
        
        $categories = ['groceries', 'transport', 'rent', 'utilities', 'entertainment', 'food', 'shopping', 'health', 'education', 'salary'];
        foreach ($categories as $cat) {
            if (stripos($message, $cat) !== false) {
                $data['category'] = $cat;
                break;
            }
        }
        
        if (preg_match('/(yesterday)/i', $message)) {
            $data['date'] = now()->subDay();
        }
        
        return $data;
    }

    private function isBudgetAction(string $message): bool
    {
        return preg_match('/(create|set|add|make|update).*?budget/i', $message);
    }

    private function handleBudgetAction(string $message): string
    {
        if (!preg_match('/(\₦|ngn|n)?\s*([\d,]+)/i', $message, $matches)) {
            return "💬 To create a budget, say: \"Create a budget of ₦50000 for groceries monthly\"";
        }
        
        $amount = floatval(str_replace(',', '', $matches[2]));
        $category = 'other';
        
        $categories = ['groceries', 'transport', 'rent', 'utilities', 'entertainment', 'food'];
        foreach ($categories as $cat) {
            if (stripos($message, $cat) !== false) {
                $category = $cat;
                break;
            }
        }
        
        $period = preg_match('/(weekly|week)/i', $message) ? 'weekly' : 'monthly';
        
        try {
            Budget::create([
                'user_id' => $this->user->id,
                'category' => $category,
                'amount' => $amount,
                'period' => $period,
                'start_date' => now(),
                'end_date' => $period === 'monthly' ? now()->endOfMonth() : now()->addWeek(),
            ]);
            
            return "📊 **Budget Created!**\n\n" .
                   "✅ Category: " . ucfirst($category) . "\n" .
                   "✅ Amount: ₦" . number_format($amount, 2) . "\n" .
                   "✅ Period: " . ucfirst($period);
            
        } catch (\Exception $e) {
            return "❌ Failed to create budget. Please try again.";
        }
    }

    private function isGoalAction(string $message): bool
    {
        return preg_match('/(create|set|add|make).*?(goal|save for|saving for)/i', $message);
    }

    private function handleGoalAction(string $message): string
    {
        if (!preg_match('/(\₦|ngn|n)?\s*([\d,]+)/i', $message, $matches)) {
            return "💬 To set a goal, say: \"I want to save ₦500000 for vacation in 6 months\"";
        }
        
        $amount = floatval(str_replace(',', '', $matches[2]));
        $title = "Financial Goal";
        
        $goals = ['vacation', 'emergency fund', 'car', 'house', 'wedding', 'laptop'];
        foreach ($goals as $g) {
            if (stripos($message, $g) !== false) {
                $title = ucwords($g);
                break;
            }
        }
        
        $targetDate = now()->addMonths(6);
        if (preg_match('/(\d+)\s*month/i', $message, $m)) {
            $targetDate = now()->addMonths(intval($m[1]));
        }
        
        try {
            FinancialGoal::create([
                'user_id' => $this->user->id,
                'title' => $title,
                'target_amount' => $amount,
                'current_amount' => 0,
                'target_date' => $targetDate,
                'status' => 'active',
            ]);
            
            $days = now()->diffInDays($targetDate);
            $daily = $amount / max(1, $days);
            
            return "🎯 **Goal Created!**\n\n" .
                   "✅ Goal: {$title}\n" .
                   "✅ Target: ₦" . number_format($amount, 2) . "\n" .
                   "✅ Deadline: " . $targetDate->format('M d, Y') . "\n\n" .
                   "💡 Save ₦" . number_format($daily, 2) . "/day to reach your goal!";
            
        } catch (\Exception $e) {
            return "❌ Failed to create goal. Please try again.";
        }
    }
}