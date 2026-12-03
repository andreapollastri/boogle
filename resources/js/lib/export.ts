/**
 * Plain-text exports of an exception: "Copy Markdown" and "Copy AI prompt", on the panel and
 * on the public share page.
 */
import type { ExceptionExport } from '@/types';

import { formatDateTime } from './format';

const LOCATION: [keyof ExceptionExport, string][] = [
    ['file', 'File'],
    ['line', 'Line'],
    ['class', 'Class'],
    ['method', 'Method'],
    ['full_url', 'URL'],
];

const json = (value: unknown) => '```json\n' + JSON.stringify(value, null, 2) + '\n```\n\n';

const isEmpty = (value: unknown) =>
    value === null || value === undefined || value === '' || (typeof value === 'object' && Object.keys(value as object).length === 0);

function frameLine(frame: unknown): string {
    if (typeof frame !== 'object' || frame === null) return String(frame);
    const f = frame as Record<string, string | number | undefined>;
    const call = f.function ? `${f.class ?? ''}${f.type ?? ''}${f.function}()` : '';
    const where = f.file ? `${f.file}:${f.line ?? ''}` : '[internal]';

    return call ? `${call} — ${where}` : where;
}

function context(d: ExceptionExport, additionalHeading: string): string {
    let out = '';
    const location = LOCATION.filter(([key]) => d[key] !== null && d[key] !== undefined && d[key] !== '');

    if (location.length) {
        out += '## Location\n\n';
        location.forEach(([key, label]) => (out += `- **${label}:** \`${d[key]}\`\n`));
        out += '\n';
    }
    if (Array.isArray(d.executor) && d.executor.length) {
        out += '## Stack Trace\n\n```\n' + d.executor.map(frameLine).join('\n') + '\n```\n\n';
    }

    const http = Object.fromEntries(Object.entries(d.http ?? {}).filter(([, v]) => !isEmpty(v)));
    if (!isEmpty(http)) out += '## HTTP\n\n' + json(http);
    if (!isEmpty(d.additional)) out += `## ${additionalHeading}\n\n` + json(d.additional);
    if (!isEmpty(d.user)) out += '## User (client)\n\n' + json(d.user);
    if (!isEmpty(d.storage)) out += '## Runtime\n\n' + json(d.storage);

    return out;
}

export function exceptionMarkdown(d: ExceptionExport): string {
    let md = `# Exception: ${d.exception || 'Unknown'}\n\n`;
    if (d.issue_code) md += `**Issue:** ${d.issue_code}  \n`;
    if (d.project) md += `**Project:** ${d.project}  \n`;
    if (d.error) md += `**Error:**\n\`\`\`\n${d.error}\n\`\`\`\n\n`;
    md += `**Date:** ${formatDateTime(d.created_at)}  \n**Status:** ${d.status}  \n`;
    if (d.host) md += `**Host:** ${d.host}  \n`;
    md += '\n';

    return md + context(d, 'Additional Data');
}

export function exceptionPrompt(d: ExceptionExport): string {
    let prompt =
        'You are an expert software engineer. I need you to investigate and help me resolve the following exception that occurred in my application.\n\n';
    prompt += 'Please analyze the error, identify the root cause, and provide a clear explanation and concrete fix.\n\n---\n\n';
    prompt += `## Exception\n\n**Type:** \`${d.exception || 'Unknown'}\`\n`;
    if (d.error) prompt += `**Message:**\n\`\`\`\n${d.error}\n\`\`\`\n`;
    prompt += `**Status:** ${d.status}  \n**Date:** ${formatDateTime(d.created_at)}  \n`;
    if (d.host) prompt += `**Host:** ${d.host}  \n`;

    const storage = d.storage as Record<string, string> | null;
    if (storage?.php || storage?.laravel) {
        prompt += `**Runtime:** PHP ${storage.php ?? '?'} · Laravel ${storage.laravel ?? '?'}  \n`;
    }
    prompt += '\n';
    prompt += context(d, 'Additional Context');
    prompt += '---\n\n## What I need from you\n\n';
    prompt += '1. **Root cause analysis** — explain why this exception is occurring\n';
    prompt += '2. **Step-by-step fix** — provide the code changes or configuration needed to resolve it\n';
    prompt += '3. **Prevention** — suggest how to prevent this type of error in the future\n';

    return prompt;
}
