import { test, expect } from '@playwright/test';
import {
	CONTENT,
	INNER,
	VIEWPORT,
	createContent,
	deleteCreatedContent,
	expectSameBox,
	getBox,
	openPreview,
	setSetting,
} from '../../aligned-blocks';

test.describe('Aligned product content in the Customizer preview', () => {
	test.use({ viewport: VIEWPORT });

	test.afterEach(async ({ request }) => {
		await deleteCreatedContent(request);
	});

	test('follows the product content width', async ({ page, request }) => {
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
