@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Edit Transaction</h1>

    <div class="bg-white rounded-lg shadow p-6">
        <form action="{{ route('transactions.update', $transaction) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                <div class="flex space-x-4">
                    <label class="flex items-center">
                        <input type="radio" 
                               name="type" 
                               value="income" 
                               class="mr-2" 
                               {{ $transaction->type === 'income' ? 'checked' : '' }}
                               required>
                        <span class="text-sm">Income</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" 
                               name="type" 
                               value="expense" 
                               class="mr-2" 
                               {{ $transaction->type === 'expense' ? 'checked' : '' }}
                               required>
                        <span class="text-sm">Expense</span>
                    </label>
                </div>
                @error('type')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount (₦)</label>
                <input type="number" 
                       name="amount" 
                       step="0.01" 
                       min="0" 
                       value="{{ old('amount', $transaction->amount) }}"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500" 
                       required>
                @error('amount')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                <select name="category" 
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500" 
                        required>
                    <option value="">Select category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" {{ $transaction->category === $category ? 'selected' : '' }}>
                            {{ ucfirst($category) }}
                        </option>
                    @endforeach
                </select>
                @error('category')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Description (Optional)</label>
                <textarea name="description" 
                          rows="3" 
                          class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">{{ old('description', $transaction->description) }}</textarea>
                @error('description')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                <input type="date" 
                       name="transaction_date" 
                       value="{{ old('transaction_date', $transaction->transaction_date->format('Y-m-d')) }}" 
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500" 
                       required>
                @error('transaction_date')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('transactions.index') }}" 
                   class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" 
                        class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg">
                    Update Transaction
                </button>
            </div>
        </form>
    </div>
</div>
@endsection