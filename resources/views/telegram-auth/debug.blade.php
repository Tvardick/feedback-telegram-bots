@extends('telegram-auth.layout')

@section('title', 'Debug - Telegram Mini App')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h4 class="mb-0">🔍 Telegram Mini App Debug Information</h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Status:</strong> No authentication token or Telegram WebApp data found
                    </div>
                    
                    <h5>Request Data:</h5>
                    <pre class="bg-light p-3">{{ json_encode($request_data, JSON_PRETTY_PRINT) }}</pre>
                    
                    <h5>Headers:</h5>
                    <pre class="bg-light p-3">{{ json_encode($headers, JSON_PRETTY_PRINT) }}</pre>
                    
                    <h5>Telegram WebApp Status:</h5>
                    <div class="alert {{ $is_telegram_webapp ? 'alert-success' : 'alert-warning' }}">
                        <strong>Is Telegram WebApp:</strong> {{ $is_telegram_webapp ? 'Yes' : 'No' }}
                    </div>
                    
                    <h5>JavaScript Detection:</h5>
                    <div id="telegram-info" class="alert alert-secondary">
                        <div>Loading Telegram WebApp info...</div>
                    </div>
                    
                    <div class="mt-4">
                        <button class="btn btn-primary" onclick="checkTelegramData()">Check Telegram Data</button>
                        <button class="btn btn-success" onclick="generateTokenManually()">Generate Token Manually</button>
                        <button class="btn btn-info" onclick="testBootstrap()">Test Bootstrap Styles</button>
                    </div>
                    
                    <div id="bootstrap-test" class="mt-3" style="display: none;">
                        <h6>Bootstrap Test Results:</h6>
                        <div class="alert alert-info">This should be a blue alert</div>
                        <div class="row">
                            <div class="col-6">
                                <div class="card">
                                    <div class="card-body">Test card 1</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="card">
                                    <div class="card-body">Test card 2</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function checkTelegramData() {
    const info = document.getElementById('telegram-info');
    let html = '<h6>Telegram WebApp Detection Results:</h6>';
    
    // Check if Telegram WebApp is available
    if (window.Telegram && window.Telegram.WebApp) {
        html += `<div class="alert alert-success">✅ Telegram WebApp API available</div>`;
        
        const webapp = window.Telegram.WebApp;
        html += `<strong>WebApp Data:</strong><br>`;
        html += `<pre class="bg-light p-2 mt-2">${JSON.stringify({
            initData: webapp.initData,
            initDataUnsafe: webapp.initDataUnsafe,
            version: webapp.version,
            platform: webapp.platform,
            colorScheme: webapp.colorScheme,
            themeParams: webapp.themeParams,
            isExpanded: webapp.isExpanded,
            viewportHeight: webapp.viewportHeight,
            viewportStableHeight: webapp.viewportStableHeight
        }, null, 2)}</pre>`;
        
        if (webapp.initData) {
            html += `<div class="alert alert-info mt-3">
                <strong>InitData found:</strong><br>
                <code>${webapp.initData}</code>
            </div>`;
            
            // Try to parse user data
            if (webapp.initDataUnsafe && webapp.initDataUnsafe.user) {
                html += `<div class="alert alert-success mt-2">
                    <strong>User Data:</strong><br>
                    <code>ID: ${webapp.initDataUnsafe.user.id}</code><br>
                    <code>First Name: ${webapp.initDataUnsafe.user.first_name}</code><br>
                    <code>Username: ${webapp.initDataUnsafe.user.username || 'N/A'}</code>
                </div>`;
            }
        } else {
            html += `<div class="alert alert-warning mt-3">⚠️ No initData found</div>`;
        }
    } else {
        html += `<div class="alert alert-danger">❌ Telegram WebApp API not available</div>`;
    }
    
    info.innerHTML = html;
}

function generateTokenManually() {
    if (window.Telegram && window.Telegram.WebApp && window.Telegram.WebApp.initData) {
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('tgWebAppData', window.Telegram.WebApp.initData);
        currentUrl.pathname = '/telegram-auth';
        
        alert('Redirecting with Telegram data...');
        window.location.href = currentUrl.toString();
    } else {
        alert('No Telegram WebApp data available. Make sure you are opening this from a Telegram Mini App.');
    }
}

function testBootstrap() {
    const testDiv = document.getElementById('bootstrap-test');
    testDiv.style.display = testDiv.style.display === 'none' ? 'block' : 'none';
    
    // Test computed styles
    const testCard = testDiv.querySelector('.card');
    const testAlert = testDiv.querySelector('.alert');
    
    setTimeout(() => {
        if (testCard) {
            const cardStyles = window.getComputedStyle(testCard);
            console.log('Card styles:', {
                display: cardStyles.display,
                border: cardStyles.border,
                padding: cardStyles.padding,
                background: cardStyles.backgroundColor,
                borderRadius: cardStyles.borderRadius
            });
        }
        
        if (testAlert) {
            const alertStyles = window.getComputedStyle(testAlert);
            console.log('Alert styles:', {
                display: alertStyles.display,
                padding: alertStyles.padding,
                background: alertStyles.backgroundColor,
                border: alertStyles.border
            });
        }
    }, 100);
}

// Auto-check on page load
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(checkTelegramData, 1000);
});
</script>
@endsection