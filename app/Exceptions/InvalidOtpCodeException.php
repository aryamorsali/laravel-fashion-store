<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Throwable;
use Override;

class InvalidOtpCodeException extends Exception
{
    protected $token;
    public function __construct(string $message, int $code, $token)
    {
        parent::__construct($message, $code);
        $this->token = $token;
    }
    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $this->getMessage(),
            ], $this->getCode() ?: 400);
        }
        return redirect()->route('auth.login-confirm.form', $this->token)->withErrors(['otp' => $this->getMessage()]);
    }
}
