module.exports = {
    content: [
        './**/*.php',
        './assets/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                surface: '#09090b',
                panel:   '#18181b',
                subtle:  '#27272a',
                muted:   '#71717a',
                accent:  '#a1a1aa',
                bright:  '#fafafa',
                pop:     '#22d3ee',
                warm:    '#f472b6',
            },
            fontFamily: {
                mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace'],
            },
            borderRadius: {
                sharp: '6px',
            },
        },
    },
    plugins: [],
};
