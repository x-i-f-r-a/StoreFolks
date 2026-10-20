import type { BlockDefinition } from './types';

/**
 * Every folder in ./blocks that exports a block from its index.ts is picked up
 * here. Adding a block never needs a change to this file or to core code.
 */
const modules = import.meta.glob<{ default: BlockDefinition<any> }>('./blocks/*/index.ts', { eager: true });

export const blocks: Record<string, BlockDefinition<any>> = Object.fromEntries(
    Object.values(modules).map((m) => [m.default.type, m.default]),
);

export const getBlock = (type: string): BlockDefinition<any> | undefined => blocks[type];

export const sectionBlocks = () => Object.values(blocks).filter((b) => !b.region);
