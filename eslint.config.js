import js from '@eslint/js';
import prettierConfig from '@vue/eslint-config-prettier';
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript';
import pluginVue from 'eslint-plugin-vue';
import globals from 'globals';

export default defineConfigWithVueTs(
    {
        ignores: ['vendor/**', 'node_modules/**', 'public/**', 'bootstrap/ssr/**', 'storage/**'],
    },
    js.configs.recommended,
    pluginVue.configs['flat/recommended'],
    vueTsConfigs.recommendedTypeChecked,
    {
        languageOptions: {
            globals: {
                ...globals.browser,
            },
        },
        rules: {
            'vue/multi-word-component-names': 'off',
            'vue/block-lang': ['error', { script: { lang: 'ts' } }],
            'vue/component-api-style': ['error', ['script-setup']],
            'vue/define-macros-order': 'error',
            'vue/require-explicit-emits': 'error',
            'vue/require-default-prop': 'off',
            'vue/no-unused-refs': 'error',
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/no-explicit-any': 'error',
        },
    },
    {
        files: ['resources/js/components/ui/**/*.vue'],
        rules: {
            '@typescript-eslint/no-redundant-type-constituents': 'off',
        },
    },
    {
        files: ['eslint.config.js', 'vite.config.ts'],
        extends: [vueTsConfigs.disableTypeChecked],
    },
    prettierConfig,
);
