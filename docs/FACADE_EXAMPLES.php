<?php

/**
 * Aegis Facade Usage Examples
 * 
 * This file demonstrates all available methods in the Aegis facade.
 * Copy and adapt these examples to your application.
 */

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Aegis\\Facades\Aegis;

// ============================================================================
// 1. INPUT SANITIZATION
// ============================================================================

// Sanitize a string
$cleanString = Aegis::sanitize('<script>alert("xss")</script>Hello <b>World</b>');
// Result: "Hello <b>World</b>" (script removed, <b> allowed)

// Sanitize an array
$cleanArray = Aegis::sanitize([
    'name' => '<b>John Doe</b>',
    'bio' => 'Developer<script>alert("xss")</script>',
    'meta' => [
        'title' => '<iframe>Bad</iframe>Title',
    ],
]);
// Result: ['name' => '<b>John Doe</b>', 'bio' => 'Developer', 'meta' => ['title' => 'Title']]

// Sanitize entire request
Route::post('/posts', function (Request $request) {
    Aegis::sanitize($request);
    
    // Now $request->all() contains sanitized data
    Post::create($request->all());
});

// Custom sanitization options
$custom = Aegis::sanitize($input, [
    'exclude_keys' => ['raw_html', 'signature'],
    'strict_mode' => true,
]);

// ============================================================================
// 2. SECURITY HEADERS
// ============================================================================

// Apply all security headers to a response
Route::get('/api/data', function () {
    $response = response()->json(['data' => 'value']);
    return Aegis::applyHeaders($response);
    // Adds: HSTS, CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy
});

// Override specific headers
Route::get('/embed', function () {
    $response = response()->view('embed');
    
    return Aegis::applyHeaders($response, [
        'frame_options' => 'SAMEORIGIN',  // Allow framing from same origin
        'csp' => "default-src 'self'; script-src 'self' cdn.example.com",
    ]);
});

// In a controller
class DocumentController extends Controller
{
    public function download($id)
    {
        $pdf = PDF::loadView('invoice', ['id' => $id]);
        $response = $pdf->download('invoice.pdf');
        
        return Aegis::applyHeaders($response);
    }
}

// ============================================================================
// 3. BEHAVIOR SCORING (Requires Redis)
// ============================================================================

// Add score to an IP for suspicious activity
Route::post('/login', function (Request $request) {
    $credentials = $request->only('email', 'password');
    
    if (!Auth::attempt($credentials)) {
        // Add 10 points for failed login (configured in config/aegis.php)
        $score = Aegis::addBehaviorScore($request->ip(), 'failed_login');
        
        if ($score > 50) {
            Log::warning('Multiple failed logins', ['ip' => $request->ip(), 'score' => $score]);
        }
        
        return back()->withErrors(['email' => 'Invalid credentials']);
    }
    
    return redirect()->intended();
});

// Check if an IP is blocked
Route::get('/checkout', function (Request $request) {
    if (Aegis::isBlocked($request->ip())) {
        abort(403, 'Too many suspicious activities. Please contact support.');
    }
    
    return view('checkout');
});

// Reset score for an IP (e.g., after successful login)
Route::post('/login', function (Request $request) {
    if (Auth::attempt($request->only('email', 'password'))) {
        Aegis::resetBehaviorScore($request->ip());
        return redirect()->home();
    }
});

// In an event listener
class LoginFailedListener
{
    public function handle(LoginFailed $event)
    {
        $score = Aegis::addBehaviorScore(
            $event->request->ip(),
            'failed_login'
        );
        
        if ($score >= 100) {
            event(new IpBlocked($event->request->ip(), $score));
            Mail::to('security@example.com')->send(new SuspiciousActivityAlert($event));
        }
    }
}

// ============================================================================
// 4. TLS FINGERPRINTING (JA3/JA4)
// ============================================================================

// Log fingerprint from request
Route::middleware('web')->group(function () {
    Route::post('/sensitive-action', function (Request $request) {
        Aegis::logFingerprint($request);
        // Logs to 'security' channel: JA3, JA4, IP, user agent, path, method
        
        // Your logic here...
    });
});

// Extract fingerprint data
Route::post('/api/auth', function (Request $request) {
    $fingerprint = Aegis::extractFingerprint($request);
    
    // Returns: [
    //   'ja3' => 'hash',
    //   'ja4' => 'hash',
    //   'ip' => '192.168.1.1',
    //   'ua' => 'Mozilla/5.0...',
    //   'path' => 'api/auth',
    //   'method' => 'POST',
    // ]
    
    // Store fingerprint with session
    session(['fingerprint' => $fingerprint['ja3']]);
});

// Custom middleware for fingerprint validation
class ValidateFingerprintMiddleware
{
    public function handle($request, $next)
    {
        $fingerprint = Aegis::extractFingerprint($request);
        
        if ($this->isKnownThreat($fingerprint['ja3'])) {
            Log::warning('Known threat fingerprint', $fingerprint);
            return response('Access denied', 403);
        }
        
        return $next($request);
    }
    
    private function isKnownThreat($ja3)
    {
        return Cache::has("threat:ja3:{$ja3}");
    }
}

// ============================================================================
// 5. IP REPUTATION (AbuseIPDB Integration)
// ============================================================================

