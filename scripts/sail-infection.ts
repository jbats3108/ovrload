/**
 * Run Infection (mutation testing) inside Sail (PCOV; Xdebug off for the run).
 *
 * Scope: Support + Policies + domain Services (see infection.json5).
 *
 * Usage (host, Sail must be up):
 *   npm run sail:infection
 *   npm run sail:infection -- --show-mutations
 *   npm run sail:infection -- --git-diff-lines --git-diff-base=origin/main
 *   npm run sail:infection -- app/Workouts/Services      # positional path filter
 *   composer test:infection
 *   composer test:infection:diff
 *
 * infection 0.35.4 can abort while it builds the Stryker HTML report:
 * StrykerHtmlReportBuilder asks MutantExecutionResult for a MethodCallRemoval mutant's
 * ending column, and toColumn() throws "Invalid position information" when that mutant's
 * recorded end offset is past the end of the file it re-reads. It only happens after runs
 * that produced timed-out mutants, and it happens *after* the metrics are printed.
 *
 * So this script removes stale reports up front (a failed render can never look fresh),
 * captures the run output, prints the metrics itself, and treats "metrics printed but
 * reports missing" as a warning instead of a failure.
 */
import { spawn, spawnSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { sailBin } from './sail-cli.ts';

const root = resolve(import.meta.dirname, '..');
const rawArgs = process.argv.includes('--') ? process.argv.slice(process.argv.indexOf('--') + 1) : process.argv.slice(2).filter((a) => a !== '--');

const ps = spawnSync(sailBin(), ['ps', '-q', 'laravel.test'], {
    cwd: root,
    encoding: 'utf8',
    env: process.env,
});

if ((ps.status ?? 1) !== 0 || !ps.stdout?.trim()) {
    console.error('Sail is not running (laravel.test). Start it with: npm run sail:up');
    process.exit(1);
}

const staleReports = ['coverage/infection.log', 'coverage/infection.html', 'coverage/infection.json', 'coverage/infection-summary.log'];

// Infection writes these as root inside the container, so the host user cannot unlink them.
const cleared = spawnSync(sailBin(), ['exec', 'laravel.test', 'sh', '-lc', `rm -f ${staleReports.join(' ')}`], {
    cwd: root,
    stdio: 'inherit',
    env: process.env,
});

if ((cleared.status ?? 1) !== 0) {
    console.warn('Could not clear the previous Infection reports — an old coverage/infection.html may still be on disk.');
}

const { status, output } = await runCaptured([
    'exec',
    '-e',
    'XDEBUG_MODE=off',
    'laravel.test',
    'php',
    '-d',
    'xdebug.mode=off',
    'vendor/bin/infection',
    '--threads=max',
    ...rawArgs,
]);

const coverageMetric = matchMetric(output, 'Mutation Code Coverage');
const msiMetric = matchMetric(output, 'Covered Code MSI');

if (coverageMetric !== null && msiMetric !== null) {
    console.log(`\nMetrics: Mutation Code Coverage ${coverageMetric}% · Covered Code MSI ${msiMetric}%`);
}

if (status === 0) {
    const htmlReport = resolve(root, 'coverage/infection.html');
    console.log(existsSync(htmlReport) ? 'Infection HTML: coverage/infection.html' : 'Infection HTML: not written');

    process.exit(0);
}

if (msiMetric !== null) {
    console.error(
        [
            '',
            'Infection printed its metrics but failed while writing coverage/infection.* —',
            'stale reports were deleted before this run, so nothing on disk is out of date.',
            'Known cause: infection 0.35.4 crashes in StrykerHtmlReportBuilder for',
            'MethodCallRemoval mutants after a run with timed-out mutants.',
            'The metrics above are still valid. Re-run to see whether it reproduces, or raise',
            '"timeout" in infection.json5 to cut the number of timed-out mutants.',
        ].join('\n'),
    );
    process.exit(0);
}

process.exit(status);

/**
 * Mirror the child's stdout/stderr to this process while keeping a copy for the metrics.
 */
function runCaptured(args: string[]): Promise<{ status: number; output: string }> {
    return new Promise((resolveRun) => {
        const child = spawn(sailBin(), args, { cwd: root, env: process.env });

        let output = '';

        const forward = (stream: NodeJS.ReadableStream): void => {
            stream.on('data', (chunk: Buffer) => {
                const text = chunk.toString();
                output += text;
                process.stdout.write(text);
            });
        };

        if (child.stdout !== null) {
            forward(child.stdout);
        }

        if (child.stderr !== null) {
            forward(child.stderr);
        }

        child.on('close', (code) => resolveRun({ status: code ?? 1, output }));
    });
}

function matchMetric(output: string, label: string): string | null {
    const match = new RegExp(`${label}:\\s*([\\d.]+)%`).exec(output);

    return match?.[1] ?? null;
}
