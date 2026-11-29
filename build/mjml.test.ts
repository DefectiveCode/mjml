import { afterEach, expect, test } from 'bun:test';
import { existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const createdPaths: string[] = [];

afterEach(() => {
    while (createdPaths.length > 0) {
        const path = createdPaths.pop()!;

        if (existsSync(path)) {
            rmSync(path, { force: true, recursive: true });
        }
    }
});

test('renders inline MJML content', async () => {
    const result = await runMjml([mjml('Hello Inline'), '{}']);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).toContain('Hello Inline');
    expect(result.stderr).toBe('');
});

test('renders MJML content from a file argument', async () => {
    const filePath = createTempMjmlFile('Hello File');
    const result = await runMjml([`--mjml-file=${filePath}`, '{}']);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).toContain('Hello File');
    expect(result.stderr).toBe('');
});

test('passes options to file argument renders', async () => {
    const filePath = createTempMjmlFile('Hello Beautify');
    const result = await runMjml([`--mjml-file=${filePath}`, '{"beautify":true}']);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).toContain('Hello Beautify');
});

test('maps beautify options before formatting output', async () => {
    const result = await runMjml([
        mjml('Hello Custom Beautify'),
        '{"beautify":true,"beautifyOptions":{"indentSize":6,"wrapAttributesIndentSize":6,"maxPreserveNewlines":0,"preserveNewlines":false}}',
    ]);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).toContain('Hello Custom Beautify');
    expect(result.stdout).toContain('\n      <title>');
    expect(result.stderr).toBe('');

    const spaced = '<mjml><mj-body><mj-raw><div>alpha</div>\n\n\n\n<div>omega</div></mj-raw></mj-body></mjml>';
    const collapsed = await runMjml([spaced, '{"beautify":true,"beautifyOptions":{"preserveNewlines":true}}']);
    const limited = await runMjml([spaced, '{"beautify":true,"beautifyOptions":{"preserveNewlines":true,"maxPreserveNewlines":2}}']);

    expect(collapsed.stdout).toMatch(/alpha<\/div>\n *<div>omega/);
    expect(limited.stdout).toMatch(/alpha<\/div>\n\n\n *<div>omega/);
});

test('strips wrapper-only options before rendering', async () => {
    const result = await runMjml([
        mjml('Hello Wrapper Options'),
        '{"minify":true,"minifyOptions":{"collapseWhitespace":false},"beautify":false,"beautifyOptions":{"indentSize":8}}',
    ]);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).toContain('Hello Wrapper Options');
    expect(result.stderr).toBe('');
});

test('ignores includes by default', async () => {
    const filePath = createTempIncludeFile('Ignored Include');
    const result = await runMjml([mjmlInclude(filePath), '{}']);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).not.toContain('Ignored Include');
    expect(result.stderr).toBe('');
});

test('renders includes when explicitly enabled', async () => {
    const directory = createTempDirectory();
    const includePath = join(directory, 'header.mjml');

    writeFileSync(includePath, '<mj-text>Allowed Include</mj-text>');

    const result = await runMjml([mjmlInclude('header.mjml'), JSON.stringify({ filePath: directory, ignoreIncludes: false })]);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).toContain('Allowed Include');
    expect(result.stderr).toBe('');
});

test('renders without a denied include under strict validation', async () => {
    const sandbox = createTempDirectory();
    const deniedInclude = createTempIncludeFile('Private Include');

    const result = await runMjml([
        mjmlInclude(deniedInclude),
        JSON.stringify({ filePath: sandbox, ignoreIncludes: false, validationLevel: 'strict' }),
    ]);

    expect(result.exitCode).toBe(0);
    expect(result.stdout).not.toContain('Private Include');
    expect(result.stderr).toBe('');
});

test('fails when no MJML content is provided', async () => {
    const result = await runMjml([]);

    expect(result.exitCode).toBe(1);
    expect(result.stdout).toContain('No MJML content provided.');
    expect(result.stderr).toBe('');
});

test('fails when a file argument has no path', async () => {
    const result = await runMjml(['--mjml-file=', '{}']);

    expect(result.exitCode).toBe(1);
    expect(result.stdout).toContain('No MJML input file path provided.');
    expect(result.stderr).toBe('');
});

test('fails when a file argument points to a missing file', async () => {
    const result = await runMjml([`--mjml-file=${join(tmpdir(), 'mjml-missing-input-file')}`, '{}']);

    expect(result.exitCode).toBe(1);
    expect(result.stdout).toContain('ENOENT');
    expect(result.stderr).toBe('');
});

test('fails when options are invalid JSON', async () => {
    const result = await runMjml([mjml('Hello Invalid JSON'), '{bad-json']);

    expect(result.exitCode).toBe(1);
    expect(result.stdout).toContain('JSON Parse error');
    expect(result.stderr).toBe('');
});

test('fails when MJML validation fails', async () => {
    const result = await runMjml([invalidMjml(), '{"validationLevel":"strict"}']);

    expect(result.exitCode).toBe(1);
    expect(result.stdout).toContain('ValidationError');
    expect(result.stdout).toContain('mj-column cannot be used inside mj-column');
    expect(result.stderr).toBe('');
});

test('echoes template content in validation errors', async () => {
    const result = await runMjml([
        '<mjml><mj-body><mj-section><mj-column><mj-text PII-MARKER-7731="x">Hello</mj-text></mj-column></mj-section></mj-body></mjml>',
        '{"validationLevel":"strict"}',
    ]);

    expect(result.exitCode).toBe(1);
    expect(result.stdout).toContain('Attribute PII-MARKER-7731 is illegal');
});

async function runMjml(args: string[]) {
    const process = Bun.spawn(['bun', 'build/mjml.ts', ...args], {
        cwd: import.meta.dir.replace(/\/build$/, ''),
        stderr: 'pipe',
        stdout: 'pipe',
    });

    const [stdout, stderr, exitCode] = await Promise.all([new Response(process.stdout).text(), new Response(process.stderr).text(), process.exited]);

    return {
        exitCode,
        stderr,
        stdout,
    };
}

function createTempMjmlFile(text: string) {
    const directory = createTempDirectory();
    const filePath = join(directory, 'email.mjml');

    writeFileSync(filePath, mjml(text));

    return filePath;
}

function createTempIncludeFile(text: string) {
    const directory = createTempDirectory();
    const filePath = join(directory, 'header.mjml');

    writeFileSync(filePath, `<mj-text>${text}</mj-text>`);

    return filePath;
}

function createTempDirectory() {
    const directory = mkdtempSync(join(tmpdir(), 'mjml-test-'));

    createdPaths.push(directory);

    return directory;
}

function mjml(text: string) {
    return `<mjml><mj-body><mj-section><mj-column><mj-text>${text}</mj-text></mj-column></mj-section></mj-body></mjml>`;
}

function mjmlInclude(path: string) {
    return `<mjml><mj-body><mj-section><mj-column><mj-include path="${path}" /></mj-column></mj-section></mj-body></mjml>`;
}

function invalidMjml() {
    return '<mjml><mj-body><mj-section><mj-column><mj-column><mj-text>Bad</mj-text></mj-column></mj-column></mj-section></mj-body></mjml>';
}
