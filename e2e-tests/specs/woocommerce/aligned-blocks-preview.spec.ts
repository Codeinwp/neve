import { test, expect } from '@playwright/test';
import { setCustomizeSettings } from '../../utils';
import {
	CONTENT,
	INNER,
	VIEWPORT,
	createContent,
	deleteCreatedContent,
	expectSameBox,
	getBox,
	getContentBox,
	openPreview,
	setSetting,
} from '../../aligned-blocks';

test.describe('Aligned product content', () => {
	test.use({ viewport: VIEWPORT });

	test.afterEach(async ({ request }) => {
		await deleteCreatedContent(request);
	});

	test('follows the column of a full-width product', async ({
		page,
		request,
		baseURL,
	}) => {
		await setCustomizeSettings(
			'alignedFluidProduct',
			{ neve_single_product_content_width: 60 },
			{ request, baseURL }
		);
		const link = await createContent(
			request,
			'product',
			'Cover fluid product',
			CONTENT,
			{ neve_meta_container: 'full-width' }
		);
		await page.goto(`${link}?test_name=alignedFluidProduct`);

		await expect(
			page.locator('.container-fluid.shop-container')
		).toHaveCount(1);
		expectSameBox(
			await getBox(page, '.neve-main .wp-block-cover.alignfull', INNER),
			await getContentBox(page, '.nv-shop.col')
		);
	});

	test('follows the product content width in the Customizer preview', async ({
		page,
		request,
	}) => {
		const link = await createContent(
			request,
			'product',
			'Cover preview product',
			CONTENT
		);
		const preview = await openPreview(page, link);
		const initial = await getBox(preview, '.plain-text');

		await setSetting(page, 'neve_single_product_content_width', 60);
		await expect
			.poll(async () => (await getBox(preview, '.plain-text')).width)
			.toBeLessThan(initial.width);

		const text = await getBox(preview, '.plain-text');
		for (const align of ['alignfull', 'alignwide']) {
			expectSameBox(
				await getBox(
					preview,
					`.neve-main .wp-block-cover.${align}`,
					INNER
				),
				text
			);
		}
	});
});
