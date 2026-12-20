<?php

namespace App\Filters;

use App\Libraries\ActivityLog;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Logs every change (POST) made by staff in the super admin and school admin panels.
 * The success / error message shown to the user becomes the log details.
 */
class ActivityLogFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (strtoupper($request->getMethod()) !== 'POST') {
            return null;
        }
        $path = '/' . ltrim($request->getUri()->getPath(), '/');
        if (preg_match('#/(login|logout)$#', $path)) {
            return null;   // sign-in / out are logged by the auth controllers
        }
        if (preg_match('#/(staff-chat|staff/chat)/(send|m/\d+/(delete|undo))$#', $path)) {
            return null;   // chat messages have their own complete log (Staff Chat Log)
        }
        if (preg_match('#/check$#', $path)) {
            return null;   // dry runs (e.g. checking an import file) change nothing
        }
        if (! ActivityLog::actor()) {
            return null;
        }

        $details = session('success') ?? session('info') ?? null;
        $failed  = false;
        if (! $details && (session('error') || session('errors'))) {
            $failed  = true;
            $details = session('error') ?? implode(' ', (array) session('errors'));
        }
        if (! $details && str_contains((string) $response->getHeaderLine('Content-Type'), 'json')) {
            $json    = json_decode((string) $response->getBody(), true);
            $details = $json['message'] ?? $json['error'] ?? null;
            $failed  = isset($json['error']);
        }

        ActivityLog::write(ActivityLog::actionFor($path) . ($failed ? ' (not done)' : ''), $details);

        return null;
    }
}
