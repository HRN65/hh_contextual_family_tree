import js from '@eslint/js';
import globals from 'globals';

export default [
  {ignores: ['resources/js/*.min.js']},
  js.configs.recommended,
  {
    files: ['resources/js/**/*.js'],
    languageOptions: {globals: {...globals.browser, ...globals.worker}},
    rules: {'no-unused-vars': ['error', {argsIgnorePattern: '^_'}]},
  },
];
