import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './modules/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    safelist: [
        'md:col-span-3',
        'md:col-span-4',
        'md:col-span-6',
        'md:col-span-8',
        'md:col-span-12',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Source Sans Pro', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                aui: {
                    bg: 'var(--aui-bg)',
                    surface: 'var(--aui-surface)',
                    subtle: 'var(--aui-surface-subtle)',
                    border: 'var(--aui-border)',
                    'border-strong': 'var(--aui-border-strong)',
                    text: 'var(--aui-text)',
                    secondary: 'var(--aui-text-secondary)',
                    muted: 'var(--aui-text-muted)',
                    brand: 'var(--aui-brand)',
                    'brand-hover': 'var(--aui-brand-hover)',
                    'brand-soft': 'var(--aui-brand-soft)',
                    'brand-soft-text': 'var(--aui-brand-soft-text)',
                },
            },
        },
    },
    plugins: [],
};
