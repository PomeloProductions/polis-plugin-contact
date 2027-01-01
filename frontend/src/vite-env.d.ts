// Ambient declarations so the package type-checks in isolation. The consumer's
// bundler (Vite) provides the real implementations; these only stop TypeScript
// from complaining when it follows imports into `@polisplatform/react`'s source
// (which side-effect-imports `.scss` and reads `import.meta.env`).

declare module '*.scss' {
  const content: Record<string, string>;
  export default content;
}
declare module '*.css' {
  const content: Record<string, string>;
  export default content;
}

interface ImportMetaEnv {
  readonly VITE_API_URL?: string;
  readonly [key: string]: string | boolean | undefined;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
