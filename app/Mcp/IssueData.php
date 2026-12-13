<?php

namespace App\Mcp;

use App\Http\Presenters\ExceptionPresenter;
use App\Models\ExceptionRecord;
use App\Models\ExceptionStatusEvent;
use App\Support\SourcePath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Exceptions as an AI client receives them: the facts a fix needs (what broke, where, the frames
 * of the application, the request) and less personal data than the panel shows. The affected
 * user and the IP address leave Boogle only with BOOGLE_MCP_SHOW_USER, cookies and credentials
 * in headers never do, headers and session follow the panel's own settings, BOOGLE_MCP_REQUEST
 * decides how much of the request goes (everything, its shape, or nothing), and long values
 * are cut.
 */
final class IssueData
{
    private const MAX_FRAMES = 60;

    private const MAX_STRING = 2000;

    private const MAX_ITEMS = 60;

    /**
     * A row of a list, with the place in the source when there is one.
     *
     * @return array<string, mixed>
     */
    public static function row(ExceptionRecord $exception, ?int $seen = null): array
    {
        return ExceptionPresenter::row($exception, $seen) + array_filter([
            'file' => SourcePath::relative($exception->file, SourcePath::root([$exception->file])),
            'line' => $exception->line,
        ], fn ($value) => $value !== null);
    }

    /**
     * Everything about one exception.
     *
     * @return array<string, mixed>
     */
    public static function detail(ExceptionRecord $exception): array
    {
        $detail = ExceptionPresenter::detail($exception);
        $frames = self::frames($detail['frames']);
        $culprit = $frames->first(fn (array $frame): bool => ! $frame['vendor'] && isset($frame['file']));

        return array_filter([
            'id' => $detail['id'],
            'issue_code' => $detail['issue_code'],
            'project' => ['id' => $exception->project_id, 'title' => $exception->project?->title],
            'status' => $detail['status'],
            'exception' => $detail['exception'],
            'error' => self::cut($detail['error']),
            'file' => $detail['file'],
            'line' => $detail['line'],
            'class' => $detail['class'],
            'created_at' => $detail['created_at'],
            'fingerprint' => $detail['fingerprint'],
            'is_outage' => $detail['is_outage'],
            'outage' => $detail['outage'],
            'host' => $detail['host'],
            'deployed_at' => $detail['root'],
            'culprit' => $culprit ? array_intersect_key($culprit, array_flip(['file', 'line', 'inside'])) : null,
            'frames' => $frames->take(self::MAX_FRAMES)->all(),
            'frames_left_out' => max(0, $frames->count() - self::MAX_FRAMES) ?: null,
            'request' => self::request($exception),
            'user' => config('boogle.mcp.show_user', false) ? self::cut($detail['user']) : null,
            'runtime' => self::cut($detail['storage']),
            'additional' => self::cut($detail['additional']),
        ], fn ($value) => $value !== null && $value !== []);
    }

    /**
     * The frames of the trace, innermost first. PHP records for each frame where a call was made
     * (file and line) and what was called there: `calls`. The function that line belongs to is
     * the one the next frame called: `inside`.
     *
     * @param  list<array<string, mixed>>  $frames
     * @return Collection<int, array<string, mixed>>
     */
    private static function frames(array $frames): Collection
    {
        return collect($frames)->values()->map(fn (array $frame, int $index): array => array_filter([
            'file' => $frame['file'],
            'line' => $frame['line'],
            'inside' => $frames[$index + 1]['call'] ?? null,
            'calls' => $frame['call'],
            'vendor' => $frame['vendor'],
        ], fn ($value) => $value !== null));
    }

