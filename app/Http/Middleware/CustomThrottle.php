<?php

namespace App\Http\Middleware;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Middleware\ThrottleRequests;

class CustomThrottle extends ThrottleRequests
{
    /**
     * This Laravel version has no buildResponse() to override — the 429
     * response originates from buildException() as a thrown exception
     * instead. Wrapping our response in HttpResponseException is the
     * supported way to short-circuit that with a custom response.
     */
    protected function buildException($request, $key, $maxAttempts, $responseCallback = null)
    {
        if ($request->expectsJson() || $request->is('chat/*')) {
            $retryAfter = $this->getTimeUntilNextRetry($key);

            return new HttpResponseException(response()->json([
                'error'       => 'too_many_requests',
                'message'     => 'Terlalu banyak permintaan. Silakan tunggu sebentar.',
                'message_en'  => 'Too many requests. Please wait a moment.',
                'retry_after' => $retryAfter,
            ], 429));
        }

        return parent::buildException($request, $key, $maxAttempts, $responseCallback);
    }
}
