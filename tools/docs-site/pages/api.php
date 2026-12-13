<?php

return [
    'path' => '/docs/api/',
    'title' => 'Admin API',
    'description' => 'The Sanctum-protected admin API of Boogle: projects, groups and exceptions, status changes with notes, tokens, rate limits and the OpenAPI reference.',
    'lead' => 'Everything an administrator does with projects, groups and statuses, a script or a pipeline can do with a token — for example, marking an exception Fixed when its fix deploys.',
    'og' => ['title' => 'Boogle from {your pipeline}', 'kicker' => 'Docs · Connect'],
    'body' => function () { ?>

<h2>Tokens</h2>
<p>Create one from <strong>Profile → API tokens</strong>, with <em>Everything</em> as what it opens; it is shown once. Send it as a bearer token. The admin API answers administrators only: a member’s token gets <code>403</code>, and so does a token limited to the <a href="/docs/mcp/">MCP server</a>.</p>
<?= code("curl https://boogle.example.com/api/admin/projects \\\n  -H 'Authorization: Bearer 1|AbCdEf…' \\\n  -H 'Accept: application/json'") ?>

<h2>Endpoints</h2>
<?= table(['Method', 'Path', ''], [
    ['GET · POST', '<code>/api/admin/projects</code>', 'List (25 a page) and create projects'],
    ['GET · PATCH · DELETE', '<code>/api/admin/projects/{project}</code>', 'Read, update, delete a project'],
    ['GET · POST', '<code>/api/admin/groups</code>', 'List and create groups'],
    ['GET · PATCH · DELETE', '<code>/api/admin/groups/{group}</code>', 'Read, update, delete a group'],
    ['GET', '<code>/api/admin/exceptions</code>', 'Every project, filtered by <code>project_id</code> and <code>status</code> (50 a page)'],
    ['GET', '<code>/api/admin/projects/{project}/exceptions</code>', 'One project, filtered by <code>status</code>'],
    ['GET', '<code>/api/admin/projects/{project}/exceptions/{id}</code>', 'One exception, with its raw payload and its history'],
    ['PATCH', '<code>/api/admin/projects/{project}/exceptions/{id}/status</code>', 'Change the status, with an optional note'],
]) ?>
<?= code("curl -X PATCH https://boogle.example.com/api/admin/projects/\$PROJECT/exceptions/\$ID/status \\\n  -H \"Authorization: Bearer \$BOOGLE_TOKEN\" -H 'Content-Type: application/json' \\\n  -d '{\"status\":\"FIXED\",\"comment\":\"Deployed in release 2.3.1\"}'") ?>
<p>The change is recorded in the history of the exception as <em>API</em>, with the token’s user and the note.</p>

<h2>The reference</h2>
<p>The full reference — parameters, bodies, examples and answers — is a page of the panel at <code>/api/docs</code>, read from <code>public/openapi.json</code>, which you can also give to any OpenAPI tool.</p>
<?= shot('api-docs', 'The API reference in the panel: endpoints by tag, base URL, authentication, and each endpoint with its responses') ?>

<h2>Limits</h2>
<p>The admin API accepts 120 requests a minute per token, ingestion <code>BOOGLE_INGEST_PER_MINUTE</code> reports a minute per project key (600 by default). Past the limit the answer is <code>429</code>.</p>
<?php },
];
