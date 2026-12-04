<?php

namespace App\Http\Middleware;

use App\Support\PhoneHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizePhoneInputs
{
    /**
     * Automatically combine submitted country_codes[field] with the corresponding phone/mobile input
     * before request validation or controller handling runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $countryCodes = $request->input('country_codes');

        if (is_array($countryCodes) && ! empty($countryCodes)) {
            $merged = [];

            foreach ($countryCodes as $field => $dialCode) {
                if (! is_string($field) || ! is_string($dialCode) || ! $request->has($field)) {
                    continue;
                }

                $rawValue = $request->input($field);
                if (! is_string($rawValue) || trim($rawValue) === '') {
                    continue;
                }

                $normalized = PhoneHelper::normalize($rawValue, $dialCode);
                if ($normalized !== null) {
                    $merged[$field] = $normalized;
                }
            }

            if (! empty($merged)) {
                $request->merge($merged);
            }
        }

        return $next($request);
    }
}
