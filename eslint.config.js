import js from '@eslint/js';
import jsxA11y from 'eslint-plugin-jsx-a11y';
import react from 'eslint-plugin-react';
import reactHooks from 'eslint-plugin-react-hooks';
import vue from 'eslint-plugin-vue';
import vueA11y from 'eslint-plugin-vuejs-accessibility';
import globals from 'globals';
import ts from 'typescript-eslint';
import vueParser from 'vue-eslint-parser';

export default ts.config(
    { ignores: ['node_modules/**', 'vendor/**', 'public/**', 'tests/js/stubs/**', 'src-env.d.ts'] },
    js.configs.recommended,
    ...ts.configs.recommended,
    {
        languageOptions: { globals: { ...globals.browser, ...globals.node } },
        rules: {
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/no-explicit-any': 'error',
        },
    },
    // Vue
    ...vue.configs['flat/recommended'].map((config) => ({ ...config, files: ['resources/js/visitas/vue/**/*.vue', 'resources/js/pages-stubs/vue/**/*.vue', 'tests/js/vue/**/*.vue'] })),
    ...vueA11y.configs['flat/recommended'].map((config) => ({ ...config, files: ['resources/js/visitas/vue/**/*.vue', 'resources/js/pages-stubs/vue/**/*.vue'] })),
    {
        files: ['**/*.vue'],
        languageOptions: { parser: vueParser, parserOptions: { parser: ts.parser, sourceType: 'module', extraFileExtensions: ['.vue'] } },
        rules: { 'vue/multi-word-component-names': 'off', 'vue/block-lang': ['error', { script: { lang: 'ts' } }] },
    },
    // React
    {
        files: ['resources/js/visitas/react/**/*.{ts,tsx}', 'tests/js/react/**/*.{ts,tsx}'],
        ...react.configs.flat.recommended,
        ...react.configs.flat['jsx-runtime'],
        settings: { react: { version: '19' } },
    },
    {
        files: ['resources/js/visitas/react/**/*.{ts,tsx}', 'tests/js/react/**/*.{ts,tsx}'],
        plugins: { 'react-hooks': reactHooks, react },
        rules: {
            ...reactHooks.configs.recommended.rules,
            'react/react-in-jsx-scope': 'off',
            'react/prop-types': 'off',
        },
    },
    { files: ['resources/js/visitas/react/**/*.tsx'], ...jsxA11y.flatConfigs.recommended },
);
