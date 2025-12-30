{{-- Create this file: resources/views/test-openai.blade.php --}}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>OpenAI Configuration Test</title>
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; padding: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 15px 0; }
        button { background: #007bff; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        button:disabled { background: #ccc; cursor: not-allowed; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
        h1 { color: #333; }
        h2 { color: #555; margin-top: 30px; }
        .status { font-size: 24px; margin-right: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 OpenAI Configuration Test</h1>
        
        <h2>Step 1: API Key Check</h2>
        @if(!$apiKey || empty($apiKey))
            <div class="error">
                <span class="status">❌</span>
                <strong>FAILED:</strong> No API key found in configuration
                <br><br>
                <strong>Fix:</strong>
                <ol>
                    <li>Open your <code>.env</code> file</li>
                    <li>Add this line: <code>OPENAI_API_KEY=sk-your-actual-key-here</code></li>
                    <li>Get your key from: <a href="https://platform.openai.com/api-keys" target="_blank">OpenAI API Keys</a></li>
                    <li>Run: <code>php artisan config:clear</code></li>
                    <li>Refresh this page</li>
                </ol>
            </div>
        @elseif($apiKey === 'your_openai_api_key_here')
            <div class="warning">
                <span class="status">⚠️</span>
                <strong>WARNING:</strong> Placeholder API key detected
                <br><br>
                Replace it with a real API key from OpenAI
            </div>
        @else
            <div class="success">
                <span class="status">✅</span>
                <strong>SUCCESS:</strong> API Key Found!
                <br>
                Prefix: <code>{{ substr($apiKey, 0, 10) }}...</code> ({{ strlen($apiKey) }} characters)
            </div>
        @endif

        @if($apiKey && $apiKey !== 'your_openai_api_key_here')
        <h2>Step 2: Test API Connection</h2>
        <button onclick="testConnection()" id="testBtn">🧪 Test OpenAI Connection</button>
        <div id="result"></div>
        @else
        <div class="info">
            <strong>ℹ️ Next Steps:</strong>
            <ol>
                <li>Go to <a href="https://platform.openai.com/api-keys" target="_blank">https://platform.openai.com/api-keys</a></li>
                <li>Create a new API key</li>
                <li>Add billing information if needed</li>
                <li>Copy the key to your .env file</li>
                <li>Run: <code>php artisan config:clear</code></li>
                <li>Refresh this page</li>
            </ol>
        </div>
        @endif

        <h2>Configuration Info</h2>
        <pre>API Key Length: {{ $apiKey ? strlen($apiKey) : 'N/A' }}
API Key Prefix: {{ $apiKey ? substr($apiKey, 0, 7) : 'N/A' }}
Config Path: config/services.php
ENV Path: .env
User: {{ Auth::user()->name }} (ID: {{ Auth::user()->id }})</pre>

        <h2>Quick Links</h2>
        <ul>
            <li><a href="{{ route('dashboard') }}">← Back to Dashboard</a></li>
            <li><a href="{{ route('chatbot.index') }}">Go to Chatbot</a></li>
            <li><a href="https://platform.openai.com/api-keys" target="_blank">OpenAI API Keys</a></li>
            <li><a href="https://platform.openai.com/account/billing" target="_blank">OpenAI Billing</a></li>
        </ul>
    </div>

    <script>
        async function testConnection() {
            const btn = document.getElementById('testBtn');
            const result = document.getElementById('result');
            
            btn.disabled = true;
            btn.textContent = '🔄 Testing...';
            result.innerHTML = '<div class="info">⏳ Connecting to OpenAI...</div>';
            
            try {
                const response = await fetch('/api/test-openai-connection', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    result.innerHTML = `
                        <div class="success">
                            <span class="status">✅</span>
                            <strong>SUCCESS!</strong> OpenAI API is working!
                            <br><br>
                            <strong>Response:</strong> ${data.message}
                            <br><br>
                            <strong>✨ Your chatbot is now AI-powered!</strong>
                            <br>
                            Try asking: "How much is my total income this month?"
                        </div>
                    `;
                } else {
                    result.innerHTML = `
                        <div class="error">
                            <span class="status">❌</span>
                            <strong>FAILED:</strong> ${data.error}
                            <br><br>
                            ${data.details ? `<pre>${data.details}</pre>` : ''}
                        </div>
                    `;
                }
            } catch (error) {
                result.innerHTML = `
                    <div class="error">
                        <span class="status">❌</span>
                        <strong>ERROR:</strong> ${error.message}
                    </div>
                `;
            } finally {
                btn.disabled = false;
                btn.textContent = '🧪 Test OpenAI Connection';
            }
        }
    </script>
</body>
</html>