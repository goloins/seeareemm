<?php

include 'functions.php';

$useSampleData = true;

function money($value) {
    return '$' . number_format((float)$value, 2);
}

function hours($value) {
    return number_format((float)$value, 1) . 'h';
}

function status_label($status, $statuses) {
    return isset($statuses[$status]) ? $statuses[$status] : ucwords(str_replace('_', ' ', $status));
}

function needs_attention($status) {
    return $status !== 'completed' || $status === 'payment_pending';
}

function sort_jobs_for_dashboard($left, $right) {
    $priority = array(
        'payment_pending' => 0,
        'active' => 1,
        'inactive' => 2,
        'completed' => 3,
    );

    $leftPriority = isset($priority[$left['status']]) ? $priority[$left['status']] : 99;
    $rightPriority = isset($priority[$right['status']]) ? $priority[$right['status']] : 99;

    if ($leftPriority === $rightPriority) {
        return strcmp($left['name'], $right['name']);
    }

    return $leftPriority <=> $rightPriority;
}

$clients = array();

if ($useSampleData) {
    $clients = array(
        array(
            'id' => 1,
            'name' => 'Northwind Dental',
            'phone' => '(615) 555-1001',
            'email' => 'ops@northwinddental.test',
            'notes' => 'Prefers Friday updates.',
            'jobs' => array(
                array(
                    'id' => 101,
                    'name' => 'Website Refresh',
                    'status' => 'active',
                    'date_started' => '2026-03-01',
                    'notes' => 'Homepage and service pages in progress.',
                    'total_time_spent' => 14.5,
                    'total_payment_amount' => 1812.50,
                    'joblets' => array(
                        array(
                            'id' => 1001,
                            'name' => 'Wireframe Review',
                            'contact' => 'Dr. Kelly',
                            'date_of_joblet' => '2026-03-05',
                            'time_spent' => 2.5,
                            'rate' => 125,
                            'notes' => 'Approved revised homepage layout.'
                        ),
                        array(
                            'id' => 1002,
                            'name' => 'Content Collection',
                            'contact' => 'Amy',
                            'date_of_joblet' => '2026-03-11',
                            'time_spent' => 0,
                            'rate' => 125,
                            'notes' => 'Waiting on updated service descriptions.'
                        ),
                    ),
                ),
                array(
                    'id' => 102,
                    'name' => 'Hosting Invoice - March',
                    'status' => 'payment_pending',
                    'date_started' => '2026-03-10',
                    'notes' => 'Invoice sent, payment due net 15.',
                    'total_time_spent' => 1.0,
                    'total_payment_amount' => 180.00,
                    'joblets' => array(
                        array(
                            'id' => 1003,
                            'name' => 'Invoice Preparation',
                            'contact' => 'Billing',
                            'date_of_joblet' => '2026-03-10',
                            'time_spent' => 1.0,
                            'rate' => 180,
                            'notes' => 'Invoice emailed to accounting.'
                        ),
                    ),
                ),
                array(
                    'id' => 103,
                    'name' => 'Logo Cleanup',
                    'status' => 'completed',
                    'date_started' => '2026-02-14',
                    'notes' => 'Delivered final SVG set.',
                    'total_time_spent' => 3.0,
                    'total_payment_amount' => 450.00,
                    'joblets' => array(
                        array(
                            'id' => 1004,
                            'name' => 'Vector Cleanup',
                            'contact' => 'Amy',
                            'date_of_joblet' => '2026-02-16',
                            'time_spent' => 3.0,
                            'rate' => 150,
                            'notes' => 'Completed and archived.'
                        ),
                    ),
                ),
            ),
        ),
        array(
            'id' => 2,
            'name' => 'Atlas Property Group',
            'phone' => '(615) 555-2002',
            'email' => 'marketing@atlasproperty.test',
            'notes' => 'Likes itemized billing.',
            'jobs' => array(
                array(
                    'id' => 201,
                    'name' => 'Leasing Brochure Redesign',
                    'status' => 'active',
                    'date_started' => '2026-02-28',
                    'notes' => 'Final typography pass needed.',
                    'total_time_spent' => 9.5,
                    'total_payment_amount' => 1187.50,
                    'joblets' => array(
                        array(
                            'id' => 2001,
                            'name' => 'Photo Selection',
                            'contact' => 'Lena',
                            'date_of_joblet' => '2026-03-02',
                            'time_spent' => 2.0,
                            'rate' => 125,
                            'notes' => 'Selected 12 approved images.'
                        ),
                        array(
                            'id' => 2002,
                            'name' => 'Final Copy Edits',
                            'contact' => 'Lena',
                            'date_of_joblet' => '2026-03-15',
                            'time_spent' => 0,
                            'rate' => 125,
                            'notes' => 'Awaiting legal review.'
                        ),
                    ),
                ),
                array(
                    'id' => 202,
                    'name' => 'Spring Signage Package',
                    'status' => 'completed',
                    'date_started' => '2026-01-17',
                    'notes' => 'Printed and delivered.',
                    'total_time_spent' => 6.0,
                    'total_payment_amount' => 900.00,
                    'joblets' => array(
                        array(
                            'id' => 2003,
                            'name' => 'Print File Prep',
                            'contact' => 'Jules',
                            'date_of_joblet' => '2026-01-21',
                            'time_spent' => 6.0,
                            'rate' => 150,
                            'notes' => 'Completed without revisions.'
                        ),
                    ),
                ),
            ),
        ),
    );
} else {
    $result = $sql->query("SELECT id FROM clients ORDER BY name");

    while ($row = $result->fetch_assoc()) {
        $client = new Client((int)$row['id']);
        $jobRows = array();

        foreach ($client->getAllJobs() as $job) {
            $joblets = array_merge($job->getIncompleteJoblets(), $job->getCompletedJoblets());

            $jobletRows = array();
            foreach ($joblets as $joblet) {
                $jobletRows[] = array(
                    'id' => $joblet->id,
                    'name' => $joblet->name,
                    'contact' => $joblet->contact,
                    'date_of_joblet' => $joblet->date_of_joblet,
                    'time_spent' => $joblet->time_spent,
                    'rate' => $joblet->rate,
                    'notes' => $joblet->notes,
                );
            }

            $jobRows[] = array(
                'id' => $job->id,
                'name' => $job->name,
                'status' => $job->status,
                'date_started' => $job->date_started,
                'notes' => $job->notes,
                'total_time_spent' => $job->getTotalTimeSpent(),
                'total_payment_amount' => $job->getTotalPaymentAmount(),
                'joblets' => $jobletRows,
            );
        }

        usort($jobRows, 'sort_jobs_for_dashboard');

        $clients[] = array(
            'id' => $client->id,
            'name' => $client->name,
            'phone' => $client->phone,
            'email' => $client->email,
            'notes' => $client->notes,
            'jobs' => $jobRows,
        );
    }
}

