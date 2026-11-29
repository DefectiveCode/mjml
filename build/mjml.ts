import mjml2html from 'mjml';
import { html } from 'js-beautify';
import snakeCase from 'lodash/snakeCase.js';
import mapKeys from 'lodash/mapKeys.js';
import merge from 'lodash/merge.js';

const optionsInput = process.argv[2] || '{}';

const defaultBeautifyConfig = {
    indent_size: 2,
    wrap_attributes_indent_size: 2,
    max_preserve_newlines: 0,
    preserve_newlines: false,
};

render();

async function render() {
    try {
        const mjmlContent = await Bun.stdin.text();

        if (!mjmlContent) {
            return finish('No MJML content provided.', 1);
        }

        const options = JSON.parse(optionsInput);
        const shouldBeautify = options.beautify || false;
        const beautifyOptions = merge(
            defaultBeautifyConfig,
            mapKeys(options.beautifyOptions || {}, (value, key) => {
                return snakeCase(key);
            })
        );

        delete options.minify;
        delete options.minifyOptions;
        delete options.beautify;
        delete options.beautifyOptions;

        let htmlOutput = (await mjml2html(mjmlContent, options)).html;

        if (shouldBeautify) {
            htmlOutput = html(htmlOutput, beautifyOptions);
        }

        await finish(htmlOutput, 0);
    } catch (exception) {
        await finish((exception as Error).message, 1);
    }
}

async function finish(output: string, exitCode: number) {
    await Bun.write(Bun.stdout, `${output}\n`);
    process.exit(exitCode);
}
