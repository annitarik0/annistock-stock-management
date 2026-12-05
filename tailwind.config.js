import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** Daylight Glass. Colours live as CSS variables in resources/css/app.css. */
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                canvas: token('bg'),            // page background   #F4F3F0
                well: token('well'),            // insets, inputs    #EFEEEA
                surface: token('surface'),      // cards (white)
                raised: token('raised'),        // hover             #EAE8E3
                line: token('line'),            // dividers          #E4E2DD
                'line-strong': token('line-strong'), // input borders #8A8880
                fg: token('text'),              // primary text      #141416
                muted: token('muted'),          // secondary text    #5D5E66
                accent: {
                    DEFAULT: token('accent'),   // text-safe orange  #B93D0B
                    hover: token('accent-hover'),
                    bright: token('accent-bright'), // fills only     #F06A35
                },
                success: token('success'),
                warning: token('warning'),
                danger: token('danger'),
                info: token('info'),
            },
            fontFamily: {
                sans: ['"Inter Variable"', 'Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Inter Variable"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                card: '26px',
            },
            boxShadow: {
                card: '0 1px 2px rgb(20 20 22 / 0.04), 0 14px 34px -18px rgb(20 20 22 / 0.18)',
                lift: '0 1px 0 rgb(255 255 255 / 0.95) inset, 0 4px 10px -4px rgb(70 40 20 / 0.12), 0 34px 60px -28px rgb(70 40 20 / 0.42)',
                flame: '0 18px 36px -16px rgb(207 72 19 / 0.55)',
            },
        },
    },

    plugins: [forms],
};