$attentionJobs = array();

foreach ($clients as $client) {
    foreach ($client['jobs'] as $job) {
        if (needs_attention($job['status'])) {
            $attentionJobs[] = array(
                'client_id' => $client['id'],
                'client_name' => $client['name'],
                'job' => $job,
            );
        }
    }
}

usort($attentionJobs, function($left, $right) {
    return sort_jobs_for_dashboard($left['job'], $right['job']);
});

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seeareemm Dashboard</title>
    <style>
        :root {
            --bg: #f4efe6;
            --panel: #fffaf2;
            --panel-strong: #fff4dd;
            --ink: #1f2a2c;
            --muted: #667377;
            --line: #d9cfbf;
            --accent: #145a5a;
            --accent-soft: #d7ecec;
            --warning: #a3462b;
            --warning-soft: #fde7dc;
            --success: #2f6b3c;
            --success-soft: #e2f1e4;
            --shadow: 0 12px 30px rgba(39, 35, 28, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            color: var(--ink);
            background:
                radial-gradient(circle at top left, rgba(20, 90, 90, 0.08), transparent 26rem),
                linear-gradient(180deg, #fbf7f1 0%, var(--bg) 100%);
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .layout {
            display: grid;
            grid-template-columns: 280px minmax(0, 1fr);
            gap: 24px;
            min-height: 100vh;
            padding: 24px;
        }

        .sidebar,
        .panel {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
        }

        .sidebar {
            padding: 20px;
            position: sticky;
            top: 24px;
            height: fit-content;
        }

        .brand {
            margin-bottom: 18px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--line);
        }

        .brand h1 {
            margin: 0;
            font-size: 1.5rem;
            letter-spacing: 0.03em;
        }

        .brand p {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .client-list {
            display: grid;
            gap: 10px;
        }

        .client-link {
            display: block;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            transition: transform 0.15s ease, border-color 0.15s ease, background 0.15s ease;
        }

        .client-link:hover {
            transform: translateY(-1px);
            border-color: var(--accent);
            background: var(--accent-soft);
        }

        .client-link small {
            display: block;
            margin-top: 4px;
            color: var(--muted);
        }

        .content {
            display: grid;
            gap: 24px;
        }

        .hero {
            padding: 24px;
        }

        .hero h2 {
            margin: 0;
            font-size: 2rem;
        }

        .hero p {
            margin: 10px 0 0;
            color: var(--muted);
            max-width: 60ch;
        }

        .attention {
            padding: 24px;
        }

        .attention h3,
        .clients h3 {
            margin: 0 0 16px;
            font-size: 1.3rem;
        }

        .attention-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 14px;
        }

        .attention-card {
            display: block;
            padding: 16px;
            border: 1px solid #efc2ae;
            border-radius: 14px;
            background: var(--warning-soft);
        }

        .attention-card .meta,
        .job-meta,
        .joblet-meta,
        .client-meta {
            color: var(--muted);
            font-size: 0.95rem;
        }

        .clients {
            padding: 24px;
            display: grid;
            gap: 20px;
        }

        .client-section {
            scroll-margin-top: 24px;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 18px;
            background: #fffefa;
        }

        .client-header {
            margin-bottom: 14px;
        }

        .client-header h4 {
            margin: 0 0 6px;
            font-size: 1.3rem;
        }

        .job-item {
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
        }

        .job-item + .job-item {
            margin-top: 12px;
        }

        .job-item.attention-open {
            border-color: #efc2ae;
            background: #fffaf6;
        }

        details > summary {
            list-style: none;
            cursor: pointer;
        }

        details > summary::-webkit-details-marker {
            display: none;
        }

        .job-summary {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            align-items: start;
            padding: 16px;
        }

        .job-title-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .status-pill {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 999px;
            font-size: 0.8rem;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            font-weight: bold;
        }

        .status-active {
            background: var(--accent-soft);
            color: var(--accent);
        }

        .status-payment_pending {
            background: var(--warning-soft);
            color: var(--warning);
        }

        .status-completed {
            background: var(--success-soft);
            color: var(--success);
        }

        .status-inactive {
            background: #ece8df;
            color: #5f5a4e;
        }

        .job-body {
            padding: 0 16px 16px;
            border-top: 1px solid var(--line);
        }

        .joblet-list {
            display: grid;
            gap: 10px;
            margin-top: 12px;
        }

        .joblet-item {
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fffaf2;
        }

        .joblet-summary {
            padding: 12px 14px;
        }

        .joblet-body {
            padding: 0 14px 14px;
            border-top: 1px solid var(--line);
        }

        .metrics {
            text-align: right;
            white-space: nowrap;
        }

        .empty {
            padding: 18px;
            border: 1px dashed var(--line);
            border-radius: 14px;
            color: var(--muted);
            background: #fffcf7;
        }

        @media (max-width: 960px) {
            .layout {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
            }

            .job-summary {
                grid-template-columns: 1fr;
            }

            .metrics {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div class="brand">
                <h1>Seeareemm</h1>
                <p>Clients on the left, urgent work at the top, and expandable jobs and joblets below.</p>
            </div>

            <div class="client-list">
                <?php foreach ($clients as $client): ?>
                    <a class="client-link" href="#client-<?php echo (int)$client['id']; ?>">
                        <?php echo htmlspecialchars($client['name']); ?>
                        <small><?php echo count($client['jobs']); ?> jobs</small>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <main class="content">
            <section class="panel hero">
                <h2>Dashboard</h2>
                <p>
                    Jobs that are incomplete or awaiting payment are expanded automatically.
                    The same jobs are also surfaced in the attention section so they are visible at a glance.
                </p>
            </section>

            <section class="panel attention">
                <h3>Needs Attention</h3>

                <?php if (empty($attentionJobs)): ?>
                    <div class="empty">No incomplete or payment-pending jobs right now.</div>
                <?php else: ?>
                    <div class="attention-grid">
                        <?php foreach ($attentionJobs as $item): ?>
                            <a class="attention-card" href="#job-<?php echo (int)$item['job']['id']; ?>">
                                <strong><?php echo htmlspecialchars($item['job']['name']); ?></strong>
                                <div class="meta"><?php echo htmlspecialchars($item['client_name']); ?></div>
                                <div class="meta">
                                    <?php echo status_label($item['job']['status'], $statuses); ?>
                                    ·
                                    <?php echo hours($item['job']['total_time_spent']); ?>
                                    ·
                                    <?php echo money($item['job']['total_payment_amount']); ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel clients">
                <h3>Clients</h3>

                <?php foreach ($clients as $client): ?>
                    <article class="client-section" id="client-<?php echo (int)$client['id']; ?>">
                        <header class="client-header">
                            <h4><?php echo htmlspecialchars($client['name']); ?></h4>
                            <div class="client-meta">
                                <?php echo htmlspecialchars($client['phone']); ?>
                                ·
                                <?php echo htmlspecialchars($client['email']); ?>
                            </div>
                            <?php if (!empty($client['notes'])): ?>
                                <div class="client-meta"><?php echo htmlspecialchars($client['notes']); ?></div>
                            <?php endif; ?>
                        </header>

                        <?php if (empty($client['jobs'])): ?>
                            <div class="empty">No jobs for this client yet.</div>
                        <?php else: ?>
                            <?php foreach ($client['jobs'] as $job): ?>
                                <?php $openJob = needs_attention($job['status']); ?>
                                <details
                                    class="job-item <?php echo $openJob ? 'attention-open' : ''; ?>"
                                    id="job-<?php echo (int)$job['id']; ?>"
                                    <?php echo $openJob ? 'open' : ''; ?>
                                >
                                    <summary class="job-summary">
                                        <div>
                                            <div class="job-title-row">
                                                <strong><?php echo htmlspecialchars($job['name']); ?></strong>
                                                <span class="status-pill status-<?php echo htmlspecialchars($job['status']); ?>">
                                                    <?php echo htmlspecialchars(status_label($job['status'], $statuses)); ?>
                                                </span>
                                            </div>
                                            <div class="job-meta">
                                                Started <?php echo htmlspecialchars($job['date_started']); ?>
                                                <?php if (!empty($job['notes'])): ?>
                                                    · <?php echo htmlspecialchars($job['notes']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="metrics">
                                            <div><?php echo hours($job['total_time_spent']); ?></div>
                                            <div><?php echo money($job['total_payment_amount']); ?></div>
                                        </div>
                                    </summary>

                                    <div class="job-body">
                                        <?php if (empty($job['joblets'])): ?>
                                            <div class="empty">No joblets for this job.</div>
                                        <?php else: ?>
                                            <div class="joblet-list">
                                                <?php foreach ($job['joblets'] as $joblet): ?>
                                                    <?php $openJoblet = ((float)$joblet['time_spent'] === 0.0); ?>
                                                    <details class="joblet-item" <?php echo $openJoblet ? 'open' : ''; ?>>
                                                        <summary class="joblet-summary">
                                                            <strong><?php echo htmlspecialchars($joblet['name']); ?></strong>
                                                            <div class="joblet-meta">
                                                                <?php echo htmlspecialchars($joblet['contact']); ?>
                                                                ·
                                                                <?php echo htmlspecialchars($joblet['date_of_joblet']); ?>
                                                                ·
                                                                <?php echo hours($joblet['time_spent']); ?>
                                                                ·
                                                                <?php echo money($joblet['time_spent'] * $joblet['rate']); ?>
                                                            </div>
                                                        </summary>

                                                        <div class="joblet-body">
                                                            <p><strong>Rate:</strong> <?php echo money($joblet['rate']); ?>/hr</p>
                                                            <p><strong>Notes:</strong> <?php echo htmlspecialchars($joblet['notes']); ?></p>
                                                        </div>
                                                    </details>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        </main>
    </div>
</body>
</html>

