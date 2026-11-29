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
            console.log('No MJML content provided.');
            process.exit(1);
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

        await Bun.write(Bun.stdout, `${htmlOutput}\n`);
        process.exit(0);
    } catch (exception) {
        console.log((exception as Error).message);
        process.exit(1);
    }
}
