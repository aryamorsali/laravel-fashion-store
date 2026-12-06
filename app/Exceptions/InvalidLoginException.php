<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

class InvalidLoginException extends Exception
{
     public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => $this->getMessage(),
            ], $this->getCode() ?: 400);
        }
        return redirect()->route('auth.login-register.form')->withErrors(['id' => $this->getMessage()]);
    }
}
