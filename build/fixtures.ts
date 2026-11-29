export function mjml(text: string) {
    return `<mjml><mj-body><mj-section><mj-column><mj-text>${text}</mj-text></mj-column></mj-section></mj-body></mjml>`;
}

export function mjmlInclude(path: string) {
    return `<mjml><mj-body><mj-section><mj-column><mj-include path="${path}" /></mj-column></mj-section></mj-body></mjml>`;
}

export function invalidMjml() {
    return '<mjml><mj-body><mj-section><mj-column><mj-column><mj-text>Bad</mj-text></mj-column></mj-column></mj-section></mj-body></mjml>';
}
