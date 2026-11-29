import { appendFileSync, chmodSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { parseArgs } from 'node:util';
import { invalidMjml, mjml, mjmlInclude } from './fixtures';
import { images } from './linux-matrix.json';

type Arch = 'amd64' | 'arm64';

type Image = {
    distro: string;
    image: string;
    libc: string;
    setup?: string;
    wrapper?: boolean;
    excluded?: Partial<Record<Arch, string>>;
};

type Case = {
    name: string;
    command: string[];
    input?: string;
    exitCode: number;
    contains?: string[];
    omits?: string;
};

const downloadUrl = 'https://downloads.defectivecode.com/packages/mjml/';
const root = resolve(import.meta.dir, '..');

const { values } = parseArgs({
    options: {
        arch: { type: 'string', default: process.arch === 'x64' ? 'amd64' : 'arm64' },
        binaries: { type: 'string' },
        image: { type: 'string', multiple: true },
        results: { type: 'string', default: 'linux-matrix-results' },
        version: { type: 'string' },
    },
});

if (!values.binaries === !values.version) {
    throw new Error('Pass exactly one of --binaries=<directory> or --version=<version>.');
}

const arch = values.arch as Arch;
const target = arch === 'amd64' ? 'x64' : 'arm64';
const work = mkdtempSync(join(tmpdir(), 'mjml-matrix-'));
const results = resolve(values.results);
const largeMjml = mjml(`Hello Large ${'padding '.repeat(50000)} Large End`);
const binaries = values.binaries ? resolve(values.binaries) : await download(values.version!);
const selected = (images as Image[]).filter(({ image }) => !values.image || values.image.includes(image));

mkdirSync(results, { recursive: true });
writeFileSync(join(work, 'header.mjml'), '<mj-text>Ignored Include</mj-text>');
chmodSync(work, 0o755);

const rows: string[] = [];
let failed = false;

for (const image of selected) {
    const excluded = image.excluded?.[arch];

    if (excluded) {
        rows.push(`| ${image.distro} | \`${image.image}\` | ${image.libc} | excluded | ${excluded} |`);
        continue;
    }

    const failures = await runImage(image);

    failed ||= failures.length > 0;
    rows.push(`| ${image.distro} | \`${image.image}\` | ${image.libc} | ${failures.length ? 'FAIL' : 'pass'} | ${failures.join(', ')} |`);
}

rmSync(work, { force: true, recursive: true });

const summary = [
    `## Linux binaries: ${values.version ?? 'compiled'} on linux/${arch}`,
    '',
    '| Distro | Image | libc | Result | Details |',
    '| --- | --- | --- | --- | --- |',
    ...rows,
    '',
].join('\n');

writeFileSync(join(results, 'summary.md'), summary);
console.log(summary);

if (process.env.GITHUB_STEP_SUMMARY) {
    appendFileSync(process.env.GITHUB_STEP_SUMMARY, summary);
}

process.exit(failed ? 1 : 0);

async function download(version: string) {
    const directory = join(work, 'binaries');

    mkdirSync(directory);

    for (const name of [`mjml-linux-${target}`, `mjml-linux-${target}-musl`]) {
        const url = `${downloadUrl}${version}/${name}`;
        const response = await fetch(url);

        if (!response.ok) {
            throw new Error(`${response.status} ${url}`);
        }

        await Bun.write(join(directory, name), response);
        chmodSync(join(directory, name), 0o755);
    }

    return directory;
}

async function runImage({ distro, image, libc, setup, wrapper }: Image) {
    const binary = `mjml-linux-${target}${libc === 'musl' ? '-musl' : ''}`;
    const log: string[] = [`${distro} ${image} linux/${arch} ${binary}`];
    const failures: string[] = [];
    const mounts = wrapper
        ? [
              `${binaries}:/project/bin:ro`,
              `${root}/src:/project/src:ro`,
              `${root}/vendor:/project/vendor:ro`,
              `${root}/VERSION:/project/VERSION:ro`,
              `${root}/build/linux-matrix-smoke.php:/project/smoke.php:ro`,
          ]
        : [`${binaries}:/binaries:ro`, `${work}:/work:ro`];

    const container = await docker([
        'run',
        '--detach',
        '--platform',
        `linux/${arch}`,
        ...mounts.flatMap((mount) => ['--volume', mount]),
        image,
        'sleep',
        '3600',
    ]);
    const id = container.stdout.trim().split('\n').pop()!;

    if (container.exitCode !== 0) {
        record('start container', container, false);

        return finish();
    }

    log.push((await docker(['image', 'inspect', '--format', '{{join .RepoDigests " "}}', image])).stdout.trim());

    if (setup) {
        const result = await docker(['exec', id, 'sh', '-c', setup]);

        record('setup', result, result.exitCode === 0);
    }

    for (const testCase of wrapper ? wrapperCases(binary) : binaryCases(`/binaries/${binary}`)) {
        const result = await docker(['exec', '--interactive', id, ...testCase.command], testCase.input ?? '');
        const passed =
            result.exitCode === testCase.exitCode &&
            (testCase.contains ?? []).every((text) => result.stdout.includes(text)) &&
            (!testCase.omits || !result.stdout.includes(testCase.omits)) &&
            result.stderr === '';

        record(testCase.name, result, passed);
    }

    await docker(['rm', '--force', id]);

    return finish();

    function record(name: string, result: Awaited<ReturnType<typeof docker>>, passed: boolean) {
        log.push(`\n### ${passed ? 'pass' : 'FAIL'}: ${name} (exit ${result.exitCode})`, result.stdout.slice(0, 2000), result.stderr.slice(0, 2000));

        if (!passed) {
            failures.push(name);
        }
    }

    function finish() {
        writeFileSync(join(results, `${image.split('@')[0].replace(/[/:]/g, '-')}-${arch}.log`), log.join('\n'));
        console.log(`${failures.length ? 'FAIL' : 'pass'} ${image} ${failures.join(', ')}`);

        return failures;
    }
}

function runtimeCase(): Case {
    return { name: 'no Node or Bun in image', command: ['sh', '-c', '! command -v node && ! command -v bun'], exitCode: 0 };
}

function binaryCases(binary: string): Case[] {
    return [
        runtimeCase(),
        { name: 'startup', command: [binary, '{}'], exitCode: 1, contains: ['No MJML content provided.'] },
        { name: 'stdin render', command: [binary, '{}'], input: mjml('Hello Stdin'), exitCode: 0, contains: ['Hello Stdin'] },
        { name: 'large stdin render', command: [binary, '{}'], input: largeMjml, exitCode: 0, contains: ['Hello Large', 'Large End', '</html>'] },
        {
            name: 'includes ignored by default',
            command: [binary, '{}'],
            input: mjmlInclude('/work/header.mjml'),
            exitCode: 0,
            omits: 'Ignored Include',
        },
        {
            name: 'strict validation',
            command: [binary, '{"validationLevel":"strict"}'],
            input: invalidMjml(),
            exitCode: 1,
            contains: ['ValidationError', 'mj-column cannot be used inside mj-column'],
        },
        {
            name: 'invalid options JSON',
            command: [binary, '{bad-json'],
            input: mjml('Hello Invalid JSON'),
            exitCode: 1,
            contains: ['JSON Parse error'],
        },
    ];
}

function wrapperCases(binary: string): Case[] {
    const render = (name: string, flags: string[]): Case => ({
        name,
        command: ['php', ...flags, '/project/smoke.php', binary, mjml('Hello Wrapper')],
        exitCode: 0,
        contains: ['Hello Wrapper', '<html'],
    });

    return [runtimeCase(), render('wrapper render', []), render('wrapper render with open_basedir (#17)', ['-d', 'open_basedir=/project:/tmp'])];
}

async function docker(args: string[], input = '') {
    const child = Bun.spawn(['docker', ...args], { stdin: new Blob([input]), stderr: 'pipe', stdout: 'pipe' });
    const [stdout, stderr, exitCode] = await Promise.all([new Response(child.stdout).text(), new Response(child.stderr).text(), child.exited]);

    return { exitCode, stderr, stdout };
}
