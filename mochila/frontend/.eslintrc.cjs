/* eslint-env node */
require('@rushstack/eslint-patch/modern-module-resolution')

module.exports = {
  root: true,
  extends: [
    'plugin:vue/vue3-essential',
    'eslint:recommended',
    '@vue/eslint-config-prettier/skip-formatting',
  ],
  parserOptions: {
    ecmaVersion: 'latest',
  },
  overrides: [
    {
      // Vistas de ruta y componentes base usan nombres de una palabra
      // (Home, Login, Radio, Pagination…)
      files: ['src/views/**/*.vue', 'src/components/ui/**/*.vue'],
      rules: { 'vue/multi-word-component-names': 'off' },
    },
    {
      files: ['vite.config.js', '*.cjs'],
      env: { node: true },
    },
  ],
}
