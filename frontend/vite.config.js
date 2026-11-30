import vue from '@vitejs/plugin-vue'
import path from 'node:path'
import { defineConfig } from 'vite'

const rootDir = import.meta.dirname

export default defineConfig({
  plugins: [vue()],
  base: '/build/',
  root: rootDir,
  build: {
    outDir: path.resolve(rootDir, '../public/build'),
    emptyOutDir: true,
    cssCodeSplit: false,
    rolldownOptions: {
      input: {
        client: path.resolve(rootDir, 'src/client.js'),
        manager: path.resolve(rootDir, 'src/manager.js'),
      },
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: 'chunks/[name].js',
        assetFileNames: '[name][extname]',
      },
    },
  },
  publicDir: false,
})
