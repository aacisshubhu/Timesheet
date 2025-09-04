<?php

namespace Wowdash\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $api_key = $request->input('api_key') ?: str_replace('Bearer ', '', $request->header('authorization'));

        if (is_null($api_key) || $api_key !== siteSettingsValue('api_key_hr')) {
            return response()->json(['message' => 'You are missing api_key on your request.'], 401);
        }
        return $next($request);
    }
}
