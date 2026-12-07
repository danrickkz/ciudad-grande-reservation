#!/bin/sh
# Builds the component library (../component-library, git-ignored clone of
# git@10.101.0.129:danricckk/component-library.git) into assets/vendor/ui/.
# The host has no Node, so the output is committed. Lit is bundled in (the library's
# own build leaves it external). Rerun and commit after pulling library changes.
set -e
root=$(cd "$(dirname "$0")/../.." && pwd)
cd "$root/component-library"
pnpm install --frozen-lockfile
node --input-type=module -e "
import { build } from 'vite';
import tailwindcss from '@tailwindcss/vite';
await build({
  configFile: false,
  plugins: [tailwindcss()],
  build: {
    lib: { entry: 'src/index.js', formats: ['es'], fileName: () => 'ui.js' },
    outDir: '$root/assets/vendor/ui',
    emptyOutDir: true,
  },
});"
echo "Built from component-library $(git rev-parse --short HEAD)" > "$root/assets/vendor/ui/VERSION"
