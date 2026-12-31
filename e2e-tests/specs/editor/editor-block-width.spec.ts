import { test, expect, Locator } from '@playwright/test';
import { clearWelcome } from '../../utils';

test('keeps wide blocks at least as wide as normal blocks in the editor', async ({
	page,
}) => {
	await page.setViewportSize({ width: 1920, height: 900 });
	await page.goto('wp-admin/post-new.php?post_type=page');
	await clearWelcome(page);
	const canvas = page.frameLocator('iframe[name="editor-canvas"]');
	await canvas.locator('.is-root-container').waitFor();

	await page.evaluate(() => {
		const { createBlock } = window.wp.blocks;
		window.wp.data
			.dispatch('core/block-editor')
			.insertBlocks([
				createBlock('core/paragraph', { content: 'Normal' }),
				createBlock('core/group', { align: 'wide' }, [
					createBlock('core/paragraph', { content: 'Wide' }),
				]),
			]);
	});

	const normal = canvas.locator('p.wp-block', { hasText: 'Normal' });
	const wide = canvas.locator('.wp-block[data-align="wide"]');
	const getMaxWidth = (block: Locator): Promise<number> =>
		block.evaluate((element) =>
			parseFloat(getComputedStyle(element).maxWidth)
		);

	await expect(normal).toHaveCSS('max-width', '1170px');
	expect(await getMaxWidth(wide)).toBeGreaterThanOrEqual(1170);

	// The options panel prints its own width rules.
	await page.getByRole('button', { name: 'Neve Options' }).click();
	await page.getByLabel('Custom Content Width (%)').check();
	await expect(normal).toHaveCSS('max-width', '819px');
	expect(await getMaxWidth(wide)).toBeGreaterThan(819);
});
