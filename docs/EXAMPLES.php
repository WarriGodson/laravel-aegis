<?php

/**
 * Laravel Security Shield - Usage Examples
 * 
 * This file demonstrates all major features of the package.
 */

namespace App\Examples;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Event;
use Aegis\\Events\IpBlocked;
use Aegis\\Events\SuspiciousBehaviorDetected;
use Aegis\\Services\SuspiciousBehaviorService;
use App\Models\User;

// =============================================================================
// EXAMPLE 1: Basic Route Protection (Automatic)
// =============================================================================

// By default, all routes get automatic protection.
// No code changes needed!

Route::get('/protected', function () {
    return 'This route is automatically protected!';
});

// =============================================================================
// EXAMPLE 2: Manual Middleware Assignment
// =============================================================================

// Disable auto-middleware in .env: SECURITY_SHIELD_AUTO_MIDDLEWARE=false
// Then apply middleware manually:

Route::middleware(['shield.sanitize', 'shield.headers'])->group(function () {
    Route::post('/admin/settings', function (Request $request) {
        // Input is already sanitized
        $data = $request->all();
        return response()->json($data);
    });
});

// =============================================================================
// EXAMPLE 3: Advanced Session Tokens
// =============================================================================

// Add HasSecurityTokens trait to User model
// Enable in .env: SECURITY_SHIELD_TOKENS=true

Route::post('/api/login', function (Request $request) {
    // Authenticate user
    $user = User::where('email', $request->email)->first();
    
    if ($user && Hash::check($request->password, $user->password)) {
        // Create a security token
        $token = $user->createSecurityToken();
        
        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }
    
    return response()->json(['error' => 'Invalid credentials'], 401);
});

Route::middleware('auth:sanctum')->get('/api/profile', function (Request $request) {
    // Validate security token
    $plainToken = $request->bearerToken();
    $sessionToken = $request->user()->validateSecurityToken($plainToken);
    
    if (!$sessionToken) {
        return response()->json(['error' => 'Invalid token'], 401);
    }
    
    // Token is valid, metadata automatically updated
    return response()->json([
        'user' => $request->user(),
        'token_info' => [
            'last_used' => $sessionToken->last_used_at,
            'ip' => $sessionToken->ip_address,
            'user_agent' => $sessionToken->user_agent,
        ],
    ]);
});

Route::post('/api/logout', function (Request $request) {
    $request->user()->revokeAllSecurityTokens();
    return response()->json(['message' => 'Logged out from all devices']);
});

// =============================================================================
// EXAMPLE 4: Listening to Security Events
// =============================================================================

// In EventServiceProvider.php:

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        IpBlocked::class => [
            SendIpBlockedNotification::class,
        ],
        SuspiciousBehaviorDetected::class => [
            LogSuspiciousActivity::class,
        ],
    ];
}

// Create listener:

class SendIpBlockedNotification
{
    public function handle(IpBlocked $event)
    {
        // Send Slack notification
        Notification::route('slack', config('services.slack.security_webhook'))
            ->notify(new IpBlockedAlert($event));
        
        // Log to database
        SecurityEvent::create([
            'type' => 'ip_blocked',
            'ip_address' => $event->ip,
            'score' => $event->reputationScore,
            'user_agent' => $event->userAgent,
            'path' => $event->path,
            'method' => $event->method,
        ]);
    }
}

// =============================================================================
// EXAMPLE 5: Custom Behavior Scoring
// =============================================================================

// Add points for failed login attempts

use Aegis\\Services\SuspiciousBehaviorService;

class LoginController extends Controller
{
    protected SuspiciousBehaviorService $behaviorService;
    
    public function __construct(SuspiciousBehaviorService $behaviorService)
    {
        $this->behaviorService = $behaviorService;
    }
    
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');
        
        if (Auth::attempt($credentials)) {
            // Successful login - reset score
            $this->behaviorService->resetScore($request->ip());
            
            return redirect()->intended('/dashboard');
        }
        
        // Failed login - add points
        $newScore = $this->behaviorService->addScore($request->ip(), 'failed_login');
        
        Log::channel('security')->warning('Failed login attempt', [
            'ip' => $request->ip(),
            'email' => $request->email,
            'score' => $newScore,
        ]);
        
        return back()->withErrors(['email' => 'Invalid credentials']);
    }
}

// =============================================================================
// EXAMPLE 6: Checking IP Reputation Manually
// =============================================================================

use Aegis\\Services\IpReputationService;

Route::post('/admin/check-ip', function (Request $request, IpReputationService $ipService) {
    $ip = $request->input('ip');
    $score = $ipService->getScore($ip);
    
    return response()->json([
        'ip' => $ip,
        'score' => $score,
        'should_block' => $ipService->shouldBlock($score),
    ]);
})->middleware('auth:sanctum', 'can:check-ips');

// =============================================================================
// EXAMPLE 7: Custom Security Headers for Specific Routes
// =============================================================================

Route::get('/embed-friendly', function () {
    return view('embed-page');
})->middleware(function ($request, $next) {
    $response = $next($request);
    
    // Override X-Frame-Options for this route
    $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
    
    return $response;
});

// =============================================================================
// EXAMPLE 8: Excluding Routes from Sanitization
// =============================================================================

// In config/aegis.php:

return [
    'sanitize_input' => [
        'exclude_uris' => [
            'admin/wysiwyg/*',  // Rich text editor routes
            'api/webhooks/*',   // Webhook endpoints
        ],
    ],
];

// =============================================================================
// EXAMPLE 9: Monitoring Security Events
// =============================================================================

use Aegis\\Models\SecurityEvent;

Route::get('/admin/security-dashboard', function () {
    $recentEvents = SecurityEvent::orderBy('created_at', 'desc')
        ->take(100)
        ->get()
        ->groupBy('type');
    
    $topBlockedIps = SecurityEvent::where('type', 'ip_blocked')
        ->selectRaw('ip_address, count(*) as count')
        ->groupBy('ip_address')
        ->orderByDesc('count')
        ->take(10)
        ->get();
    
    return view('admin.security-dashboard', [
        'events' => $recentEvents,
        'top_ips' => $topBlockedIps,
    ]);
})->middleware('auth:sanctum', 'can:view-security');

// =============================================================================
// EXAMPLE 10: Testing Sanitization
// =============================================================================

Route::post('/test-sanitize', function (Request $request) {
    // Send malicious payload:
    // {"name": "<script>alert('xss')</script>John", "bio": "Hello <b>world</b>"}
    
    return response()->json([
        'original' => 'See request payload',
        'sanitized' => $request->all(),
        'notice' => 'Compare to see sanitization in action',
    ]);
});

// Test with curl:
// curl -X POST http://localhost:8000/test-sanitize \
//   -H "Content-Type: application/json" \
//   -d '{"name": "<script>alert(\"xss\")</script>John", "bio": "Hello <b>world</b>"}'