// Get abuse confidence score for an IP
Route::post('/signup', function (Request $request) {
    $score = Aegis::ipScore($request->ip());
    
    if ($score !== null && $score > 90) {
        Log::warning('High-risk IP signup attempt', [
            'ip' => $request->ip(),
            'score' => $score,
        ]);
        
        // Optional: Block registration
        abort(403, 'Registration from this IP is not allowed');
    }
    
    User::create($request->validated());
});

// Check if IP should be blocked
Route::middleware('web')->group(function () {
    Route::get('/admin/{any}', function () {
        if (Aegis::shouldBlockIp(request()->ip())) {
            abort(403, 'Access denied due to IP reputation');
        }
        
        return view('admin.dashboard');
    })->where('any', '.*');
});

// Bulk IP checking in Artisan command
class ScanSuspiciousIpsCommand extends Command
{
    public function handle()
    {
        $suspiciousIps = DB::table('access_logs')
            ->where('created_at', '>', now()->subDay())
            ->distinct('ip_address')
            ->pluck('ip_address');
        
        foreach ($suspiciousIps as $ip) {
            $score = Aegis::ipScore($ip);
            
            if ($score && $score > 80) {
                $this->warn("High-risk IP: {$ip} (score: {$score})");
                Firewall::block($ip);
            }
        }
    }
}

// ============================================================================
// 6. SECURITY TOKENS
// ============================================================================

// Create a token for API authentication
Route::post('/api/tokens', function (Request $request) {
    $user = Auth::user();
    $token = Aegis::createToken($user);
    
    // IMPORTANT: Store $token securely - it's not retrievable later
    return response()->json([
        'token' => $token,
        'message' => 'Save this token - it will not be shown again',
    ]);
});

// Validate a token
Route::middleware('api')->post('/api/protected', function (Request $request) {
    $token = $request->bearerToken();
    $user = User::find($request->input('user_id'));
    
    $sessionToken = Aegis::validateToken($user, $token);
    
    if (!$sessionToken) {
        abort(401, 'Invalid or expired token');
    }
    
    // Token is valid - proceed
    return response()->json(['data' => 'Protected resource']);
});

// Revoke all tokens (logout from all devices)
Route::post('/logout-all', function () {
    $user = Auth::user();
    Aegis::revokeAllTokens($user);
    
    return response()->json(['message' => 'Logged out from all devices']);
});

// In a controller
class AuthController extends Controller
{
    public function createApiToken(Request $request)
    {
        $user = Auth::user();
        $token = Aegis::createToken($user);
        
        // Log token creation
        Log::info('API token created', [
            'user_id' => $user->id,
            'ip' => $request->ip(),
        ]);
        
        return view('api-token', ['token' => $token]);
    }
    
    public function revokeAllSessions()
    {
        $user = Auth::user();
        Aegis::revokeAllTokens($user);
        
        return redirect('/login')->with('status', 'All sessions terminated');
    }
}

// Custom API authentication guard
class ApiTokenGuard
{
    public function user($request)
    {
        $token = $request->bearerToken();
        
        if (!$token) {
            return null;
        }
        
        foreach (User::all() as $user) {
            $sessionToken = Aegis::validateToken($user, $token);
            
            if ($sessionToken) {
                return $user;
            }
        }
        
        return null;
    }
}

// ============================================================================
// 7. COMBINED USAGE EXAMPLES
// ============================================================================

// Secure file upload endpoint
Route::post('/files/upload', function (Request $request) {
    // 1. Check IP reputation
    if (Aegis::shouldBlockIp($request->ip())) {
        abort(403, 'Upload denied');
    }
    
    // 2. Sanitize metadata
    $metadata = Aegis::sanitize($request->only('title', 'description'));
    
    // 3. Log fingerprint
    Aegis::logFingerprint($request);
    
    // 4. Process upload
    $file = $request->file('upload');
    $path = $file->store('uploads');
    
    // 5. Return response with security headers
    $response = response()->json(['path' => $path]);
    return Aegis::applyHeaders($response);
});

// Secure admin panel
class AdminMiddleware
{
    public function handle($request, $next)
    {
        // Check IP reputation
        $ipScore = Aegis::ipScore($request->ip());
        if ($ipScore && $ipScore > 50) {
            Log::warning('Admin access from risky IP', [
                'ip' => $request->ip(),
                'score' => $ipScore,
                'user' => $request->user()?->email,
            ]);
        }
        
        // Check behavior score
        if (Aegis::isBlocked($request->ip())) {
            abort(403, 'Access temporarily restricted');
        }
        
        // Log fingerprint for audit
        Aegis::logFingerprint($request);
        
        return $next($request);
    }
}

// Job that uses Aegis
class ProcessUserInputJob implements ShouldQueue
{
    public function handle()
    {
        // Sanitize untrusted data before processing
        $cleanData = Aegis::sanitize($this->rawData);
        
        // Process...
        Database::insert($cleanData);
    }
}

// Event listener
class SecurityEventListener
{
    public function handle(SuspiciousActivityDetected $event)
    {
        $score = Aegis::addBehaviorScore($event->ip, 'suspicious_pattern');
        
        if ($score >= 100) {
            // Block IP and notify
            event(new IpBlocked($event->ip, $score));
            Mail::to('security@example.com')->send(new ThreatAlert($event));
        }
    }
}

