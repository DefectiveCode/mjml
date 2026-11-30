import { parseArgs } from 'node:util';
import { mjml } from './fixtures';

const { values, positionals } = parseArgs({ allowPositionals: true, options: { runs: { type: 'string', default: '40' } } });

if (positionals.length === 0) {
    throw new Error('Usage: bun build/bench.ts [--runs=40] <binary> [<binary> ...]');
}

const templates = {
    small: mjml('Hello'),
    large: mjml(Array.from({ length: 20000 }, (_, row) => `Row ${row}`).join(' ')),
};

for (const binary of positionals) {
    const timings: string[] = [];

    for (const [name, input] of Object.entries(templates)) {
        timings.push(`${name} ${(await median(binary, input)).toFixed(1)} ms`);
    }

    console.log(binary, timings.join('  '));
}

async function median(binary: string, input: string) {
    await render(binary, input);

    const timings: number[] = [];

    for (let run = 0; run < Number(values.runs); run++) {
        timings.push(await render(binary, input));
    }

    return timings.sort((a, b) => a - b)[Math.floor(timings.length / 2)];
}

async function render(binary: string, input: string) {
    const start = performance.now();
    const child = Bun.spawn([binary, '{}'], { stdin: new Blob([input]), stdout: 'pipe' });
    const [output, exitCode] = await Promise.all([new Response(child.stdout).text(), child.exited]);

    if (exitCode !== 0 || !output.includes('</html>')) {
        throw new Error(`${binary} did not render (exit ${exitCode}).`);
    }

    return performance.now() - start;
}
