import { test, expect, APIRequestContext, Page } from '@playwright/test';

type ContentType = 'pages' | 'posts';
type Gaps = { left: number; right: number };

// Wide enough for both alignments to exceed the content width.
const VIEWPORT = { width: 1920, height: 1080 };

const group = (align: 'full' | 'wide'): string =>
	`<!-- wp:group {"align":"${align}","layout":{"type":"constrained"}} -->
<div class="wp-block-group align${align}"><!-- wp:paragraph -->
<p>Group content</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->`;

const TOP_LEFT_COVER = `<!-- wp:cover {"customOverlayColor":"#222222","isUserOverlayColor":true,"contentPosition":"top left","align":"full"} -->
<div class="wp-block-cover alignfull has-custom-content-position is-position-top-left"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#222222"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph -->
<p>Cover content</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover -->`;

const createdPaths: string[] = [];

const createContent = async (
	request: APIRequestContext,
	type: ContentType,
	content: string,
	meta: Record<string, string | number> = {}
): Promise<string> => {
	const response = await request.post(`/wp-json/wp/v2/${type}`, {
		data: {
			// A page and a post with the same slug share a URL.
			title: `Aligned blocks in ${type}`,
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

const getGaps = (page: Page, block: string, inner: string): Promise<Gaps> =>
	page.locator(block).evaluate((element, innerSelector) => {
		const wrapper = element.querySelector(innerSelector);
		if (!wrapper) {
			throw new Error(`Missing ${innerSelector}`);
		}
		const outerRect = element.getBoundingClientRect();
		const innerRect = wrapper.getBoundingClientRect();
		return {
			left: innerRect.left - outerRect.left,
			right: outerRect.right - innerRect.right,
		};
	}, inner);

const expectCenteredGroups = async (page: Page): Promise<void> => {
	for (const block of [
		'.wp-block-group.alignfull',
		'.wp-block-group.alignwide',
	]) {
		const { left, right } = await getGaps(
			page,
			block,
			':scope > .wp-block-group__inner-container'
		);
		// Without a narrower wrapper, equal gaps prove nothing.
		expect(left + right, block).toBeGreaterThan(20);
		expect(Math.abs(left - right), block).toBeLessThanOrEqual(1);
	}
};

test.describe('Aligned Group content', () => {
	test.use({ viewport: VIEWPORT });

	test.afterEach(async ({ request }) => {
		for (const path of createdPaths.splice(0)) {
			await request.delete(`${path}?force=true`);
		}
	});

	test('is centered on a page with individual content width', async ({
		page,
		request,
	}) => {
		const link = await createContent(
			request,
			'pages',
			group('full') + group('wide'),
			{
				neve_meta_enable_content_width: 'on',
				neve_meta_content_width: 100,
			}
		);
		await page.goto(link);
		await expectCenteredGroups(page);
	});

	test('is centered on a post with the default content width', async ({
		page,
		request,
	}) => {
		const link = await createContent(
			request,
			'posts',
			group('full') + group('wide')
		);
		await page.goto(link);
		await expect(page.locator('.single-post-container')).toBeVisible();
		await expectCenteredGroups(page);
	});

	test('does not move Cover content from its chosen position', async ({
		page,
		request,
	}) => {
		const link = await createContent(request, 'pages', TOP_LEFT_COVER, {
			neve_meta_enable_content_width: 'on',
			neve_meta_content_width: 100,
		});
		await page.goto(link);

		const { left, right } = await getGaps(
			page,
			'.wp-block-cover.alignfull',
			':scope > .wp-block-cover__inner-container'
		);
		expect(left).toBeLessThan(50);
		expect(right).toBeGreaterThan(left);
	});
});
