import { test, expect, APIRequestContext, Frame, Page } from '@playwright/test';
import { setCustomizeSettings } from '../../utils';

type ContentType = 'pages' | 'posts';
type Box = { left: number; width: number };
type CustomizeWindow = Window & {
	wp: {
		customize: {
			(id: string): { set: (value: number) => void };
			previewer: {
				deferred: { active: { state: () => string } };
			};
		};
	};
};

// Wide enough for both alignments to exceed the content width.
const VIEWPORT = { width: 1920, height: 1080 };
const COLUMN_PADDING = 15;
const INNER = ':scope > [class*="__inner-container"]';

const cover = (align: 'full' | 'wide', position = ''): string => {
	const attribute = position ? `"contentPosition":"${position}",` : '';
	const className = position
		? ` has-custom-content-position is-position-${position.replace(
				' ',
				'-'
		  )}`
		: '';
	return `<!-- wp:cover {"customOverlayColor":"#222222","isUserOverlayColor":true,${attribute}"align":"${align}"} -->
<div class="wp-block-cover align${align}${className}"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#222222"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph -->
<p>Cover content</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover -->`;
};

const group = (align: 'full' | 'wide'): string =>
	`<!-- wp:group {"align":"${align}"} -->
<div class="wp-block-group align${align}"><!-- wp:paragraph -->
<p>Group content</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->`;

const CONTENT = `<!-- wp:paragraph {"className":"plain-text"} -->
<p class="plain-text">Page content</p>
<!-- /wp:paragraph -->
${cover('full')}
${cover('wide')}
${group('full')}
${group('wide')}`;

const createdPaths: string[] = [];

const createContent = async (
	request: APIRequestContext,
	type: ContentType,
	title: string,
	content: string,
	meta: Record<string, string | number> = {}
): Promise<string> => {
	const response = await request.post(`/wp-json/wp/v2/${type}`, {
		data: {
			title,
			status: 'publish',
			content,
			meta: {
				neve_meta_sidebar: 'full-width',
				neve_meta_container: 'contained',
				...meta,
			},
		},
	});
	expect(response.ok()).toBeTruthy();

	const { id, link }: { id: number; link: string } = await response.json();
	createdPaths.push(`/wp-json/wp/v2/${type}/${id}`);
	return link;
};

const getBox = (
	page: Page | Frame,
	selector: string,
	inner = ''
): Promise<Box> =>
	page.locator(selector).evaluate((element, innerSelector) => {
		const target = innerSelector
			? element.querySelector(innerSelector)
			: element;
		if (!target) {
			throw new Error(`Missing ${innerSelector}`);
		}
		const { left, width } = target.getBoundingClientRect();
		return { left, width };
	}, inner);

const expectSameBox = (actual: Box, expected: Box): void => {
	expect(Math.abs(actual.left - expected.left)).toBeLessThanOrEqual(1);
	expect(Math.abs(actual.width - expected.width)).toBeLessThanOrEqual(1);
};

test.describe('Aligned block content', () => {
	test.use({ viewport: VIEWPORT });

	test.afterEach(async ({ request }) => {
		for (const path of createdPaths.splice(0)) {
			await request.delete(`${path}?force=true`);
		}
	});

	test('lines up with the page content', async ({ page, request }) => {
		await page.goto(
			await createContent(request, 'pages', 'Cover width page', CONTENT)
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

	test('follows the content width of the blog post list', async ({
		page,
		request,
		baseURL,
	}) => {
		await createContent(request, 'posts', 'Cover width list', CONTENT);
		await setCustomizeSettings(
			'alignedContentList',
			{
				neve_blog_archive_layout: 'default',
				neve_post_excerpt_length: 300,
				neve_blog_archive_sidebar_layout: 'full-width',
				neve_blog_archive_content_width: 80,
			},
			{ request, baseURL }
		);
		await page.goto('/?s=Cover+width+list&test_name=alignedContentList');

		const column = await getBox(page, '.nv-index-posts');
		for (const block of ['cover', 'group']) {
			expectSameBox(
				await getBox(page, `.wp-block-${block}.alignfull`, INNER),
				{
					left: column.left + COLUMN_PADDING,
					width: column.width - 2 * COLUMN_PADDING,
				}
			);
		}
	});

	test('follows the pages content width in the Customizer preview', async ({
		page,
		request,
	}) => {
		const link = await createContent(
			request,
			'pages',
			'Cover preview page',
			CONTENT
		);
		await page.goto(
			`/wp-admin/customize.php?url=${encodeURIComponent(link)}`
		);
		await page.waitForFunction(
			() =>
				(
					window as unknown as CustomizeWindow
				).wp?.customize?.previewer?.deferred.active.state() ===
				'resolved'
		);
		const iframe = await page
			.locator('#customize-preview iframe')
			.last()
			.elementHandle();
		const preview = await iframe?.contentFrame();
		if (!preview) {
			throw new Error('Missing preview frame');
		}
		const initial = await getBox(preview, '.plain-text');

		await page.evaluate(() =>
			(window as unknown as CustomizeWindow).wp
				.customize('neve_other_pages_content_width')
				.set(60)
		);
		await expect
			.poll(async () => (await getBox(preview, '.plain-text')).width)
			.toBeLessThan(initial.width);
		expectSameBox(
			await getBox(preview, '.wp-block-cover.alignfull', INNER),
			await getBox(preview, '.plain-text')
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
