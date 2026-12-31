import { test, expect, Frame, Page } from '@playwright/test';
import { setCustomizeSettings } from '../../utils';
import {
	COLUMN_PADDING,
	CONTENT,
	Device,
	INNER,
	VIEWPORT,
	cover,
	createContent,
	deleteCreatedContent,
	expectSameBox,
	getBox,
	getContentBox,
	openPreview,
	previewDevice,
	setSetting,
} from '../../aligned-blocks';

const LIST_SETTINGS = {
	neve_blog_archive_layout: 'default',
	neve_post_excerpt_length: 300,
	neve_blog_archive_sidebar_layout: 'full-width',
};

test.describe('Aligned block content', () => {
	test.use({ viewport: VIEWPORT });

	test.afterEach(async ({ request }) => {
		await deleteCreatedContent(request);
	});

	// At 1400px, 70% of the window is narrower than the page content.
	for (const width of [VIEWPORT.width, 1400]) {
		test(`lines up with the page content in a ${width}px window`, async ({
			page,
			request,
		}) => {
			await page.setViewportSize({ width, height: VIEWPORT.height });
			await page.goto(
				await createContent(
					request,
					'pages',
					`Cover width page ${width}`,
					CONTENT
				)
			);

			const text = await getBox(page, '.plain-text');
			for (const selector of [
				'.wp-block-cover.alignfull',
				'.wp-block-cover.alignwide',
				'.wp-block-group.alignfull',
				'.wp-block-group.alignwide',
			]) {
				const outer = await getBox(page, selector);
				expect(outer.width).toBeGreaterThan(text.width + 20);
				expectSameBox(await getBox(page, selector, INNER), text);
			}
		});
	}

	test('keeps wide blocks at 70% of the window next to a narrower column', async ({
		page,
		request,
	}) => {
		await page.setViewportSize({ width: 1400, height: 1080 });
		await page.goto(
			await createContent(request, 'posts', 'Wide block post', CONTENT)
		);

		expectSameBox(await getBox(page, '.wp-block-cover.alignwide'), {
			left: 210,
			width: 980,
		});
	});

	test('follows the content width of the blog post list', async ({
		page,
		request,
		baseURL,
	}) => {
		await createContent(request, 'posts', 'Cover width list', CONTENT);
		await setCustomizeSettings(
			'alignedContentList',
			{
				...LIST_SETTINGS,
				neve_blog_archive_content_width: 80,
			},
			{ request, baseURL }
		);
		await page.goto('/?s=Cover+width+list&test_name=alignedContentList');

		const column = await getBox(page, '.nv-index-posts .excerpt-wrap');
		for (const block of ['cover', 'group']) {
			expectSameBox(
				await getBox(page, `.wp-block-${block}.alignfull`, INNER),
				column
			);
		}
	});

	for (const { layout, list, url } of [
		{ layout: 'grid', list: 'blog', url: '/?' },
		{ layout: 'grid', list: 'search', url: '/?s=Card+grid+search&' },
		{ layout: 'covers', list: 'blog', url: '/?' },
	]) {
		test(`stays inside its card in a ${layout} ${list} list`, async ({
			page,
			request,
			baseURL,
		}) => {
			const title = `Card ${layout} ${list}`;
			await createContent(
				request,
				'posts',
				title,
				`${CONTENT}${cover('full', 'top left').replace(
					'Cover content',
					'Cover content '.repeat(40)
				)}`
			);
			await setCustomizeSettings(
				'alignedContentCard',
				{
					...LIST_SETTINGS,
					neve_blog_archive_layout: layout,
					neve_grid_layout: '{"desktop":3,"tablet":2,"mobile":1}',
				},
				{ request, baseURL }
			);
			await page.goto(`${url}test_name=alignedContentCard`);

			const card = `.posts-wrapper > article:has-text("${title}")`;
			const column = await getBox(page, '.nv-index-posts');
			const content = await getBox(page, `${card} .excerpt-wrap`);
			expect(content.width).toBeGreaterThan(column.width / 4);
			expect(content.width).toBeLessThan(column.width / 3);

			for (const align of ['full', 'wide']) {
				for (const block of ['cover', 'group']) {
					expectSameBox(
						await getBox(
							page,
							`${card} .wp-block-${block}.align${align}:not(.is-position-top-left)`,
							INNER
						),
						content
					);
				}
			}
			const background = await getBox(
				page,
				`${card} .alignfull.is-position-top-left`
			);
			const positioned = await getBox(
				page,
				`${card} .is-position-top-left`,
				INNER
			);
			expect(background.width).toBeGreaterThan(column.width);
			expect(positioned.width).toBeLessThanOrEqual(content.width + 1);
		});
	}

	test('uses the container width in the featured post', async ({
		page,
		request,
		baseURL,
	}) => {
		await createContent(
			request,
			'posts',
			'Cover featured post',
			CONTENT,
			{},
			{ sticky: true }
		);
		await setCustomizeSettings(
			'alignedContentFeatured',
			{
				...LIST_SETTINGS,
				neve_enable_featured_post: true,
				neve_featured_post_target: 'sticky',
				neve_blog_archive_content_width: 60,
			},
			{ request, baseURL }
		);
		await page.goto('/?test_name=alignedContentFeatured');

		expectSameBox(
			await getBox(page, '.nv-ft-post .wp-block-cover.alignfull', INNER),
			await getBox(page, '.nv-ft-post .excerpt-wrap:has(.wp-block-cover)')
		);
	});

	test('matches a post with the same content width', async ({
		page,
		request,
	}) => {
		await page.goto(
			await createContent(request, 'pages', 'Cover parity page', CONTENT)
		);
		const onPage = await getBox(page, '.wp-block-cover.alignfull', INNER);

		await page.goto(
			await createContent(
				request,
				'posts',
				'Cover parity post',
				CONTENT,
				{
					neve_meta_enable_content_width: 'on',
					neve_meta_content_width: 100,
				}
			)
		);
		await expect(page.locator('.single-post-container')).toBeVisible();
		expectSameBox(
			await getBox(page, '.wp-block-cover.alignfull', INNER),
			onPage
		);
	});

	for (const [source, settings, meta] of [
		['Customizer', { neve_other_pages_content_width: 80 }, {}],
		[
			'individual',
			{},
			{
				neve_meta_enable_content_width: 'on',
				neve_meta_content_width: 80,
			},
		],
	] as const) {
		test(`follows the ${source} content width in a window narrower than the container`, async ({
			page,
			request,
			baseURL,
		}) => {
			const testName = `alignedNarrow-${source}`;
			await page.setViewportSize({ width: 1000, height: 800 });
			await setCustomizeSettings(testName, settings, {
				request,
				baseURL,
			});
			const link = await createContent(
				request,
				'pages',
				`Cover narrow ${source}`,
				CONTENT,
				meta
			);
			await page.goto(`${link}?test_name=${testName}`);

			const column = await getContentBox(page, '.nv-single-page-wrap');
			expect(column.width).toBe(770);
			for (const block of ['cover', 'group']) {
				expectSameBox(
					await getBox(page, `.wp-block-${block}.alignfull`, INNER),
					column
				);
			}
		});
	}

	for (const [source, settings, meta] of [
		['Customizer', { neve_single_post_content_width: 60 }, {}],
		[
			'individual',
			{},
			{
				neve_meta_enable_content_width: 'on',
				neve_meta_content_width: 60,
			},
		],
	] as const) {
		test(`follows the ${source} content width of a full-width post`, async ({
			page,
			request,
			baseURL,
		}) => {
			const testName = `alignedFluidPost-${source}`;
			await page.setViewportSize({ width: 1400, height: 800 });
			await setCustomizeSettings(testName, settings, {
				request,
				baseURL,
			});
			const link = await createContent(
				request,
				'posts',
				`Cover fluid post ${source}`,
				CONTENT,
				{ neve_meta_container: 'full-width', ...meta }
			);
			await page.goto(`${link}?test_name=${testName}`);

			const column = await getContentBox(page, '.nv-single-post-wrap');
			expect(column.width).toBe(828);
			expectSameBox(
				await getBox(page, '.wp-block-cover.alignfull', INNER),
				column
			);
		});
	}

	for (const width of [1000, 1400]) {
		test(`spans the window with wide blocks on a full-width post in a ${width}px window`, async ({
			page,
			request,
		}) => {
			await page.setViewportSize({ width, height: 800 });
			await page.goto(
				await createContent(
					request,
					'posts',
					`Wide fluid post ${width}`,
					CONTENT,
					{
						neve_meta_container: 'full-width',
						neve_meta_enable_content_width: 'on',
						neve_meta_content_width: 100,
					}
				)
			);

			expectSameBox(
				await getBox(page, '.wp-block-cover.alignwide'),
				await getBox(page, '.plain-text')
			);
		});
	}

	for (const container of ['contained', 'full-width']) {
		test(`follows the default column of a ${container} page with Advanced Layout off`, async ({
			page,
			request,
			baseURL,
		}) => {
			const testName = `alignedSitewide-${container}`;
			await setCustomizeSettings(
				testName,
				{ neve_advanced_layout_options: 0 },
				{ request, baseURL }
			);
			const link = await createContent(
				request,
				'pages',
				`Cover sitewide ${container}`,
				CONTENT,
				{ neve_meta_container: container }
			);
			await page.goto(`${link}?test_name=${testName}`);

			expectSameBox(
				await getBox(page, '.wp-block-cover.alignfull', INNER),
				await getContentBox(page, '.nv-single-page-wrap')
			);
		});
	}

	test('stays wide in a full-width container', async ({ page, request }) => {
		await page.goto(
			await createContent(
				request,
				'pages',
				'Cover fluid page',
				cover('full'),
				{ neve_meta_container: 'full-width' }
			)
		);
		const { width } = await getBox(
			page,
			'.wp-block-cover.alignfull',
			INNER
		);
		expect(width).toBeGreaterThan(VIEWPORT.width - 100);
	});

	test('follows the individual content width', async ({ page, request }) => {
		await page.goto(
			await createContent(
				request,
				'pages',
				'Cover individual width page',
				CONTENT,
				{
					neve_meta_enable_content_width: 'on',
					neve_meta_content_width: 60,
				}
			)
		);
		expectSameBox(
			await getBox(page, '.wp-block-cover.alignfull', INNER),
			await getBox(page, '.plain-text')
		);
	});

	test('keeps its chosen position', async ({ page, request }) => {
		await page.goto(
			await createContent(
				request,
				'pages',
				'Cover position page',
				cover('full', 'top left')
			)
		);
		const outer = await getBox(page, '.wp-block-cover.alignfull');
		const inner = await getBox(page, '.wp-block-cover.alignfull', INNER);
		expect(inner.left - outer.left).toBeLessThan(50);
	});
});

