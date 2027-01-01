/** @type {import('jest').Config} */
module.exports = {
  testEnvironment: 'jsdom',
  // Mantine Combobox-driven widgets (ContactPicker) are slow to drive under
  // jsdom + userEvent; raise the per-test timeout so they don't flake.
  testTimeout: 30000,
  roots: ['<rootDir>/src'],
  testMatch: ['**/?(*.)+(test).[jt]s?(x)'],
  setupFilesAfterEnv: ['<rootDir>/jest.setup.ts'],
  moduleFileExtensions: ['ts', 'tsx', 'js', 'jsx', 'json'],
  moduleNameMapper: {
    '\\.s?css$': 'identity-obj-proxy',
  },
  transform: {
    '^.+\\.(ts|tsx|js|jsx)$': [
      'ts-jest',
      {
        tsconfig: {
          jsx: 'react-jsx',
          esModuleInterop: true,
          allowSyntheticDefaultImports: true,
          target: 'ES2020',
          module: 'CommonJS',
          moduleResolution: 'node',
          isolatedModules: true,
          allowImportingTsExtensions: false,
          skipLibCheck: true,
          strict: false,
        },
        diagnostics: false,
      },
    ],
  },
};
