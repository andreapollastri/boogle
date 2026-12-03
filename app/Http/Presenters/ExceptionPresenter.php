<?php

namespace App\Http\Presenters;

use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use App\Support\SourcePath;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Exceptions as the pages receive them: a row for the lists, everything for the detail page
 * and the public share page, with the privacy settings of config/boogle.php applied.
 */
final class ExceptionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function row(ExceptionRecord $exception, ?int $seen = null): array
    {
        $where = null;
        if ($exception->full_url) {
            $path = parse_url($exception->full_url, PHP_URL_PATH) ?: '/';
            $query = parse_url($exception->full_url, PHP_URL_QUERY);
            $where = trim(($exception->method ? $exception->method.' ' : '').$path.($query ? '?'.$query : ''));
        } elseif ($exception->file) {
            $where = Str::afterLast($exception->file, '/').($exception->line ? ':'.$exception->line : '');
        }

        return array_filter([
            'id' => $exception->id,
            'project_id' => $exception->project_id,
            'project' => $exception->relationLoaded('project') && $exception->project ? $exception->project->title : null,
            'issue_code' => $exception->issue_code,
            'exception' => $exception->exception,
            'error' => $exception->error,
            'where' => $where,
            'status' => $exception->status,
            'fingerprint' => $exception->fingerprint,
            'is_outage' => ExceptionRecord::isOutageExceptionType($exception->exception),
            'seen' => $seen,
            'created_at' => $exception->created_at?->toIso8601String(),
        ], fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(ExceptionRecord $exception, bool $public = false): array
    {
        $isOutage = ExceptionRecord::isOutageExceptionType($exception->exception);
        $frames = collect($exception->executor ?? [])
            ->map(fn ($frame) => is_array($frame) ? $frame : ['file' => (string) $frame])
            ->values();
        $root = SourcePath::root($frames->pluck('file')->push($exception->file));
        $additional = $exception->additional ?? [];

        $data = [
            'id' => $exception->id,
            'issue_code' => $exception->issue_code,
            'status' => $exception->status,
            'exception' => $exception->exception,
            'error' => $exception->error,
            'file' => SourcePath::relative($exception->file, $root),
            'line' => $exception->line,
            'class' => $exception->class !== $exception->exception ? $exception->class : null,
            'host' => $exception->host,
            'method' => $exception->method,
            'full_url' => $exception->full_url,
            'fingerprint' => $exception->fingerprint,
            'created_at' => $exception->created_at?->toIso8601String(),
            'is_outage' => $isOutage,
            'outage' => $isOutage ? [
                'recovered_at' => isset($additional['recovered_at']) ? Carbon::parse($additional['recovered_at'])->toIso8601String() : null,
                'duration' => $additional['offline_duration_human'] ?? null,
                'duration_seconds' => $additional['offline_duration_seconds'] ?? null,
            ] : null,
            'root' => $root,
            'frames' => $frames->map(fn (array $frame, int $index): array => [
                'index' => $index + 1,
                'call' => ! empty($frame['function'])
                    ? ($frame['class'] ?? '').($frame['type'] ?? '').$frame['function'].'()'
                    : null,
                'file' => SourcePath::relative($frame['file'] ?? null, $root),
                'line' => $frame['line'] ?? null,
                'vendor' => SourcePath::isVendor($frame['file'] ?? null, $root),
            ])->all(),
            'http' => self::http($exception),
            'user' => $public ? null : self::clean($exception->user),
            'storage' => self::clean($exception->storage),
            'additional' => $isOutage ? null : ($exception->additional ?: null),
            'published_url' => ! $public && $exception->publish_hash ? route('exceptions.public', $exception->publish_hash) : null,
        ];

        $data['export'] = self::export($exception, $data, $public);

        return $data;
    }

    /**
     * Every status change, oldest first (needs statusEvents.user).
     *
     * @return list<array<string, mixed>>
     */
    public static function history(ExceptionRecord $exception): array
    {
        return $exception->statusEvents->map(fn (ExceptionStatusEvent $event): array => [
            'id' => $event->id,
            'from' => $event->from_status,
            'to' => $event->to_status,
            'source' => $event->source ?? ExceptionStatusEvent::SOURCE_PANEL,
            'comment' => filled($event->comment) ? $event->comment : null,
            'user' => $event->user?->name,
            'created_at' => $event->created_at?->toIso8601String(),
        ])->values()->all();
    }

    /**
     * The request, as the client sent it (`http`), with the sections the privacy settings hide removed.
     *
     * @return array<string, mixed>|null
     */
    private static function http(ExceptionRecord $exception): ?array
    {
        $http = is_array($exception->http) ? $exception->http : [];
        $method = $http['method'] ?? $exception->method;
        $url = $http['url'] ?? $exception->full_url;

        if (! $url && $http === []) {
            return null;
        }

        $hidden = array_keys(array_filter([
            'headers' => ! config('boogle.ui.show_http_headers', true),
            'session' => ! config('boogle.ui.show_http_session', true),
        ]));
        $client = is_array($http['client'] ?? null) ? $http['client'] : [];

        $facts = array_filter([
            ['IP address', $http['ip'] ?? null, true],
            ['Browser', $client['browser'] ?? null, false],
            ['Operating system', $client['os'] ?? null, false],
            ['Content type', $http['content_type'] ?? null, true],
            ['Referer', $http['referer'] ?? null, true],
            ['User agent', $http['user_agent'] ?? null, true],
        ], fn (array $fact) => filled($fact[1]));

        $flags = array_keys(array_filter([
            'HTTPS' => $http['is_secure'] ?? null,
            'JSON' => $http['is_json'] ?? null,
            'Expects JSON' => $http['wants_json'] ?? null,
            'AJAX' => $http['is_ajax'] ?? null,
        ]));

        $sections = [];
        foreach (['query' => 'Query string', 'payload' => 'Payload', 'cookies' => 'Cookies', 'headers' => 'Headers', 'session' => 'Session'] as $key => $label) {
            if (empty($http[$key]) || in_array($key, $hidden, true)) {
                continue;
            }
            $value = $http[$key];
            $flat = is_array($value) && ! array_is_list($value) && collect($value)->every(fn ($v) => is_scalar($v) || $v === null);
            $sections[] = [
                'key' => $key,
                'label' => $label,
                'count' => is_array($value) ? count($value) : null,
                'rows' => $flat ? collect($value)->map(fn ($v, $k) => [(string) $k, is_bool($v) ? ($v ? 'true' : 'false') : ($v === null ? 'null' : (string) $v)])->values()->all() : null,
                'json' => $flat ? null : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'open' => in_array($key, ['query', 'payload'], true),
            ];
        }

        $known = ['url', 'method', 'ip', 'client', 'user_agent', 'content_type', 'referer', 'is_secure', 'is_json', 'wants_json', 'is_ajax', 'query', 'payload', 'cookies', 'headers', 'session'];
        $other = array_filter(array_diff_key($http, array_flip($known)), fn ($v) => $v !== null && $v !== [] && $v !== '');

        return [
            'method' => $method ? strtoupper((string) $method) : null,
            'url' => $url,
            'facts' => array_values(array_map(fn (array $fact) => ['label' => $fact[0], 'value' => is_scalar($fact[1]) ? (string) $fact[1] : json_encode($fact[1]), 'mono' => $fact[2]], $facts)),
            'flags' => $flags,
            'sections' => $sections,
            'other' => $other ? json_encode($other, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'hidden' => $hidden,
        ];
    }

    /**
     * What "Copy as Markdown" and "Copy AI prompt" put on the clipboard.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function export(ExceptionRecord $exception, array $data, bool $public): array
    {
        $http = is_array($exception->http) ? $exception->http : null;
        if ($http !== null) {
            if (! config('boogle.ui.show_http_headers', true)) {
                unset($http['headers']);
            }
            if (! config('boogle.ui.show_http_session', true)) {
                unset($http['session']);
            }
        }

        return [
            'issue_code' => $exception->issue_code,
            'project' => $exception->project?->title,
            'exception' => $exception->exception,
            'error' => $exception->error,
            'status' => $exception->status,
            'created_at' => $exception->created_at?->toIso8601String(),
            'host' => $exception->host,
            'file' => $exception->file,
            'line' => $exception->line,
            'class' => $data['class'],
            'method' => $exception->method,
            'full_url' => $exception->full_url,
            'http' => $http,
            'executor' => $exception->executor,
            'additional' => $exception->additional,
            'user' => $public ? null : $exception->user,
            'storage' => $exception->storage,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function clean(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $value = array_filter($value, fn ($v) => $v !== null && $v !== '');

        return $value === [] ? null : array_map(fn ($v) => is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $value);
    }
}