test.describe('Aligned block content in the Customizer preview', () => {
	test.use({ viewport: VIEWPORT });

	test.afterEach(async ({ request }) => {
		await deleteCreatedContent(request);
	});

	const expectPreviewWidth = async (
		page: Page,
		preview: Frame,
		setting: string,
		column: string,
		card = ''
	): Promise<void> => {
		const initial = await getBox(preview, column);
		await setSetting(page, setting, 60);
		await expect
			.poll(async () => (await getBox(preview, column)).width)
			.toBeLessThan(initial.width);
		expectSameBox(
			await getBox(preview, '.wp-block-cover.alignfull', INNER),
			card
				? await getBox(preview, card)
				: await getContentBox(preview, column)
		);
	};

	for (const [type, container, setting, column] of [
		[
			'pages',
			'contained',
			'neve_other_pages_content_width',
			'.nv-single-page-wrap',
		],
		[
			'posts',
			'contained',
			'neve_single_post_content_width',
			'.nv-single-post-wrap',
		],
		[
			'posts',
			'full-width',
			'neve_single_post_content_width',
			'.nv-single-post-wrap',
		],
	] as const) {
		test(`follows the content width of ${container} ${type}`, async ({
			page,
			request,
			baseURL,
		}) => {
			await setCustomizeSettings(
				'alignedPreviewSingle',
				{
					neve_other_pages_content_width: 100,
					neve_single_post_content_width: 100,
				},
				{ request, baseURL }
			);
			const link = await createContent(
				request,
				type,
				`Cover preview ${container} ${type}`,
				CONTENT,
				{ neve_meta_container: container }
			);
			const preview = await openPreview(
				page,
				`${link}?test_name=alignedPreviewSingle`,
				'alignedPreviewSingle'
			);
			await expectPreviewWidth(page, preview, setting, column);
		});
	}

	test('follows the content width in a preview narrower than the container', async ({
		page,
		request,
		baseURL,
	}) => {
		await setCustomizeSettings(
			'alignedPreviewNarrow',
			{
				neve_container_width: JSON.stringify({
					mobile: 748,
					tablet: 992,
					desktop: 2000,
				}),
				neve_other_pages_content_width: 100,
			},
			{ request, baseURL }
		);
		const link = await createContent(
			request,
			'pages',
			'Cover preview narrow',
			CONTENT
		);
		const preview = await openPreview(
			page,
			`${link}?test_name=alignedPreviewNarrow`,
			'alignedPreviewNarrow'
		);
		await expectPreviewWidth(
			page,
			preview,
			'neve_other_pages_content_width',
			'.nv-single-page-wrap'
		);
	});

	for (const container of ['contained', 'full-width']) {
		test(`follows the content width of a ${container} blog list`, async ({
			page,
			request,
			baseURL,
		}) => {
			const testName = `alignedPreviewList-${container}`;
			await createContent(
				request,
				'posts',
				`Cover list ${container}`,
				CONTENT
			);
			await setCustomizeSettings(
				testName,
				{
					...LIST_SETTINGS,
					neve_blog_archive_container_style: container,
					neve_blog_archive_content_width: 100,
				},
				{ request, baseURL }
			);
			const preview = await openPreview(
				page,
				`${baseURL}/?s=Cover+list+${container}&test_name=${testName}`,
				testName
			);
			await expectPreviewWidth(
				page,
				preview,
				'neve_blog_archive_content_width',
				'.nv-index-posts',
				'.nv-index-posts .excerpt-wrap'
			);
			expectSameBox(
				await getBox(preview, '.wp-block-cover.alignwide', INNER),
				await getBox(preview, '.nv-index-posts .excerpt-wrap')
			);
		});
	}

	test('follows the sitewide content width', async ({
		page,
		request,
		baseURL,
	}) => {
		await setCustomizeSettings(
			'alignedPreviewSitewide',
			{
				neve_advanced_layout_options: 0,
				neve_sitewide_content_width: 100,
			},
			{ request, baseURL }
		);
		const link = await createContent(
			request,
			'pages',
			'Cover preview sitewide',
			CONTENT
		);
		const preview = await openPreview(
			page,
			`${link}?test_name=alignedPreviewSitewide`,
			'alignedPreviewSitewide'
		);
		await expectPreviewWidth(
			page,
			preview,
			'neve_sitewide_content_width',
			'.nv-single-page-wrap'
		);
	});

	test('follows the container width on every device', async ({
		page,
		request,
	}) => {
		const link = await createContent(
			request,
			'pages',
			'Cover preview container',
			CONTENT
		);
		const preview = await openPreview(page, link);
		const widths: Record<Device, number> = {
			mobile: 250,
			tablet: 600,
			desktop: 1000,
		};
		await setSetting(page, 'neve_container_width', JSON.stringify(widths));

		for (const device of ['desktop', 'tablet', 'mobile'] as const) {
			await previewDevice(page, device);
			await expect
				.poll(
					async () =>
						(
							await getBox(
								preview,
								'.wp-block-cover.alignfull',
								INNER
							)
						).width
				)
				.toBe(widths[device] - 2 * COLUMN_PADDING);
		}
	});
});
