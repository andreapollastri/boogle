export type Health = 'online' | 'offline' | 'disabled';

export type Status = 'OPEN' | 'READ' | 'FIXED' | 'DONE';

export interface User {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
}

export interface NavProject {
    id: string;
    title: string;
    host: string | null;
    group: string | null;
    open: number;
    health: Health;
}

export interface SharedData {
    app: { name: string; version: string };
    auth: { user: User | null };
    flash: { success?: string; error?: string; status?: string };
    nav: { projects: NavProject[]; update_available: string | null } | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface GroupRef {
    id: string;
    title: string;
}

export interface ProjectHeader {
    id: string;
    title: string;
    url: string | null;
    host: string | null;
    health: Health;
    open: number;
    group: GroupRef | null;
    can_manage: boolean;
    /** The MCP server is on (BOOGLE_MCP_ENABLED). */
    mcp: boolean;
}

/** A personal access token and what it opens: everything, the MCP server, or the MCP server of one project. */
export interface ApiToken {
    id: number;
    name: string;
    access: 'full' | 'mcp' | 'project';
    project: string | null;
    created_at: string;
    last_used_at: string | null;
}

export interface ProjectCard {
    id: string;
    title: string;
    url: string | null;
    host: string | null;
    description: string | null;
    group: GroupRef | null;
    health: Health;
    is_offline: boolean;
    open_count: number;
    unresolved_count: number;
    total_exceptions: number;
    last_error_at: string | null;
}

export interface ExceptionRow {
    id: string;
    project_id: string;
    project?: string;
    issue_code?: string;
    exception?: string;
    error?: string;
    where?: string;
    status: Status;
    fingerprint?: string;
    is_outage: boolean;
    seen?: number;
    created_at: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    from: number | null;
    to: number | null;
    total: number;
    current_page: number;
    last_page: number;
    links: PaginationLink[];
}

export interface DailyActivity {
    date: string;
    total: number;
    outages: number;
}

export interface Frame {
    index: number;
    call: string | null;
    file: string | null;
    line: number | null;
    vendor: boolean;
}

export interface HttpSection {
    key: string;
    label: string;
    count: number | null;
    rows: [string, string][] | null;
    json: string | null;
    open: boolean;
}

export interface HttpContext {
    method: string | null;
    url: string | null;
    facts: { label: string; value: string; mono: boolean }[];
    flags: string[];
    sections: HttpSection[];
    other: string | null;
    hidden: string[];
}

export interface ExceptionDetail {
    id: string;
    issue_code: string | null;
    status: Status;
    exception: string | null;
    error: string | null;
    file: string | null;
    line: number | null;
    class: string | null;
    host: string | null;
    method: string | null;
    full_url: string | null;
    fingerprint: string | null;
    created_at: string;
    is_outage: boolean;
    outage: { recovered_at: string | null; duration: string | null; duration_seconds: number | null } | null;
    root: string | null;
    frames: Frame[];
    http: HttpContext | null;
    user: Record<string, string | number | boolean> | null;
    storage: Record<string, string | number | boolean> | null;
    additional: Record<string, unknown> | null;
    published_url: string | null;
    export: ExceptionExport;
}

export interface ExceptionExport {
    issue_code: string | null;
    project: string | null;
    exception: string | null;
    error: string | null;
    status: Status;
    created_at: string | null;
    host: string | null;
    file: string | null;
    line: number | null;
    class: string | null;
    method: string | null;
    full_url: string | null;
    http: Record<string, unknown> | null;
    executor: unknown[] | null;
    additional: Record<string, unknown> | null;
    user: Record<string, unknown> | null;
    storage: Record<string, unknown> | null;
}

export interface HistoryEvent {
    id: string;
    from: Status;
    to: Status;
    source: 'panel' | 'api' | 'bulk' | 'system' | 'view' | 'mcp';
    comment: string | null;
    user: string | null;
    created_at: string;
}

export interface Filters {
    status: 'ALL' | Status;
    search: string | null;
    date_from: string | null;
    date_to: string | null;
    kind: 'all' | 'outage' | 'bug' | 'group';
    grouped: boolean;
    fingerprint: string | null;
}
