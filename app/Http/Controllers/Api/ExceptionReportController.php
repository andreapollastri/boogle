<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessException;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExceptionReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:64'],
            'token' => ['required', 'string', 'max:80'],
            'exception' => ['required', 'array'], // full client payload: http, user, executor, host, method, fullUrl, …
        ]);

        $project = Project::query()->where('key', $data['key'])->first();

        // Compared in constant time, so the response time says nothing about the token.
        if (! $project || ! hash_equals((string) $project->api_token, $data['token'])) {
            return response()->json(['error' => 'Invalid project credentials.'], 401);
        }

        ProcessException::dispatch($project, $data['exception']);

        return response()->json(['status' => 'ok']);
    }
}
