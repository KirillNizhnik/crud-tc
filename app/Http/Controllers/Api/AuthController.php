<?php

namespace App\Http\Controllers\Api;

use App\Data\Auth\LoginData;
use App\Data\Auth\RefreshTokenData;
use App\Data\Auth\RegisterData;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Facades\JWTAuth;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\StrictValidAt;
use Lcobucci\Clock\SystemClock;
use DateTimeImmutable;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: '/auth/register',
        description: 'Create a new user account and return JWT access token and refresh token',
        summary: 'Register a new user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123')
                ]
            )
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'User registered successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'user', type: 'object'),
                        new OA\Property(property: 'access_token', description: 'JWT access token', type: 'string'),
                        new OA\Property(property: 'refresh_token', description: 'JWT refresh token', type: 'string'),
                        new OA\Property(property: 'token_type', type: 'string', example: 'jwt'),
                        new OA\Property(property: 'expires_in', description: 'Seconds until token expires', type: 'integer', example: 3600)
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error'
            )
        ]
    )]
    public function register(Request $request)
    {
        $data = RegisterData::from($request);

        $user = User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => Hash::make($data->password),
        ]);

        // Generate JWT tokens
        $accessToken = JWTAuth::fromUser($user);
        $refreshToken = $this->createRefreshToken($user);

        return response()->json([
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'jwt',
            'expires_in' => config('jwt.ttl') * 60 // Convert minutes to seconds
        ], 201);
    }

    #[OA\Post(
        path: '/auth/login',
        description: 'Authenticate user and return JWT access token and refresh token',
        summary: 'Login user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123')
                ]
            )
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'user', type: 'object'),
                        new OA\Property(property: 'access_token', description: 'JWT access token', type: 'string'),
                        new OA\Property(property: 'refresh_token', description: 'JWT refresh token', type: 'string'),
                        new OA\Property(property: 'token_type', type: 'string', example: 'jwt'),
                        new OA\Property(property: 'expires_in', description: 'Seconds until token expires', type: 'integer', example: 3600)
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Invalid credentials'
            )
        ]
    )]
    public function login(Request $request)
    {
        $data = LoginData::from($request);

        if (!$token = JWTAuth::attempt(['email' => $data->email, 'password' => $data->password])) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = auth()->user();
        $refreshToken = $this->createRefreshToken($user);

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'refresh_token' => $refreshToken,
            'token_type' => 'jwt',
            'expires_in' => config('jwt.ttl') * 60
        ]);
    }

    #[OA\Post(
        path: '/auth/logout',
        description: 'Invalidate the current JWT access token',
        summary: 'Logout user',
        security: [['bearerAuth' => []]],
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logout successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Successfully logged out')
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            )
        ]
    )]
    public function logout()
    {

        JWTAuth::invalidate(JWTAuth::getToken());

        return response()->json([
            'message' => 'Successfully logged out'
        ]);
    }

    #[OA\Post(
        path: '/auth/refresh',
        description: 'Use refresh token to get a new JWT access token',
        summary: 'Refresh access token',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['refresh_token'],
                properties: [
                    new OA\Property(property: 'refresh_token', type: 'string', example: 'your_refresh_token_here')
                ]
            )
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Token refreshed successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'access_token', description: 'New JWT access token', type: 'string'),
                        new OA\Property(property: 'refresh_token', description: 'New JWT refresh token', type: 'string'),
                        new OA\Property(property: 'token_type', type: 'string', example: 'jwt'),
                        new OA\Property(property: 'expires_in', description: 'Seconds until token expires', type: 'integer', example: 3600)
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Invalid or expired refresh token'
            )
        ]
    )]
    public function refresh(Request $request)
    {
        $data = RefreshTokenData::from($request);

        try {
            // Parse and validate the refresh token with separate secret
            $token = $this->parseRefreshToken($data->refresh_token);

            // Check if it's a refresh token
            if ($token->claims()->get('type') !== 'refresh') {
                throw new \Exception('Invalid token type');
            }

            // Get the user from the token's subject claim
            $userId = $token->claims()->get('sub');
            $user = User::find($userId);

            if (!$user) {
                throw new \Exception('User not found');
            }

            // Generate new token pair
            $accessToken = JWTAuth::fromUser($user);
            $refreshToken = $this->createRefreshToken($user);

            return response()->json([
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_type' => 'jwt',
                'expires_in' => config('jwt.ttl') * 60
            ]);
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'refresh_token' => ['Invalid or expired refresh token: ' . $e->getMessage()],
            ]);
        }
    }

    #[OA\Get(
        path: '/auth/user',
        description: 'Returns the currently authenticated user information',
        summary: 'Get authenticated user',
        security: [['bearerAuth' => []]],
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User data retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'user', type: 'object')
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            )
        ]
    )]
    public function user()
    {

        return response()->json([
            'user' => auth()->user()
        ]);
    }

    /**
     * Create a refresh token for the given user using separate secret
     */
    private function createRefreshToken(User $user)
    {
        $refreshSecret = config('jwt.refresh_secret', config('jwt.secret'));
        $config = Configuration::forSymmetricSigner(
            new Sha256(),
            InMemory::plainText($refreshSecret)
        );

        $now = new DateTimeImmutable();
        $expiresAt = $now->modify('+' . config('jwt.refresh_ttl', 20160) . ' minutes');

        $token = $config->builder()
            ->issuedBy(request()->url())
            ->identifiedBy(bin2hex(random_bytes(16)))
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($expiresAt)
            ->relatedTo((string)$user->id)
            ->withClaim('prv', hash('sha256', get_class($user)))
            ->withClaim('type', 'refresh')
            ->withClaim('ttl', config('jwt.refresh_ttl', 20160))
            ->getToken($config->signer(), $config->signingKey());

        return $token->toString();
    }

    /**
     * Parse and validate refresh token using separate secret
     */
    private function parseRefreshToken(string $tokenString)
    {
        $refreshSecret = config('jwt.refresh_secret', config('jwt.secret'));
        $signer = new Sha256();
        $key = InMemory::plainText($refreshSecret);

        $config = Configuration::forSymmetricSigner($signer, $key);

        try {
            // Parse the token string into a token object
            $token = $config->parser()->parse($tokenString);
        } catch (\Lcobucci\JWT\Exception $e) {
            throw new \Exception('Could not parse token: ' . $e->getMessage());
        }

        // Create validation constraints
        $clock = SystemClock::fromSystemTimezone();
        $constraints = [
            new SignedWith($signer, $key),
            new StrictValidAt($clock)
        ];

        // Validate the token
        if (!$config->validator()->validate($token, ...$constraints)) {
            throw new \Exception('Token validation failed');
        }

        return $token;
    }
}
