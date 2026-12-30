import { test, expect, APIRequestContext, Page } from '@playwright/test';

type ContentType = 'pages' | 'posts';
type Box = { left: number; width: number };

// Wide enough for both alignments to exceed the content width.
const VIEWPORT = { width: 1920, height: 1080 };
const INNER = ':scope > .wp-block-cover__inner-container';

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

const CONTENT = `<!-- wp:paragraph {"className":"plain-text"} -->
<p class="plain-text">Page content</p>
<!-- /wp:paragraph -->
${cover('full')}
${cover('wide')}`;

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

const getBox = (page: Page, selector: string, inner = ''): Promise<Box> =>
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

test.describe('Aligned Cover content on pages', () => {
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
		for (const align of ['alignfull', 'alignwide']) {
			const selector = `.wp-block-cover.${align}`;
			const outer = await getBox(page, selector);
			expect(outer.width).toBeGreaterThan(text.width + 20);
			expectSameBox(await getBox(page, selector, INNER), text);
		}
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
