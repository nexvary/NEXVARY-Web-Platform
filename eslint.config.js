import js from '@eslint/js';

// TypeScript is checked by tsc. ESLint covers executable JavaScript sources.
export default [
  { ignores: ['public/assets/personal/qr.mjs', 'vendor/**', 'node_modules/**', 'public/build/**', 'artifacts/**', 'evidence/**', 'playwright-report/**', 'test-results/**'] },
  js.configs.recommended,
  {
    files: ['**/*.js', '**/*.mjs'],
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'module',
      globals: { process: 'readonly', console: 'readonly', Buffer: 'readonly' },
    },
  },
];