    /**
     * The request that failed, as much of it as BOOGLE_MCP_REQUEST lets out: `full` (what was
     * sent, to reproduce it), `shape` (the names of the fields and the kind of each value, no
     * value) or `none` (the method and the path).
     *
     * @return array<string, mixed>|null
     */
    public static function request(ExceptionRecord $exception): ?array
    {
        $http = is_array($exception->http) ? $exception->http : [];
        $method = $http['method'] ?? $exception->method;
        $url = $http['url'] ?? $exception->full_url;

        if (! $url && $http === []) {
            return null;
        }

        $mode = self::requestMode();
        $method = $method ? strtoupper((string) $method) : null;
        $path = $url ? (parse_url((string) $url, PHP_URL_PATH) ?: '/') : null;

        if ($mode === 'none') {
            return array_filter(['method' => $method, 'path' => $path]);
        }

        $client = is_array($http['client'] ?? null) ? $http['client'] : [];
        $showUser = (bool) config('boogle.mcp.show_user', false);
        $data = $mode === 'shape' ? self::shape(...) : self::cut(...);

        return array_filter([
            'method' => $method,
            'url' => $mode === 'shape' ? null : $url,
            'path' => $mode === 'shape' ? $path : null,
            'content_type' => $http['content_type'] ?? null,
            'ajax' => $http['is_ajax'] ?? null,
            'expects_json' => $http['wants_json'] ?? null,
            'browser' => $client['browser'] ?? null,
            'os' => $client['os'] ?? null,
            'query' => $data($http['query'] ?? null),
            'payload' => $data($http['payload'] ?? null),
            'headers' => config('boogle.ui.show_http_headers', true) ? $data(self::withoutCredentials($http['headers'] ?? null)) : null,
            'session' => config('boogle.ui.show_http_session', true) ? $data($http['session'] ?? null) : null,
            'ip' => $showUser ? ($http['ip'] ?? null) : null,
            'user_agent' => $showUser ? ($http['user_agent'] ?? null) : null,
            'referer' => $mode === 'shape' ? null : ($http['referer'] ?? null),
            'values' => $mode === 'shape' ? 'left out: only the names of the fields and the kind of each value' : null,
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');
    }

    public static function requestMode(): string
    {
        $mode = strtolower((string) config('boogle.mcp.request', 'full'));

        return in_array($mode, ['full', 'shape', 'none'], true) ? $mode : 'full';
    }

    /**
     * The names of the fields and the kind of each value, without the values.
     */
    public static function shape(mixed $value, int $depth = 0): mixed
    {
        if (! is_array($value)) {
            return match (true) {
                $value === null => null,
                is_bool($value) => 'boolean',
                is_int($value) => 'integer',
                is_float($value) => 'number',
                is_string($value) => 'string('.mb_strlen($value).')',
                default => get_debug_type($value),
            };
        }

        if ($depth >= 6) {
            return '[nested data left out]';
        }

        $shape = [];
        foreach (array_slice($value, 0, self::MAX_ITEMS, true) as $key => $item) {
            $shape[$key] = self::shape($item, $depth + 1);
        }

        return $shape;
    }

    /**
     * The same error over time: how many times, since when, and in which states.
     *
     * @return array{total: int, first_seen: ?string, last_seen: ?string, by_status: array<string, int>}
     */
    public static function occurrences(ExceptionRecord $exception): array
    {
        $rows = self::same($exception)
            ->selectRaw('status, COUNT(*) as total, MIN(created_at) as first_seen, MAX(created_at) as last_seen')
            ->groupBy('status')
            ->get();

        return [
            'total' => (int) $rows->sum('total'),
            'first_seen' => self::iso($rows->min('first_seen')),
            'last_seen' => self::iso($rows->max('last_seen')),
            'by_status' => $rows->mapWithKeys(fn ($row): array => [$row->status => (int) $row->total])->all(),
        ];
    }

    /**
     * The notes people left when they fixed or closed this same error before: the first place
     * to look when it comes back.
     *
     * @return list<array<string, mixed>>
     */
    public static function resolutions(ExceptionRecord $exception, int $limit = 5): array
    {
        return ExceptionStatusEvent::query()
            ->whereIn('exception_id', self::same($exception)->select('id'))
            ->whereIn('to_status', [ExceptionRecord::STATUS_FIXED, ExceptionRecord::STATUS_DONE])
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->with(['user:id,name', 'exception:id,issue_prefix,issue_number'])
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (ExceptionStatusEvent $event): array => self::event($event))
            ->all();
    }

    /**
     * A change of status, with the issue it belongs to.
     *
     * @return array<string, mixed>
     */
    public static function event(ExceptionStatusEvent $event): array
    {
        return array_filter([
            'issue_code' => $event->exception?->issue_code,
            'issue_id' => $event->exception_id,
            'from' => $event->from_status,
            'to' => $event->to_status,
            'by' => $event->user?->name,
            'source' => $event->source ?? ExceptionStatusEvent::SOURCE_PANEL,
            'note' => filled($event->comment) ? self::cut($event->comment) : null,
            'at' => $event->created_at?->toIso8601String(),
        ], fn ($value) => $value !== null);
    }

    /**
     * Every occurrence of the same error in the same project (the same fingerprint, or the same
     * class for the reports of old clients that have none).
     *
     * @return Builder<ExceptionRecord>
     */
    public static function same(ExceptionRecord $exception): Builder
    {
        $query = ExceptionRecord::query()->where('project_id', $exception->project_id);

        return $exception->fingerprint
            ? $query->where('fingerprint', $exception->fingerprint)
            : $query->where('exception', $exception->exception);
    }

    /**
     * Long strings cut and long lists shortened, at any depth: a payload of megabytes is of no
     * use to a model and costs its whole context.
     */
    public static function cut(mixed $value, int $depth = 0): mixed
    {
        if (is_string($value)) {
            return mb_strlen($value) > self::MAX_STRING
                ? mb_substr($value, 0, self::MAX_STRING).'… ['.(mb_strlen($value) - self::MAX_STRING).' more characters]'
                : $value;
        }

        if (! is_array($value)) {
            return $value;
        }

        if ($depth >= 6) {
            return '[nested data left out]';
        }

        $cut = [];
        foreach (array_slice($value, 0, self::MAX_ITEMS, true) as $key => $item) {
            $cut[$key] = self::cut($item, $depth + 1);
        }

        if (count($value) > self::MAX_ITEMS) {
            $cut['…'] = (count($value) - self::MAX_ITEMS).' more left out';
        }

        return $cut;
    }

    /**
     * Headers without the ones that are credentials, whatever the client sent.
     */
    private static function withoutCredentials(mixed $headers): mixed
    {
        if (! is_array($headers)) {
            return $headers;
        }

        return array_filter(
            $headers,
            fn ($name): bool => ! in_array(strtolower((string) $name), ['authorization', 'cookie', 'set-cookie', 'proxy-authorization', 'x-csrf-token', 'x-xsrf-token'], true),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private static function iso(mixed $value): ?string
    {
        return $value ? Carbon::parse($value)->toIso8601String() : null;
    }
}
