import { test, expect } from '@playwright/test';
import { setCustomizeSettings } from '../../utils';
import {
	CONTENT,
	INNER,
	createContent,
	deleteCreatedContent,
	expectSameBox,
	getBox,
	getContentBox,
} from '../../aligned-blocks';

// Headless Chromium hides scrollbars by default.
test.use({
	viewport: { width: 1000, height: 600 },
	launchOptions: { ignoreDefaultArgs: ['--hide-scrollbars'] },
});

test.describe('Aligned block content next to a visible scrollbar', () => {
	test.afterEach(async ({ request }) => {
		await deleteCreatedContent(request);
	});

	for (const [type, container, column] of [
		['pages', 'contained', '.nv-single-page-wrap'],
		['posts', 'contained', '.nv-single-post-wrap'],
		['posts', 'full-width', '.nv-single-post-wrap'],
	] as const) {
		test(`lines up with the column of ${container} ${type}`, async ({
			page,
			request,
			baseURL,
		}) => {
			await setCustomizeSettings(
				'alignedScrollbar',
				{
					neve_other_pages_content_width: 60,
					neve_single_post_content_width: 60,
				},
				{ request, baseURL }
			);
			const link = await createContent(
				request,
				type,
				`Cover scrollbar ${container} ${type}`,
				CONTENT.repeat(3),
				{ neve_meta_container: container }
			);
			await page.goto(`${link}?test_name=alignedScrollbar`);

			const scrollbar = await page.evaluate(
				() => window.innerWidth - document.documentElement.clientWidth
			);
			expect(scrollbar).toBeGreaterThan(0);
			await expect(async () => {
				expectSameBox(
					await getBox(
						page,
						'.wp-block-cover.alignfull >> nth=0',
						INNER
					),
					await getContentBox(page, column)
				);
			}).toPass({ timeout: 5000 });
		});
	}
});
